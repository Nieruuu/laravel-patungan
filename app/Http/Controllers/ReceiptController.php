<?php

namespace App\Http\Controllers;

use App\Actions\SaveReceipt;
use App\Enums\BillStatus;
use App\Http\Requests\UpdateReceiptRequest;
use App\Models\Bill;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ReceiptController extends Controller
{
    /**
     * The host checks and corrects the receipt.
     */
    public function edit(string $token): Response|RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        // Wait until the AI has read the photo.
        if ($bill->status === BillStatus::Processing) {
            return to_route('receipt.reading.show', $token);
        }

        return Inertia::render('receipt/edit', [
            'hostToken' => $token,
            'bill' => [
                'title' => $bill->title,
                'status' => $bill->status,
                'readFailed' => $bill->read_failed,
                'photoUrl' => $bill->image_path === null ? null : route('receipt.photo.show', $token),
                'items' => $bill->items->map(fn (Item $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'price' => $item->price,
                ])->all(),
                'service' => $bill->service,
                'tax' => $bill->tax,
                'discount' => $bill->discount,
                'rounding' => $bill->rounding,
                'total' => $bill->total,
            ],
        ]);
    }

    /**
     * Save the corrected receipt. The first save opens the bill for friends.
     */
    public function update(UpdateReceiptRequest $request, SaveReceipt $saveReceipt, string $token): RedirectResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);
        $isFirstSave = $bill->status === BillStatus::Review;

        $saveReceipt->handle($bill, $request->receipt());

        if ($isFirstSave) {
            // Shown once on the host page: "save this link".
            Inertia::flash('linkCreated', true);
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => 'Struk diperbarui.']);
        }

        return to_route('host.show', $token);
    }
}
