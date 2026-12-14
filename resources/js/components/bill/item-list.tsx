import { BillItemRow } from '@/components/bill/bill-item-row';
import type { PickableItem } from '@/types';

type ItemListProps = {
    items: PickableItem[];
    nameOf: (participantId: number) => string;
    /** Items to outline as yours. */
    myItemIds?: number[];
};

/**
 * The receipt items without checkboxes: for visitors who have not
 * joined yet, and for everyone once the bill is locked.
 */
export function ItemList({ items, nameOf, myItemIds = [] }: ItemListProps) {
    return (
        <ul className="space-y-3">
            {items.map((item) => (
                <BillItemRow
                    key={item.id}
                    item={item}
                    eaters={item.pickedBy.map(nameOf)}
                    checked={myItemIds.includes(item.id)}
                />
            ))}
        </ul>
    );
}
