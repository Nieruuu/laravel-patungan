import type { PickableItem } from '@/types';

/**
 * A quick guess at what someone owes, worked out in the browser so the
 * number moves as they tick items. Each ticked item is shared equally with
 * the others who ate it, and the extra charge follows the item amounts.
 *
 * It can be a rupiah or so off: the server works out the exact amount
 * with BillCalculator once they press "Simpan".
 */
export function estimateTotal(
    items: PickableItem[],
    myId: number,
    myItemIds: number[],
    extra: number,
): number {
    let mySubtotal = 0;
    let itemsTotal = 0;

    for (const item of items) {
        itemsTotal += item.price;

        if (myItemIds.includes(item.id)) {
            const othersEating = item.pickedBy.filter((id) => id !== myId);
            mySubtotal += item.price / (othersEating.length + 1);
        }
    }

    const myExtra = itemsTotal === 0 ? 0 : (extra * mySubtotal) / itemsTotal;

    return Math.round(mySubtotal + myExtra);
}
