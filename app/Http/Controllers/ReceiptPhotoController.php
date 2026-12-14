<?php

namespace App\Http\Controllers;

use App\Actions\CreateBill;
use App\Http\Requests\ReadReceiptPhotoRequest;
use App\Jobs\ReadReceipt;
use App\Models\Bill;
use App\Support\SecretToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptPhotoController extends Controller
{
    /**
     * Start a bill from a receipt photo. The AI reads it in the background
     * while the host watches the waiting page.
     */
    public function store(ReadReceiptPhotoRequest $request, CreateBill $createBill): RedirectResponse
    {
        $hostToken = SecretToken::generate();

        $bill = $createBill->handle(
            title: $request->validated('title'),
            hostName: $request->validated('host_name'),
            hostToken: $hostToken,
            photo: $request->photo(),
        );

        ReadReceipt::dispatch($bill);

        return to_route('receipt.reading.show', $hostToken);
    }

    /**
     * The receipt photo, for the host's eyes only: it is kept on a private
     * disk and only reachable through the secret host link.
     */
    public function show(string $token): StreamedResponse
    {
        $bill = Bill::findByHostTokenOrFail($token);

        abort_if($bill->image_path === null, 404);

        return Storage::response($bill->image_path);
    }
}
