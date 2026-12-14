<?php

namespace App\Http\Controllers;

use App\Enums\BillStatus;
use App\Models\Bill;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReadingController extends Controller
{
    /**
     * The waiting page while the AI reads the photo. Once it is done,
     * the host moves on to check the receipt.
     */
    public function show(string $token): Response|RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        if ($bill->status !== BillStatus::Processing) {
            return to_route($bill->status === BillStatus::Review ? 'receipt.edit' : 'host.show', $token);
        }

        return Inertia::render('receipt/reading', [
            'hostToken' => $token,
            'bill' => ['title' => $bill->title],
            'photoUrl' => route('receipt.photo.show', $token),
        ]);
    }

    /**
     * "Isi manual saja": stop waiting for the AI and type the receipt in.
     */
    public function destroy(string $token): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        if ($bill->status === BillStatus::Processing) {
            $bill->update(['status' => BillStatus::Review]);
        }

        return to_route('receipt.edit', $token);
    }
}
