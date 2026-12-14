import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import PickController from '@/actions/App/Http/Controllers/PickController';
import { BillItemRow } from '@/components/bill/bill-item-row';
import { JoinForm } from '@/components/bill/join-form';
import { TotalsSummary } from '@/components/bill/totals-summary';
import InputError from '@/components/input-error';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { estimateTotal } from '@/lib/estimate';
import { formatRupiah } from '@/lib/rupiah';
import type { ParticipantTotal, PickableItem } from '@/types';

type Bill = {
    slug: string;
    title: string;
    /** Service + tax - discount + rounding. */
    extra: number;
    items: PickableItem[];
};

type Me = {
    id: number;
    name: string;
    total: number;
    itemIds: number[];
};

type ShowBillProps = {
    bill: Bill;
    participants: ParticipantTotal[];
    unassigned: number;
    /** Who this phone belongs to, or null for someone who has not joined. */
    me: Me | null;
    suggestedName: string | null;
    /** Only for the host: the way back to their host page. */
    hostUrl: string | null;
};

/**
 * The shared link friends open. New visitors give their name first;
 * after that they tick what they ate.
 */
export default function ShowBill({
    bill,
    participants,
    unassigned,
    me,
    suggestedName,
    hostUrl,
}: ShowBillProps) {
    function nameOf(participantId: number): string {
        if (participantId === me?.id) {
            return 'kamu';
        }

        return participants.find((p) => p.id === participantId)?.name ?? '';
    }

    return (
        <>
            <Head title={bill.title} />

            <header className="mb-6">
                {hostUrl && (
                    <Link
                        href={hostUrl}
                        className="mb-3 inline-flex items-center gap-1 text-sm font-medium text-primary"
                    >
                        <ArrowLeft className="size-4" />
                        Halaman kelola
                    </Link>
                )}
                <p className="text-sm text-muted-foreground">Patungan</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
            </header>

            {me === null ? (
                <div className="space-y-4">
                    <JoinForm
                        slug={bill.slug}
                        suggestedName={suggestedName ?? ''}
                    />

                    <h2 className="pt-2 font-semibold">Isi struk</h2>
                    <ul className="space-y-3">
                        {bill.items.map((item) => (
                            <BillItemRow
                                key={item.id}
                                item={item}
                                eaters={item.pickedBy.map(nameOf)}
                            />
                        ))}
                    </ul>

                    <TotalsSummary
                        participants={participants}
                        unassigned={unassigned}
                        myId={null}
                    />
                </div>
            ) : (
                <PickItems
                    bill={bill}
                    me={me}
                    nameOf={nameOf}
                    summary={
                        <TotalsSummary
                            participants={participants}
                            unassigned={unassigned}
                            myId={me.id}
                        />
                    }
                />
            )}
        </>
    );
}

type PickItemsProps = {
    bill: Bill;
    me: Me;
    nameOf: (participantId: number) => string;
    summary: ReactNode;
};

/**
 * Tick what you ate, see your estimate move, press "Simpan".
 */
function PickItems({ bill, me, nameOf, summary }: PickItemsProps) {
    const form = useForm({ item_ids: me.itemIds });
    const myItemIds = form.data.item_ids;

    function toggle(itemId: number) {
        form.setData(
            'item_ids',
            myItemIds.includes(itemId)
                ? myItemIds.filter((id) => id !== itemId)
                : [...myItemIds, itemId],
        );
    }

    /** Who eats this item, counting your unsaved ticks. */
    function eatersOf(item: PickableItem): string[] {
        const others = item.pickedBy.filter((id) => id !== me.id);
        const eaters = myItemIds.includes(item.id)
            ? [...others, me.id]
            : others;

        return eaters.map(nameOf);
    }

    function save(event: FormEvent) {
        event.preventDefault();

        form.submit(PickController.update(bill.slug), {
            preserveScroll: true,
            // The saved picks are the new starting point, so the
            // button goes back to "Pilihan tersimpan".
            onSuccess: () => form.setDefaults(),
        });
    }

    // Unsaved ticks show the browser's estimate; saved ones show the
    // exact amount the server worked out.
    const total = form.isDirty
        ? estimateTotal(bill.items, me.id, myItemIds, bill.extra)
        : me.total;
    const error = Object.values(form.errors)[0];

    return (
        <form onSubmit={save} className="flex flex-1 flex-col">
            <p className="mb-4 text-muted-foreground">
                Halo, {me.name}. Centang yang kamu makan. Item yang dimakan
                bareng dibagi rata.
            </p>

            <ul className="space-y-3">
                {bill.items.map((item) => (
                    <BillItemRow
                        key={item.id}
                        item={item}
                        eaters={eatersOf(item)}
                        checked={myItemIds.includes(item.id)}
                        onToggle={() => toggle(item.id)}
                    />
                ))}
            </ul>

            <div className="mt-6">{summary}</div>

            <StickyFooter>
                <InputError message={error} className="mb-3" />

                <div className="mb-3 flex items-baseline justify-between">
                    <span className="text-sm text-muted-foreground">
                        {form.isDirty ? 'Perkiraan tagihanmu' : 'Tagihanmu'}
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
