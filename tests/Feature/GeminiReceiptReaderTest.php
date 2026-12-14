<?php

use App\Receipts\GeminiReceiptReader;
use App\Receipts\ReceiptUnreadable;
use App\Receipts\ScannedReceipt;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    config([
        'services.gemini.key' => 'test-key',
        'services.gemini.model' => 'gemini-3.5-flash-lite',
    ]);
});

/**
 * What Gemini sends back when it answers with this JSON. Thinking models
 * may put their thoughts in a part of their own, before the answer.
 *
 * @param  array<string, mixed>  $answer
 * @return array<string, mixed>
 */
function geminiAnswers(array $answer): array
{
    return [
        'candidates' => [[
            'content' => [
                'role' => 'model',
                'parts' => [
                    ['text' => 'Looking at the receipt lines…', 'thought' => true],
                    ['text' => json_encode($answer)],
                ],
            ],
            'finishReason' => 'STOP',
        ]],
    ];
}

it('turns what Gemini read into receipt lines', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(geminiAnswers([
            'items' => [
                ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
                ['name' => 'Es teh', 'quantity' => 2, 'price' => 10_000],
            ],
            'service' => 5_000,
            'tax' => 10_000,
            'discount' => 0,
            'rounding' => 0,
            'total' => 55_000,
        ])),
    ]);

    $receipt = app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg');

    expect($receipt)->toEqual(new ScannedReceipt(
        lines: [
            ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
            ['name' => 'Es teh', 'quantity' => 2, 'price' => 10_000],
        ],
        service: 5_000,
        tax: 10_000,
        total: 55_000,
    ));

    Http::assertSent(fn (Request $request) => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
        && $request->header('x-goog-api-key') === ['test-key']
        && $request['contents'][0]['parts'][0]['inlineData'] === [
            'mimeType' => 'image/jpeg',
            'data' => base64_encode('the photo bytes'),
        ]
        && $request['generationConfig']['responseMimeType'] === 'application/json');
});

it('tidies what Gemini gets wrong, the way Koreksi would', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(geminiAnswers([
            'items' => [
                ['name' => '  Nasi goreng  ', 'quantity' => 0, 'price' => 30_000],
                ['name' => '', 'quantity' => 1, 'price' => 2_000],
                ['name' => 'Diskon member', 'quantity' => 1, 'price' => -5_000],
                ['name' => 'Kerupuk', 'quantity' => 80, 'price' => 8_000],
                ['name' => str_repeat('a', 120), 'quantity' => 1, 'price' => 1_000],
            ],
            'service' => -1_000,
            'tax' => 0,
            'discount' => 0,
            'rounding' => -200,
            'total' => 39_000,
        ])),
    ]);

    $receipt = app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg');

    expect($receipt)->toEqual(new ScannedReceipt(
        lines: [
            // At least one portion, and at most 50, like Koreksi allows.
            ['name' => 'Nasi goreng', 'quantity' => 1, 'price' => 30_000],
            // Lines without a name or with a negative price are left out:
            // the total no longer adds up, so Koreksi points it out.
            ['name' => 'Kerupuk', 'quantity' => 50, 'price' => 8_000],
            ['name' => str_repeat('a', 100), 'quantity' => 1, 'price' => 1_000],
        ],
        service: 0,
        rounding: -200,
        total: 39_000,
    ));
});

it('gives up on the photo when Gemini cannot help', function (Closure $gemini) {
    Http::fake(['generativelanguage.googleapis.com/*' => $gemini()]);

    app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg');
})->throws(ReceiptUnreadable::class)->with([
    'the quota is used up' => fn () => fn () => Http::response(
        ['error' => ['code' => 429, 'message' => 'Quota exceeded.', 'status' => 'RESOURCE_EXHAUSTED']],
        429,
    ),
    'Gemini cannot be reached' => fn () => fn () => Http::failedConnection(),
    'the photo is blocked' => fn () => fn () => Http::response(['promptFeedback' => ['blockReason' => 'SAFETY']]),
    'the answer is cut off' => fn () => fn () => Http::response([
        'candidates' => [[
            'content' => ['parts' => [['text' => '{"items": [{"name": "Nasi']]],
            'finishReason' => 'MAX_TOKENS',
        ]],
    ]),
    'the answer is not JSON' => fn () => fn () => Http::response([
        'candidates' => [[
            'content' => ['parts' => [['text' => 'Maaf, foto ini tidak bisa dibaca.']]],
            'finishReason' => 'STOP',
        ]],
    ]),
    'the answer has no list of items' => fn () => fn () => Http::response(geminiAnswers(['total' => 5_000])),
]);

it('does not call Gemini without an API key', function () {
    config(['services.gemini.key' => null]);
    Http::fake();

    expect(fn () => app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg'))
        ->toThrow(ReceiptUnreadable::class, 'GEMINI_API_KEY');

    Http::assertNothingSent();
});

/**
 * Gemini's answer when too many people use the model at once.
 */
function geminiIsBusy(): PromiseInterface
{
    return Http::response(
        ['error' => ['code' => 503, 'message' => 'The model is overloaded.', 'status' => 'UNAVAILABLE']],
        503,
    );
}

it('asks again when Gemini is too busy', function () {
    // Skip the real pauses between tries.
    Sleep::fake();
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->pushResponse(geminiIsBusy())
            ->pushResponse(geminiIsBusy())
            ->push(geminiAnswers([
                'items' => [['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000]],
                'service' => 0,
                'tax' => 0,
                'discount' => 0,
                'rounding' => 0,
                'total' => 25_000,
            ])),
    ]);

    $receipt = app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg');

    expect($receipt->lines)->toBe([['name' => 'Bakso urat', 'quantity' => 1, 'price' => 25_000]]);
    Http::assertSentCount(3);
});

it('stops asking after three busy answers', function () {
    Sleep::fake();
    Http::fake(['generativelanguage.googleapis.com/*' => geminiIsBusy()]);

    expect(fn () => app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg'))
        ->toThrow(ReceiptUnreadable::class);

    Http::assertSentCount(3);
});

it('does not ask again when the quota is used up', function () {
    // Asking again would only use up more of the quota.
    Sleep::fake();
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(
        ['error' => ['code' => 429, 'message' => 'Quota exceeded.', 'status' => 'RESOURCE_EXHAUSTED']],
        429,
    )]);

    expect(fn () => app(GeminiReceiptReader::class)->read('the photo bytes', 'image/jpeg'))
        ->toThrow(ReceiptUnreadable::class);

    Http::assertSentCount(1);
});
