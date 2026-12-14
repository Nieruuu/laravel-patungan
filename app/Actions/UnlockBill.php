<?php

namespace App\Actions;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Participant;
use Illuminate\Validation\ValidationException;

/**
 * Opens a locked bill again, so people can fix their picks.
 */
final class UnlockBill
{
    public function handle(Bill $bill): void
    {
        if ($bill->status !== BillStatus::Locked) {
            throw ValidationException::withMessages([
                'bill' => 'Tagihan ini tidak sedang dikunci.',
            ]);
        }

        // Someone already paid their share. If picks changed now,
        // what they paid would no longer match what they owe.
        $someoneHasPaid = $bill->participants->contains(
            fn (Participant $participant) => ! $participant->is_host && $participant->isPaid(),
        );

        if ($someoneHasPaid) {
            throw ValidationException::withMessages([
                'bill' => 'Batalkan tanda lunas dulu untuk membuka kunci.',
            ]);
        }

        $bill->update(['status' => BillStatus::Open]);
    }
}
