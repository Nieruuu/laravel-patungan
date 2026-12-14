<?php

namespace App\Actions;

use App\Billing\Rupiah;
use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Saves the host's corrected receipt and opens the bill for friends.
 * Also stores what the AI read, before the host checks it.
 */
final class SaveReceipt
{
    /**
     * @param  array{
     *     items: list<array{id: int|null, name: string, quantity: int, price: int}>,
     *     service: int, tax: int, discount: int, rounding: int, total: int,
     * }  $receipt
     */
    public function handle(Bill $bill, array $receipt): void
    {
        DB::transaction(function () use ($bill, $receipt) {
            $keptItemIds = [];

            foreach ($receipt['items'] as $line) {
                $keptItemIds = [...$keptItemIds, ...$this->saveLine($bill, $line)];
            }

            // Items the host removed. Their picks go with them (cascade).
            Item::query()
                ->where('bill_id', $bill->id)
                ->whereNotIn('id', $keptItemIds)
                ->delete();

            $bill->fill([
                'service' => $receipt['service'],
                'tax' => $receipt['tax'],
                'discount' => $receipt['discount'],
                'rounding' => $receipt['rounding'],
                'total' => $receipt['total'],
            ]);

            if ($bill->status === BillStatus::Review) {
                $bill->status = BillStatus::Open;
                $this->forgetPhoto($bill);
            }

            $bill->save();
        });
    }

    /**
     * Friends never see the photo, so it is deleted as soon as the bill
     * opens. The file goes only once the database change is saved.
     */
    private function forgetPhoto(Bill $bill): void
    {
        $photo = $bill->image_path;

        if ($photo === null) {
            return;
        }

        $bill->image_path = null;
        DB::afterCommit(fn () => Storage::delete($photo));
    }

    /**
     * One receipt line becomes one item per portion: "Es teh x3, 10.000"
     * is three items of 3.334, 3.333 and 3.333.
     *
     * An existing item keeps its id, and so its picks, even when the host
     * renames it or changes the price.
     *
     * @param  array{id: int|null, name: string, quantity: int, price: int}  $line
     * @return list<int> The ids of the items for this line.
     */
    private function saveLine(Bill $bill, array $line): array
    {
        $portions = Rupiah::divideEqually($line['price'], $line['quantity']);
        $ids = [];

        foreach ($portions as $index => $price) {
            $existingId = $index === 0 ? $line['id'] : null;

            $item = $existingId === null
                ? $bill->items()->make()
                : $bill->items()->findOrFail($existingId);

            $item->fill(['name' => $line['name'], 'price' => $price])->save();

            $ids[] = $item->id;
        }

        return $ids;
    }
}
