<?php

namespace App\Http\Controllers;

use App\Actions\JoinBill;
use App\Http\Requests\JoinBillRequest;
use App\Models\Bill;
use App\Support\SecretToken;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The host adding and removing people from the Kelola page.
 */
class HostParticipantController extends Controller
{
    /**
     * Add a friend who has no phone with them. Nobody gets their token,
     * so only the host can pick items for them.
     */
    public function store(JoinBillRequest $request, JoinBill $joinBill, string $token): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        $participant = $joinBill->handle($bill, $request->validated('name'), SecretToken::generate());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$participant->name} ditambahkan."]);

        return to_route('host.show', $token);
    }

    /**
     * Remove someone, for example a duplicate after they lost their cookie.
     * Their picks go too, so those items are up for grabs again.
     */
    public function destroy(string $token, int $participant): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);
        $removed = $bill->participants()->findOrFail($participant);

        abort_if($removed->is_host, 403, 'Host tidak bisa dihapus.');

        // The database removes their picks with them (cascade on item_participant).
        $removed->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$removed->name} dihapus."]);

        return to_route('host.show', $token);
    }
}
