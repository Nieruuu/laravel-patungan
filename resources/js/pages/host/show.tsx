import { Head, Link, usePage } from '@inertiajs/react';
import ReceiptController from '@/actions/App/Http/Controllers/ReceiptController';
import { LockBar } from '@/components/host/lock-bar';
import { ParticipantsPanel } from '@/components/host/participants-panel';
import { PaymentInfoPanel } from '@/components/host/payment-info-panel';
import { SaveLinkWarning } from '@/components/host/save-link-warning';
import { ShareLinkPanel } from '@/components/host/share-link-panel';
import { UnassignedPanel } from '@/components/host/unassigned-panel';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/rupiah';
import type { BillParticipant, BillStatus, Item } from '@/types';

type HostShowProps = {
    hostToken: string;
    shareUrl: string;
    bill: {
        title: string;
        status: BillStatus;
        total: number;
        paymentInfo: string | null;
    };
    participants: BillParticipant[];
    unassigned: {
        total: number;
        items: Item[];
    };
};

/**
 * The host's Kelola page: share the link, see who owes what, look after
 * the people on the bill, and lock it once every item has an owner.
 */
export default function HostShow({
    hostToken,
    shareUrl,
    bill,
    participants,
    unassigned,
}: HostShowProps) {
    const { flash } = usePage();
    const isLocked = bill.status === 'locked';
    const hasUnpickedItems = unassigned.items.length > 0;

    return (
        <>
            <Head title={`Kelola ${bill.title}`} />

            <header className="mb-6">
                <p className="text-sm text-muted-foreground">Kelola</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
                <p className="mt-1 text-sm text-muted-foreground">
                    {isLocked ? 'Dikunci' : 'Terbuka'} · Total struk{' '}
                    <span className="font-semibold text-foreground tabular-nums">
                        {formatRupiah(bill.total)}
                    </span>
                </p>
            </header>

            <div className="flex flex-1 flex-col">
                <div className="space-y-4">
                    {flash.linkCreated && <SaveLinkWarning />}

                    <ShareLinkPanel shareUrl={shareUrl} title={bill.title} />

                    {/* The receipt cannot change once the bill is locked. */}
                    {isLocked ? (
                        <Button
                            variant="secondary"
                            className="h-11 w-full"
                            asChild
                        >
                            <Link href={shareUrl}>Lihat halaman patungan</Link>
                        </Button>
                    ) : (
                        <div className="grid grid-cols-2 gap-3">
                            <Button
                                variant="secondary"
                                className="h-11"
                                asChild
                            >
                                <Link href={shareUrl}>Pilih itemku</Link>
                            </Button>
                            <Button variant="outline" className="h-11" asChild>
                                <Link href={ReceiptController.edit(hostToken)}>
                                    Koreksi struk
                                </Link>
                            </Button>
                        </div>
                    )}

                    {hasUnpickedItems && (
                        <UnassignedPanel
                            total={unassigned.total}
                            items={unassigned.items}
                        />
                    )}

                    <ParticipantsPanel
                        hostToken={hostToken}
                        participants={participants}
                        isLocked={isLocked}
                    />

                    <PaymentInfoPanel
                        hostToken={hostToken}
                        paymentInfo={bill.paymentInfo}
                    />
                </div>

                <LockBar
                    hostToken={hostToken}
                    isLocked={isLocked}
                    unassignedTotal={unassigned.total}
                    hasUnpickedItems={hasUnpickedItems}
                    someoneHasPaid={participants.some(
                        (participant) =>
                            !participant.isHost && participant.isPaid,
                    )}
                />
            </div>
        </>
    );
}
