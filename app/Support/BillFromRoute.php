<?php

namespace App\Support;

use App\Models\Bill;
use Illuminate\Http\Request;
use LogicException;

/**
 * Finds the bill a request is about. Friends reach it by its slug on
 * the shared link (/p/{bill}), the host by the secret token (/kelola/{token}).
 */
final class BillFromRoute
{
    public static function of(Request $request): Bill
    {
        $bill = $request->route('bill');
        $hostToken = $request->route('token');

        return match (true) {
            $bill instanceof Bill => $bill,
            is_string($hostToken) => Bill::findByHostTokenOrFail($hostToken),
            default => throw new LogicException('This route has no {bill} or {token}.'),
        };
    }

    /**
     * Whether the request came through the host's secret link.
     */
    public static function isHost(Request $request): bool
    {
        return is_string($request->route('token'));
    }
}
