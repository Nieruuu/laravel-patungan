<?php

namespace App\Models;

use App\Enums\BillStatus;
use App\Support\SecretToken;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $host_token_hash
 * @property string $title
 * @property string|null $image_path
 * @property BillStatus $status
 * @property int $service
 * @property int $tax
 * @property int $discount
 * @property int $rounding
 * @property int $total
 * @property string|null $payment_info
 * @property Carbon|null $last_activity_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'slug', 'host_token_hash', 'title', 'status',
    'service', 'tax', 'discount', 'rounding', 'total',
])]
class Bill extends Model
{
    /**
     * Find the bill a secret host link points to, or show a 404 page.
     */
    public static function findByHostTokenOrFail(string $token): self
    {
        return self::query()
            ->where('host_token_hash', SecretToken::hash($token))
            ->firstOrFail();
    }

    /**
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->orderBy('id');
    }

    /**
     * Everyone sharing the bill, in the order they joined.
     *
     * @return HasMany<Participant, $this>
     */
    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class)->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BillStatus::class,
            'last_activity_at' => 'datetime',
        ];
    }
}
