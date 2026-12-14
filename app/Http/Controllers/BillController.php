<?php

namespace App\Http\Controllers;

use App\Actions\CreateBill;
use App\Http\Requests\StoreBillRequest;
use App\Models\Bill;
use App\Models\Item;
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
                // Service + tax - discount + rounding, for the estimate
                // the page shows before "Simpan".
                'extra' => $bill->charges()->extra(),
                'items' => $bill->items->map(fn (Item $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'price' => $item->price,
                    'pickedBy' => $item->participants->map(fn (Participant $participant) => $participant->id)->all(),
                ])->all(),
            ],
            'participants' => $bill->participants->map(fn (Participant $participant) => [
                'id' => $participant->id,
                'name' => $participant->name,
                'total' => $split->totalFor($participant->id),
            ])->all(),
            'unassigned' => $split->unassigned(),
            'me' => $me === null ? null : [
                'id' => $me->id,
                'name' => $me->name,
                'total' => $split->totalFor($me->id),
                'itemIds' => $this->itemIdsPickedBy($bill, $me),
            ],
            'suggestedName' => $me === null ? $bill->suggestedGuestName() : null,
            // The host's cookie holds the host token, so it doubles as their way back.
            'hostUrl' => $me?->is_host
                ? route('host.show', ParticipantCookie::token($request, $bill))
                : null,
        ]);
    }

    /**
     * @return list<int>
     */
    private function itemIdsPickedBy(Bill $bill, Participant $participant): array
    {
        return array_values($bill->items
            ->filter(fn (Item $item) => $item->participants->contains($participant))
            ->map(fn (Item $item) => $item->id)
            ->all());
    }
}
