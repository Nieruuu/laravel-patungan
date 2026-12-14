<?php

namespace App\Receipts;

/**
 * What the AI read from a receipt photo. It can be wrong, so the host
 * checks every number on the Koreksi page before friends see it.
 */
final readonly class ScannedReceipt
{
    /**
     * One line per receipt line. Its price is for the whole line,
     * as printed: "Es teh x2, 10.000".
     *
     * @param  list<array{name: string, quantity: int, price: int}>  $lines
     */
    public function __construct(
        public array $lines,
        public int $service = 0,
        public int $tax = 0,
        public int $discount = 0,
        public int $rounding = 0,
        public int $total = 0,
    ) {}

    public function hasLines(): bool
    {
        return $this->lines !== [];
    }

    /**
     * The same receipt in the shape SaveReceipt stores. Every line is new,
     * so none has an id yet.
     *
     * @return array{
     *     items: list<array{id: null, name: string, quantity: int, price: int}>,
     *     service: int, tax: int, discount: int, rounding: int, total: int,
     * }
     */
    public function toReceipt(): array
    {
        return [
            'items' => array_map(fn (array $line) => ['id' => null, ...$line], $this->lines),
            'service' => $this->service,
            'tax' => $this->tax,
            'discount' => $this->discount,
            'rounding' => $this->rounding,
            'total' => $this->total,
        ];
    }
}
