<?php

namespace App\Http\Controllers;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Support\ParticipantCookie;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HostController extends Controller
{
    /**
     * The host's page: share the link and manage the bill.
     */
    public function show(string $token): Response|RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        // There is nothing to share until the receipt is checked.
        if ($bill->status === BillStatus::Review) {
            return to_route('receipt.edit', $token);
        }

        // So "Pilih itemku" knows this phone belongs to the host.
        ParticipantCookie::remember($bill, $token);

        return Inertia::render('host/show', [
            'hostToken' => $token,
            'shareUrl' => route('bills.show', $bill->slug),
            'bill' => [
                'title' => $bill->title,
            ],
        ]);
    }
}
