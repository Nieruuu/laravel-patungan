<?php

namespace App\Receipts;

use Illuminate\Container\Attributes\Config;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Reads receipt photos with Google's Gemini. The photo goes along with
 * instructions and a JSON schema, so the answer comes back as data
 * instead of free text.
 */
final class GeminiReceiptReader implements ReceiptReader
{
    private const string URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    private const string INSTRUCTIONS = <<<'TEXT'
        This is a photo of a receipt from a restaurant or shop in Indonesia.
        List every ordered line with its name as printed, its quantity, and the
        price of the whole line in rupiah ("Es teh 2 x 5.000 = 10.000" is
        quantity 2, price 10000).
        Amounts are whole rupiah: "30.000", "30,000" and "Rp 30.000,00" all mean 30000.
        Put the service charge in service, taxes (PB1, PPN, pajak) in tax, any
        discount as a positive number in discount, and rounding (pembulatan) in
        rounding, which may be negative. total is the final amount to pay.
        Use 0 for anything the receipt does not show. If the photo is not a
        receipt, return no items.
        TEXT;

    public function __construct(
        #[Config('services.gemini.key')] private readonly ?string $apiKey,
        #[Config('services.gemini.model')] private readonly string $model,
    ) {}

    public function read(string $image, string $mimeType): ScannedReceipt
    {
        $answer = $this->ask($image, $mimeType);
        $lines = $answer['items'] ?? null;

        if (! is_array($lines)) {
            throw new ReceiptUnreadable('Gemini did not answer with a list of items.');
        }

        return new ScannedReceipt(
            lines: $this->tidyLines($lines),
            service: max(0, self::integer($answer, 'service')),
            tax: max(0, self::integer($answer, 'tax')),
            discount: max(0, self::integer($answer, 'discount')),
            rounding: self::integer($answer, 'rounding'),
            total: max(0, self::integer($answer, 'total')),
        );
    }

    /**
     * Keeps the lines Koreksi would accept: a name of at most 100 characters,
     * 1 to 50 portions, and a price that is not negative. A line left out
     * makes the total stop adding up, and Koreksi points that out.
     *
     * @param  array<mixed>  $lines
     * @return list<array{name: string, quantity: int, price: int}>
     */
    private function tidyLines(array $lines): array
    {
        $tidy = [];

        foreach ($lines as $line) {
            $name = is_array($line) && is_string($line['name'] ?? null)
                ? mb_substr(trim($line['name']), 0, 100)
                : '';
            $price = is_array($line) ? self::integer($line, 'price') : -1;

            if ($name === '' || $price < 0) {
                continue;
            }

            $tidy[] = [
                'name' => $name,
                'quantity' => min(max(self::integer($line, 'quantity'), 1), 50),
                'price' => $price,
            ];
        }

        return $tidy;
    }

    /**
     * A whole number from the answer, or 0 when it is missing or not a number.
     *
     * @param  array<mixed>  $data
     */
    private static function integer(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        return is_int($value) || is_float($value) ? (int) round($value) : 0;
    }

    /**
     * Sends the photo to Gemini and decodes the JSON it answers with.
     *
     * @return array<mixed>
     *
     * @throws ReceiptUnreadable
     */
    private function ask(string $image, string $mimeType): array
    {
        if (blank($this->apiKey)) {
            throw new ReceiptUnreadable('GEMINI_API_KEY is not set in .env.');
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $this->apiKey])
                ->timeout(25)
                // 503 means the model is busy for a moment, so ask up to three
                // times, 2 and then 4 seconds apart. Other errors, such as a
                // used-up quota (429), would only fail again.
                ->retry(
                    3,
                    fn (int $attempt) => $attempt * 2_000,
                    fn (Throwable $exception) => $exception instanceof RequestException
                        && $exception->response->status() === 503,
                )
                ->post(sprintf(self::URL, $this->model), [
                    'contents' => [[
                        'role' => 'user',
                        'parts' => [
                            ['inlineData' => ['mimeType' => $mimeType, 'data' => base64_encode($image)]],
                            ['text' => self::INSTRUCTIONS],
                        ],
                    ]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => self::schema(),
                    ],
                ])
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            // For example a wrong API key, a used-up quota, or no internet.
            throw new ReceiptUnreadable('Gemini could not be asked: '.$exception->getMessage(), previous: $exception);
        }

        // STOP means Gemini finished. Anything else is a blocked photo or a cut-off answer.
        $finishReason = $response->json('candidates.0.finishReason');

        if ($finishReason !== 'STOP') {
            throw new ReceiptUnreadable('Gemini gave no complete answer: '.json_encode(
                $finishReason ?? $response->json('promptFeedback'),
            ));
        }

        $answer = json_decode(self::answerText($response), true);

        if (! is_array($answer)) {
            throw new ReceiptUnreadable('Gemini did not answer with JSON.');
        }

        return $answer;
    }

    /**
     * The text of Gemini's answer. Thinking models may send their thoughts
     * first, in parts of their own, which are not part of the answer.
     */
    private static function answerText(Response $response): string
    {
        $parts = $response->json('candidates.0.content.parts');
        $text = '';

        foreach (is_array($parts) ? $parts : [] as $part) {
            $isThought = is_array($part) && ($part['thought'] ?? false) === true;

            if (! $isThought && is_string($part['text'] ?? null)) {
                $text .= $part['text'];
            }
        }

        return $text;
    }

    /**
     * The shape Gemini must answer in.
     *
     * @return array<string, mixed>
     */
    private static function schema(): array
    {
        $amount = ['type' => 'integer'];

        return [
            'type' => 'object',
            'properties' => [
                'items' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'name' => ['type' => 'string'],
                            'quantity' => ['type' => 'integer'],
                            'price' => $amount,
                        ],
                        'required' => ['name', 'quantity', 'price'],
                    ],
                ],
                'service' => $amount,
                'tax' => $amount,
                'discount' => $amount,
                'rounding' => $amount,
                'total' => $amount,
            ],
            'required' => ['items', 'service', 'tax', 'discount', 'rounding', 'total'],
        ];
    }
}
