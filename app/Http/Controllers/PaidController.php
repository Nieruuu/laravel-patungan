<?php

namespace App\Http\Controllers;

use App\Enums\BillStatus;
use App\Http\Requests\UpdatePaidRequest;
use App\Models\Bill;
use Illuminate\Http\RedirectResponse;

/**
 * The "Lunas" tick next to each person on the Kelola page.
 */
class PaidController extends Controller
{
    public function update(UpdatePaidRequest $request, string $token, int $participant): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);
        $payer = $bill->participants()->findOrFail($participant);

        // Totals can still change while the bill is open.
        abort_unless($bill->status === BillStatus::Locked, 403, 'Kunci tagihan dulu sebelum menandai lunas.');
        abort_if($payer->is_host, 403, 'Host otomatis lunas.');

        $payer->update(['paid_at' => $request->boolean('paid') ? now() : null]);

        return to_route('host.show', $token);
    }
}
