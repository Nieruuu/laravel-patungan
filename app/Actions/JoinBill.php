<?php

namespace App\Actions;

use App\Models\Bill;
use App\Models\Participant;
use App\Support\SecretToken;

/**
 * Adds someone to a bill.
 */
final class JoinBill
{
    /**
     * @param  string  $token  The secret for this person's cookie. Only its hash is stored.
     */
    public function handle(Bill $bill, string $name, string $token): Participant
    {
        return $bill->participants()->create([
            'name' => $bill->uniqueParticipantName($name),
            'token_hash' => SecretToken::hash($token),
        ]);
    }
}
