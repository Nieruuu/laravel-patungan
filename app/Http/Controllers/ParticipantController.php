<?php

namespace App\Http\Controllers;

use App\Actions\JoinBill;
use App\Http\Requests\JoinBillRequest;
use App\Models\Bill;
use App\Support\ParticipantCookie;
use App\Support\SecretToken;
use Illuminate\Http\RedirectResponse;

class ParticipantController extends Controller
{
    /**
     * Join the bill with a name. The phone is remembered with a cookie.
     */
    public function store(JoinBillRequest $request, Bill $bill, JoinBill $joinBill): RedirectResponse
    {
        // A phone that already joined (a double tap, or the back button)
        // stays the same person.
        if (ParticipantCookie::participant($request, $bill) === null) {
            $token = SecretToken::generate();

            $joinBill->handle($bill, $request->validated('name'), $token);
            ParticipantCookie::remember($bill, $token);
        }

        return to_route('bills.show', $bill);
    }
}
