<?php

namespace App\Http\Controllers;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Item;
use App\Models\Participant;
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

        // There is nothing to share until the receipt is read and checked.
        if ($bill->status === BillStatus::Processing) {
            return to_route('receipt.reading.show', $token);
        }

        if ($bill->status === BillStatus::Review) {
            return to_route('receipt.edit', $token);
        }

        // So "Pilih itemku" knows this phone belongs to the host.
        ParticipantCookie::remember($bill, $token);

        $split = $bill->split();

        return Inertia::render('host/show', [
            'hostToken' => $token,
            'shareUrl' => route('bills.show', $bill->slug),
            'bill' => [
                'title' => $bill->title,
                'status' => $bill->status,
                'total' => $bill->total,
                'paymentInfo' => $bill->payment_info,
            ],
            'participants' => $bill->participants->map(fn (Participant $participant) => [
                'id' => $participant->id,
                'name' => $participant->name,
                'isHost' => $participant->is_host,
                'isPaid' => $participant->isPaid(),
                'total' => $split->totalFor($participant->id),
            ])->all(),
            'unassigned' => [
                'total' => $split->unassigned(),
                'items' => $bill->unpickedItems()
                    ->map(fn (Item $item) => [
                        'id' => $item->id,
                        'name' => $item->name,
                        'price' => $item->price,
                    ])
                    ->all(),
            ],
        ]);
    }
}
