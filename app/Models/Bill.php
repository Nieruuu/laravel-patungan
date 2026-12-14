<?php

namespace App\Models;

use App\Billing\BillCalculator;
use App\Billing\BillSplit;
use App\Billing\Charges;
use App\Billing\SplitItem;
use App\Enums\BillStatus;
use App\Support\SecretToken;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $slug
 * @property string $host_token_hash
 * @property string $title
 * @property string|null $image_path
 * @property bool $read_failed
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
    'slug', 'host_token_hash', 'title', 'image_path', 'read_failed', 'status',
    'service', 'tax', 'discount', 'rounding', 'total', 'payment_info', 'last_activity_at',
])]
class Bill extends Model
{
    use Prunable;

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
     * Who owes what right now. The rules themselves live in BillCalculator;
     * this only turns the rows in the database into its input.
     */
    public function split(): BillSplit
    {
        $this->loadMissing(['participants', 'items.participants']);

        return (new BillCalculator)->split(
            participants: self::idsOf($this->participants),
            items: array_values($this->items->map(fn (Item $item) => new SplitItem(
                price: $item->price,
                pickedBy: self::idsOf($item->participants),
            ))->all()),
            charges: $this->charges(),
        );
    }

    /**
     * @param  Collection<int, Participant>  $participants
     * @return list<int>
     */
    private static function idsOf(Collection $participants): array
    {
        return array_values($participants->map(fn (Participant $participant) => $participant->id)->all());
    }

    public function charges(): Charges
    {
        return new Charges(
            service: $this->service,
            tax: $this->tax,
            discount: $this->discount,
            rounding: $this->rounding,
        );
    }

    /**
     * The items as a pick list shows them, each with who ate it.
     *
     * @return list<array{id: int, name: string, price: int, pickedBy: list<int>}>
     */
    public function pickableItems(): array
    {
        $this->loadMissing('items.participants');

        return array_values($this->items->map(fn (Item $item) => [
            'id' => $item->id,
            'name' => $item->name,
            'price' => $item->price,
            'pickedBy' => self::idsOf($item->participants),
        ])->all());
    }

    /**
     * Items nobody has picked yet. The bill cannot be locked while there are any.
     *
     * @return Collection<int, Item>
     */
    public function unpickedItems(): Collection
    {
        $this->loadMissing('items.participants');

        return $this->items
            ->filter(fn (Item $item) => $item->participants->isEmpty())
            ->values();
    }

    /**
     * @return list<int>
     */
    public function itemIdsPickedBy(Participant $participant): array
    {
        $this->loadMissing('items.participants');

        return array_values($this->items
            ->filter(fn (Item $item) => $item->participants->contains($participant))
            ->map(fn (Item $item) => $item->id)
            ->all());
    }

    /**
     * A name for the join form, so people in a hurry can just tap "Gabung":
     * "Tamu 1", or "Tamu 2" when that one is taken, and so on.
     */
    public function suggestedGuestName(): string
    {
        $number = 1;

        while ($this->hasParticipantNamed("Tamu {$number}")) {
            $number++;
        }

        return "Tamu {$number}";
    }

    /**
     * The name itself when it is free, otherwise "Budi 2", "Budi 3", ...
     */
    public function uniqueParticipantName(string $name): string
    {
        $candidate = $name;
        $number = 2;

        while ($this->hasParticipantNamed($candidate)) {
            $candidate = "{$name} {$number}";
            $number++;
        }

        return $candidate;
    }

    /**
     * Names are compared without caring about capitals: "ani" is taken by "Ani".
     */
    private function hasParticipantNamed(string $name): bool
    {
        return $this->participants->contains(
            fn (Participant $participant) => mb_strtolower($participant->name) === mb_strtolower($name),
        );
    }

    /**
     * Bills nobody has changed for 30 days. The scheduler deletes them
     * every night with `php artisan model:prune` (see routes/console.php).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('last_activity_at', '<=', now()->subDays(30));
    }

    /**
     * Runs just before an old bill is deleted. Its items and participants
     * go with it in the database (cascade); the photo has to go by hand.
     */
    protected function pruning(): void
    {
        if ($this->image_path !== null) {
            Storage::delete($this->image_path);
        }
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => BillStatus::class,
            'read_failed' => 'boolean',
            'last_activity_at' => 'datetime',
        ];
    }
}
