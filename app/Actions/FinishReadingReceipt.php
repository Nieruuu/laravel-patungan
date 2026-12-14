<?php

namespace App\Actions;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Receipts\ScannedReceipt;
use Illuminate\Support\Facades\DB;

/**
 * Puts what the AI read on the bill and hands it to the host to check.
 */
final class FinishReadingReceipt
{
    public function __construct(private readonly SaveReceipt $saveReceipt) {}

    /**
     * @param  ScannedReceipt|null  $receipt  Null when the photo could not be read.
     */
    public function handle(Bill $bill, ?ScannedReceipt $receipt): void
    {
        DB::transaction(function () use ($bill, $receipt) {
            // Locked so the host cannot press "Isi manual saja" halfway through.
            $bill = Bill::query()->lockForUpdate()->find($bill->id);

            // Gone, or the host stopped waiting and is typing the receipt in.
            if ($bill?->status !== BillStatus::Processing) {
                return;
            }

            // Nothing to check, so Koreksi asks the host to type it in by hand.
            if ($receipt === null || ! $receipt->hasLines()) {
                $bill->update(['status' => BillStatus::Review, 'read_failed' => true]);

                return;
            }

            $this->saveReceipt->handle($bill, $receipt->toReceipt());

            $bill->update(['status' => BillStatus::Review]);
        });
    }
}
