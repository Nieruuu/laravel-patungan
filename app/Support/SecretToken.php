<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Random tokens for secret links and cookies.
 *
 * Only the hash goes into the database, so a leaked database
 * does not leak working links.
 */
final class SecretToken
{
    public static function generate(): string
    {
        return Str::random(40);
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
