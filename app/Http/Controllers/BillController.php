<?php

namespace App\Http\Controllers;

use App\Actions\CreateBill;
use App\Enums\BillStatus;
use App\Http\Requests\StoreBillRequest;
use App\Models\Bill;
use App\Models\Participant;
use App\Support\ParticipantCookie;
use App\Support\SecretToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BillController extends Controller
{
    /**
     * Start a bill from the home page form.
     */
    public function store(StoreBillRequest $request, CreateBill $createBill): RedirectResponse
    {
        $hostToken = SecretToken::generate();

        $createBill->handle(
            title: $request->validated('title'),
            hostName: $request->validated('host_name'),
            hostToken: $hostToken,
        );

        return to_route('receipt.edit', $hostToken);
    }

    /**
     * The shared link friends open to pick what they ate.
     */
    public function show(Request $request, Bill $bill): Response
    {
        $me = ParticipantCookie::participant($request, $bill);
        $split = $bill->split();

        return Inertia::render('bills/show', [
            'bill' => [
                'slug' => $bill->slug,
                'title' => $bill->title,
                'status' => $bill->status,
                // How to pay is only shown once the totals are final.
                'paymentInfo' => $bill->status === BillStatus::Locked ? $bill->payment_info : null,
                // Service + tax - discount + rounding, for the estimate
                // the page shows before "Simpan".
                'extra' => $bill->charges()->extra(),
                'items' => $bill->pickableItems(),
            ],
            'participants' => $bill->participants->map(fn (Participant $participant) => [
                'id' => $participant->id,
                'name' => $participant->name,
                'isPaid' => $participant->isPaid(),
                'total' => $split->totalFor($participant->id),
            ])->all(),
            'unassigned' => $split->unassigned(),
            'me' => $me === null ? null : [
                'id' => $me->id,
                'name' => $me->name,
                'isPaid' => $me->isPaid(),
                'total' => $split->totalFor($me->id),
                'itemIds' => $bill->itemIdsPickedBy($me),
            ],
            'suggestedName' => $me === null ? $bill->suggestedGuestName() : null,
            // The host's cookie holds the host token, so it doubles as their way back.
            'hostUrl' => $me?->is_host
                ? route('host.show', ParticipantCookie::token($request, $bill))
                : null,
        ]);
    }
}
