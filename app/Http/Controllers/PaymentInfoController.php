<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePaymentInfoRequest;
use App\Models\Bill;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PaymentInfoController extends Controller
{
    /**
     * Save how friends can pay the host back.
     */
    public function update(UpdatePaymentInfoRequest $request, string $token): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        $bill->update(['payment_info' => $request->validated('payment_info')]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Info cara bayar disimpan.']);

        return to_route('host.show', $token);
    }
}
