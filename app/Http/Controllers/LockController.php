<?php

namespace App\Http\Controllers;

use App\Actions\LockBill;
use App\Actions\UnlockBill;
use App\Models\Bill;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * "Kunci tagihan" and "Buka kunci" on the Kelola page.
 */
class LockController extends Controller
{
    public function store(LockBill $lockBill, string $token): RedirectResponse
    {
        $lockBill->handle(Bill::findByHostTokenOrFail($token));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tagihan dikunci.']);

        return to_route('host.show', $token);
    }

    public function destroy(UnlockBill $unlockBill, string $token): RedirectResponse
    {
        $unlockBill->handle(Bill::findByHostTokenOrFail($token));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kunci dibuka. Pilihan bisa diubah lagi.']);

        return to_route('host.show', $token);
    }
}
