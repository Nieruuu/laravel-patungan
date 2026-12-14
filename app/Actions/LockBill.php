<?php

namespace App\Actions;

use App\Enums\BillStatus;
use App\Models\Bill;
use Illuminate\Validation\ValidationException;

/**
 * Freezes the bill: nobody can join or change picks any more,
 * and friends see how to pay the host.
 */
final class LockBill
{
    public function handle(Bill $bill): void
    {
        if ($bill->status !== BillStatus::Open) {
            throw ValidationException::withMessages([
                'bill' => 'Hanya tagihan yang terbuka yang bisa dikunci.',
            ]);
        }

        // Every rupiah must belong to someone before people start paying.
        if ($bill->unpickedItems()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'bill' => 'Masih ada item yang belum diambil.',
            ]);
        }

        $bill->update(['status' => BillStatus::Locked]);
    }
}
