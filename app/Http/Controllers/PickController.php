<?php

namespace App\Http\Controllers;

use App\Http\Requests\SavePicksRequest;
use App\Models\Bill;
use App\Support\ParticipantCookie;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PickController extends Controller
{
    /**
     * Save the items this person ate, replacing their earlier picks.
     */
    public function update(SavePicksRequest $request, Bill $bill): RedirectResponse
    {
        $participant = ParticipantCookie::participant($request, $bill);

        abort_if($participant === null, 403, 'Isi namamu dulu sebelum memilih item.');

        $participant->items()->sync($request->itemIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pilihanmu disimpan.']);

        return to_route('bills.show', $bill);
    }
}
