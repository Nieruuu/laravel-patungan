<?php

namespace App\Http\Controllers;

use App\Actions\CreateBill;
use App\Http\Requests\StoreBillRequest;
use App\Models\Bill;
use App\Models\Item;
use App\Support\SecretToken;
use Illuminate\Http\RedirectResponse;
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
    public function show(string $slug): Response
    {
        $bill = Bill::query()->where('slug', $slug)->firstOrFail();

        return Inertia::render('bills/show', [
            'bill' => [
                'title' => $bill->title,
                'items' => $bill->items->map(fn (Item $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'price' => $item->price,
                ])->all(),
            ],
        ]);
    }
}
