<?php

namespace App\Receipts;

/**
 * Reads receipt photos with Google's Gemini.
 */
final class GeminiReceiptReader implements ReceiptReader
{
    public function read(string $image, string $mimeType): ScannedReceipt
    {
        // Not connected to Gemini yet, so every photo goes to manual input.
        throw new ReceiptUnreadable('Gemini is not connected yet.');
    }
}
