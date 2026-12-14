import { Checkbox } from '@/components/ui/checkbox';
import { formatRupiah } from '@/lib/rupiah';
import { cn } from '@/lib/utils';
import type { Item } from '@/types';

type BillItemRowProps = {
    item: Item;
    /** Names of everyone eating this item, shown under its name. */
    eaters: string[];
    /** Leave out to show the row without a checkbox. */
    onToggle?: () => void;
    /** Ticked, or for a row without a checkbox: outlined as yours. */
    checked?: boolean;
};

/**
 * One item on the shared bill. With onToggle, the whole row is a big
 * tap target that ticks the checkbox.
 */
export function BillItemRow({
    item,
    eaters,
    onToggle,
    checked = false,
}: BillItemRowProps) {
    const details = (
        <>
            <div className="min-w-0 flex-1">
                <p className="font-medium">{item.name}</p>
                <p className="text-sm text-muted-foreground">
                    {eaters.length > 0
                        ? eaters.join(', ')
                        : 'Belum ada yang ambil'}
                </p>
            </div>
            <span className="font-semibold tabular-nums">
                {formatRupiah(item.price)}
            </span>
        </>
    );

    if (onToggle === undefined) {
        return (
            <li
                className={cn(
                    'flex items-start gap-3 rounded-lg bg-card p-4',
                    checked && 'ring-2 ring-primary',
                )}
            >
                {details}
            </li>
        );
    }

    const checkboxId = `item-${item.id}`;

    return (
        <li>
            <label
                htmlFor={checkboxId}
                className="flex cursor-pointer items-start gap-3 rounded-lg bg-card p-4 ring-primary has-[[data-state=checked]]:ring-2"
            >
                <Checkbox
                    id={checkboxId}
                    checked={checked}
                    onCheckedChange={onToggle}
                    className="mt-0.5 size-5"
                />
                {details}
            </label>
        </li>
    );
}
