<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePicksRequest;
use App\Models\Bill;
use App\Models\Participant;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Pilih item untuknya": the host ticks items for someone else,
 * such as a friend without a phone.
 */
class HostPickController extends Controller
{
    public function edit(string $token, int $participant): Response
    {
        $bill = Bill::findByHostTokenOrFail($token);
        $chosen = $bill->participants()->findOrFail($participant);

        return Inertia::render('host/pick-for', [
            'hostToken' => $token,
            'bill' => [
                'title' => $bill->title,
                'extra' => $bill->charges()->extra(),
                'items' => $bill->pickableItems(),
            ],
            'participants' => $bill->participants->map(fn (Participant $someone) => [
                'id' => $someone->id,
                'name' => $someone->name,
            ])->all(),
            'participant' => [
                'id' => $chosen->id,
                'name' => $chosen->name,
                'total' => $bill->split()->totalFor($chosen->id),
                'itemIds' => $bill->itemIdsPickedBy($chosen),
            ],
        ]);
    }

    public function update(SavePicksRequest $request, string $token, int $participant): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);
        $chosen = $bill->participants()->findOrFail($participant);

        $chosen->items()->sync($request->itemIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Pilihan {$chosen->name} disimpan."]);

        return to_route('host.show', $token);
    }
}
