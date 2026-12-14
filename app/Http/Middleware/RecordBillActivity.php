<?php

namespace App\Http\Middleware;

use App\Support\BillFromRoute;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Notes when someone last changed a bill, the host or a friend. Bills
 * nobody changes for 30 days are deleted (see Bill::prunable()). Only
 * looking at a bill (a GET request) does not count.
 */
class RecordBillActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe()) {
            BillFromRoute::of($request)->update(['last_activity_at' => now()]);
        }

        return $next($request);
    }
}
