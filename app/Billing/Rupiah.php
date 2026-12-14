<?php

namespace App\Billing;

/**
 * Small helpers for amounts in whole rupiah.
 */
final class Rupiah
{
    /**
     * Write an amount the Indonesian way: 25000 becomes "Rp25.000".
     */
    public static function format(int $amount): string
    {
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }

    /**
     * Divide an amount into equal whole-rupiah parts.
     * Leftover rupiah go one each to the first parts.
     *
     * Example: 10.000 into 3 parts is [3.334, 3.333, 3.333].
     *
     * @return list<int>
     */
    public static function divideEqually(int $amount, int $parts): array
    {
        $base = intdiv($amount, $parts);
        $leftover = $amount % $parts;

        $shares = [];

        for ($i = 0; $i < $parts; $i++) {
            $shares[] = $i < $leftover ? $base + 1 : $base;
        }

        return $shares;
    }
}
