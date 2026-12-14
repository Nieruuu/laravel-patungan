<?php

namespace App\Jobs;

use App\Actions\FinishReadingReceipt;
use App\Models\Bill;
use App\Receipts\ReceiptReader;
use App\Receipts\ReceiptUnreadable;
use App\Receipts\ScannedReceipt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Reads the receipt photo in the background, so the upload does not
 * wait for the AI. The waiting page keeps checking until it is done.
 */
class ReadReceipt implements ShouldQueue
{
    use Queueable;

    /**
     * One try only: every try uses the AI quota, and the host would rather
     * type the receipt in than wait for a second attempt.
     */
    public int $tries = 1;

    /**
     * Seconds before the worker gives up: enough for three tries at Gemini
     * when it is busy. The waiting page offers manual input after a minute.
     */
    public int $timeout = 90;

    /**
     * The bill may be deleted before the job runs: then there is nothing to do.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public Bill $bill) {}

    public function handle(ReceiptReader $reader, FinishReadingReceipt $finishReading): void
    {
        $finishReading->handle($this->bill, $this->read($reader));
    }

    /**
     * The job threw or ran out of time, so the host types the receipt in.
     */
    public function failed(?Throwable $exception): void
    {
        app(FinishReadingReceipt::class)->handle($this->bill, null);
    }

    /**
     * What the AI made of the photo, or null when it could not read it.
     */
    private function read(ReceiptReader $reader): ?ScannedReceipt
    {
        $path = $this->bill->image_path;

        if ($path === null) {
            return null;
        }

        try {
            return $reader->read(
                Storage::get($path) ?? '',
                Storage::mimeType($path) ?: 'image/jpeg',
            );
        } catch (ReceiptUnreadable $exception) {
            // The host only sees "not readable"; the log says why, such as
            // a wrong API key or a used-up quota.
            Log::warning('A receipt photo could not be read.', [
                'bill' => $this->bill->id,
                'reason' => $exception->getMessage(),
            ]);

            return null;
        }
    }
}
