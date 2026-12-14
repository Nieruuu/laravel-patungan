import { Head } from '@inertiajs/react';
import PickController from '@/actions/App/Http/Controllers/PickController';
import { BackLink } from '@/components/back-link';
import { ItemList } from '@/components/bill/item-list';
import { JoinForm } from '@/components/bill/join-form';
import { LockedTotalBar } from '@/components/bill/locked-total-bar';
import { PaymentInfoNotice } from '@/components/bill/payment-info-notice';
import { PickItemsForm } from '@/components/bill/pick-items-form';
import type { Picker } from '@/components/bill/pick-items-form';
import { TotalsSummary } from '@/components/bill/totals-summary';
import type { BillStatus, ParticipantTotal, PickableItem } from '@/types';

type Bill = {
    slug: string;
    title: string;
    status: BillStatus;
    /** Only sent once the bill is locked. */
    paymentInfo: string | null;
    /** Service + tax - discount + rounding. */
    extra: number;
    items: PickableItem[];
};

type Me = Picker & {
    name: string;
    isPaid: boolean;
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
 * The shared link friends open. It shows one of three things:
 * a name form for new visitors, the tick list for people who joined,
 * or the final amounts once the host has locked the bill.
 */
export default function ShowBill({
    bill,
    participants,
    unassigned,
    me,
    suggestedName,
    hostUrl,
}: ShowBillProps) {
    const isLocked = bill.status === 'locked';

    function nameOf(participantId: number): string {
        if (participantId === me?.id) {
            return 'kamu';
        }

        return participants.find((p) => p.id === participantId)?.name ?? '';
    }

    const summary = (
        <TotalsSummary
            participants={participants}
            unassigned={unassigned}
            myId={me?.id ?? null}
            showPaid={isLocked}
        />
    );

    return (
        <>
            <Head title={bill.title} />

            <header className="mb-6">
                {hostUrl && <BackLink href={hostUrl}>Halaman kelola</BackLink>}
                <p className="text-sm text-muted-foreground">Patungan</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
            </header>

            {isLocked && (
                <div className="flex flex-1 flex-col">
                    <div className="space-y-4">
                        <p className="text-muted-foreground">
                            {me === null
                                ? 'Tagihan sudah dikunci host. Kalau kamu ikut makan tapi belum terdaftar, hubungi host.'
                                : `Halo, ${me.name}. Tagihan sudah dikunci host, jadi ini angka akhirnya.`}
                        </p>

                        {me !== null && bill.paymentInfo && (
                            <PaymentInfoNotice paymentInfo={bill.paymentInfo} />
                        )}

                        <ItemList
                            items={bill.items}
                            nameOf={nameOf}
                            myItemIds={me?.itemIds}
                        />

                        {summary}
                    </div>

                    {me !== null && (
                        <LockedTotalBar total={me.total} isPaid={me.isPaid} />
                    )}
                </div>
            )}

            {!isLocked && me === null && (
                <div className="space-y-4">
                    <JoinForm
                        slug={bill.slug}
                        suggestedName={suggestedName ?? ''}
                    />

                    <h2 className="pt-2 font-semibold">Isi struk</h2>
                    <ItemList items={bill.items} nameOf={nameOf} />

                    {summary}
                </div>
            )}

            {!isLocked && me !== null && (
                <>
                    <p className="mb-4 text-muted-foreground">
                        Halo, {me.name}. Centang yang kamu makan. Item yang
                        dimakan bareng dibagi rata.
                    </p>

                    <PickItemsForm
                        items={bill.items}
                        extra={bill.extra}
                        picker={me}
                        action={PickController.update(bill.slug)}
                        nameOf={nameOf}
                        totalLabel="Tagihanmu"
                    >
                        {summary}
                    </PickItemsForm>
                </>
            )}
        </>
    );
}
