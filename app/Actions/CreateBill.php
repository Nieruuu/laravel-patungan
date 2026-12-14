<?php

namespace App\Actions;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Support\SecretToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Starts a new bill, from a receipt photo or empty for manual input.
 * The host joins it straight away as its first participant.
 */
final class CreateBill
{
    /**
     * @param  string  $hostToken  The secret for the host link. Only its hash is stored.
     * @param  UploadedFile|null  $photo  With a photo, the bill waits for the AI to read it.
     */
    public function handle(string $title, string $hostName, string $hostToken, ?UploadedFile $photo = null): Bill
    {
        $imagePath = $photo === null ? null : $this->store($photo);

        return DB::transaction(function () use ($title, $hostName, $hostToken, $imagePath) {
            $bill = Bill::create([
                'slug' => Str::random(10),
                'host_token_hash' => SecretToken::hash($hostToken),
                'title' => $title,
                'image_path' => $imagePath,
                'status' => $imagePath === null ? BillStatus::Review : BillStatus::Processing,
                'last_activity_at' => now(),
            ]);

            // The host's own phone is recognised by the same secret as the
            // host link, so opening that link on any phone lets them pick too.
            $bill->participants()->create([
                'name' => $hostName,
                'token_hash' => SecretToken::hash($hostToken),
                'is_host' => true,
            ]);

            return $bill;
        });
    }

    /**
     * Keeps the photo on the app's private disk, under a random name.
     */
    private function store(UploadedFile $photo): string
    {
        return $photo->store('receipts') ?: throw new RuntimeException('The receipt photo could not be saved.');
    }
}
