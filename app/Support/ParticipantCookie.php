<?php

namespace App\Support;

use App\Models\Bill;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * How a phone is remembered on a bill without logging in:
 * one cookie per bill, holding that participant's secret token.
 */
final class ParticipantCookie
{
    private const THIRTY_DAYS_IN_MINUTES = 60 * 24 * 30;

    public static function name(Bill $bill): string
    {
        return 'patungan_'.$bill->slug;
    }

    /**
     * Send the cookie with the next response.
     */
    public static function remember(Bill $bill, string $token): void
    {
        Cookie::queue(self::name($bill), $token, self::THIRTY_DAYS_IN_MINUTES);
    }

    /**
     * The token in this phone's cookie, if it has one.
     */
    public static function token(Request $request, Bill $bill): ?string
    {
        $token = $request->cookie(self::name($bill));

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * Who this phone belongs to on the bill, or null for a new visitor.
     */
    public static function participant(Request $request, Bill $bill): ?Participant
    {
        $token = self::token($request, $bill);

        if ($token === null) {
            return null;
        }

        return $bill->participants()
            ->where('token_hash', SecretToken::hash($token))
            ->first();
    }
}
