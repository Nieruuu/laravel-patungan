<?php

namespace App\Actions;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Support\SecretToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Starts a new bill. The host joins it straight away as its first participant.
 */
final class CreateBill
{
    /**
     * @param  string  $hostToken  The secret for the host link. Only its hash is stored.
     */
    public function handle(string $title, string $hostName, string $hostToken): Bill
    {
        return DB::transaction(function () use ($title, $hostName, $hostToken) {
            $bill = Bill::create([
                'slug' => Str::random(10),
                'host_token_hash' => SecretToken::hash($hostToken),
                'title' => $title,
                'status' => BillStatus::Review,
            ]);

            $bill->participants()->create([
                'name' => $hostName,
                'token_hash' => SecretToken::hash(SecretToken::generate()),
                'is_host' => true,
            ]);

            return $bill;
        });
    }
}
