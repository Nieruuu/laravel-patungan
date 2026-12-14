<?php

namespace Tests\Fakes;

use App\Receipts\ReceiptReader;
use App\Receipts\ReceiptUnreadable;
use App\Receipts\ScannedReceipt;

/**
 * Stands in for Gemini in tests: "reads" the receipt it was given,
 * or fails when it was given none.
 */
final class FakeReceiptReader implements ReceiptReader
{
    public function __construct(private readonly ?ScannedReceipt $receipt) {}

    public function read(string $image, string $mimeType): ScannedReceipt
    {
        return $this->receipt ?? throw new ReceiptUnreadable('The fake reader was told to fail.');
    }
}
