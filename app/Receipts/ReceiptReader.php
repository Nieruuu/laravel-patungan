<?php

namespace App\Receipts;

/**
 * Turns a receipt photo into items and amounts. The app only talks to
 * this interface, so tests can use a fake instead of calling Gemini.
 */
interface ReceiptReader
{
    /**
     * @param  string  $image  The photo's raw bytes.
     *
     * @throws ReceiptUnreadable When the photo cannot be read.
     */
    public function read(string $image, string $mimeType): ScannedReceipt;
}
