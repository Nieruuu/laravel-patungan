import { useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { BillItemRow } from '@/components/bill/bill-item-row';
import InputError from '@/components/input-error';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { estimateTotal } from '@/lib/estimate';
import { formatRupiah } from '@/lib/rupiah';
import type { PickableItem } from '@/types';
import type { RouteDefinition } from '@/wayfinder';

/** The person the ticks are for, as the server last saved them. */
export type Picker = {
    id: number;
    total: number;
    itemIds: number[];
};

type PickItemsFormProps = {
    items: PickableItem[];
    /** Service + tax - discount + rounding. */
    extra: number;
    picker: Picker;
    /** Where "Simpan" sends the picks. */
    action: RouteDefinition<'put'>;
    nameOf: (participantId: number) => string;
    /** "Tagihanmu", or "Tagihan Budi" when the host picks for Budi. */
    totalLabel: string;
    /** Shown between the items and the bottom bar. */
    children?: ReactNode;
};

/**
 * Tick items, watch the estimate move, press "Simpan". Used by friends
 * on the shared link and by the host picking for someone else.
 */
export function PickItemsForm({
    items,
    extra,
    picker,
    action,
    nameOf,
    totalLabel,
    children,
}: PickItemsFormProps) {
    const form = useForm({ item_ids: picker.itemIds });
    const pickedIds = form.data.item_ids;

    function toggle(itemId: number) {
        form.setData(
            'item_ids',
            pickedIds.includes(itemId)
                ? pickedIds.filter((id) => id !== itemId)
                : [...pickedIds, itemId],
        );
    }

    /** Who eats this item, counting the unsaved ticks. */
    function eatersOf(item: PickableItem): string[] {
        const others = item.pickedBy.filter((id) => id !== picker.id);
        const eaters = pickedIds.includes(item.id)
            ? [...others, picker.id]
            : others;

        return eaters.map(nameOf);
    }

    function save(event: FormEvent) {
        event.preventDefault();

        form.submit(action, {
            preserveScroll: true,
            // The saved picks are the new starting point, so the
            // button goes back to "Pilihan tersimpan".
            onSuccess: () => form.setDefaults(),
        });
    }

    // Unsaved ticks show the browser's estimate; saved ones show the
    // exact amount the server worked out.
    const total = form.isDirty
        ? estimateTotal(items, picker.id, pickedIds, extra)
        : picker.total;
    const error = Object.values(form.errors)[0];

    return (
        <form onSubmit={save} className="flex flex-1 flex-col">
            <ul className="space-y-3">
                {items.map((item) => (
                    <BillItemRow
                        key={item.id}
                        item={item}
                        eaters={eatersOf(item)}
                        checked={pickedIds.includes(item.id)}
                        onToggle={() => toggle(item.id)}
                    />
                ))}
            </ul>

            {children && <div className="mt-6">{children}</div>}

            <StickyFooter>
                <InputError message={error} className="mb-3" />

                <div className="mb-3 flex items-baseline justify-between">
                    <span className="text-sm text-muted-foreground">
                        {totalLabel}
                        {form.isDirty && ' (perkiraan)'}
                    </span>
                    <span className="text-xl font-bold tabular-nums">
                        {formatRupiah(total)}
                    </span>
                </div>

                <Button
                    type="submit"
                    className="h-12 w-full text-base"
                    disabled={!form.isDirty || form.processing}
                >
                    {form.isDirty ? 'Simpan pilihan' : 'Pilihan tersimpan'}
                </Button>
            </StickyFooter>
        </form>
    );
}
