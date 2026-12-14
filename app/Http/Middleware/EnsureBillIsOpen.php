<?php

namespace App\Http\Middleware;

use App\Enums\BillStatus;
use App\Support\BillFromRoute;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards every route that changes who is on the bill or what they ate.
 * Once the host locks the bill, those requests are turned away here,
 * before any controller runs.
 */
class EnsureBillIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        $bill = BillFromRoute::of($request);

        if ($bill->status !== BillStatus::Locked) {
            return $next($request);
        }

        if (BillFromRoute::isHost($request)) {
            Inertia::flash('toast', ['type' => 'warning', 'message' => 'Tagihan sedang dikunci. Buka kunci dulu untuk mengubahnya.']);

            return to_route('host.show', $request->route('token'));
        }

        Inertia::flash('toast', ['type' => 'warning', 'message' => 'Tagihan sudah dikunci host, jadi tidak bisa diubah lagi.']);

        return to_route('bills.show', $bill);
    }
}
