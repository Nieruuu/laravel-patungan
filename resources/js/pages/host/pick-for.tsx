import { Head } from '@inertiajs/react';
import HostController from '@/actions/App/Http/Controllers/HostController';
import HostPickController from '@/actions/App/Http/Controllers/HostPickController';
import { BackLink } from '@/components/back-link';
import { PickItemsForm } from '@/components/bill/pick-items-form';
import type { Picker } from '@/components/bill/pick-items-form';
import type { PickableItem } from '@/types';

type PickForProps = {
    hostToken: string;
    bill: {
        title: string;
        /** Service + tax - discount + rounding. */
        extra: number;
        items: PickableItem[];
    };
    participants: { id: number; name: string }[];
    participant: Picker & { name: string };
};

/**
 * "Pilih item untuknya": the host ticks items for someone else,
 * such as a friend without a phone.
 */
export default function PickFor({
    hostToken,
    bill,
    participants,
    participant,
}: PickForProps) {
    function nameOf(participantId: number): string {
        return participants.find((p) => p.id === participantId)?.name ?? '';
    }

    return (
        <>
            <Head title={`Pilih item untuk ${participant.name}`} />

            <header className="mb-6">
                <BackLink href={HostController.show(hostToken)}>
                    Halaman kelola
                </BackLink>
                <p className="text-sm text-muted-foreground">{bill.title}</p>
                <h1 className="text-2xl font-bold">
                    Pilih item untuk {participant.name}
                </h1>
            </header>

            <PickItemsForm
                items={bill.items}
                extra={bill.extra}
                picker={participant}
                action={HostPickController.update([hostToken, participant.id])}
                nameOf={nameOf}
                totalLabel={`Tagihan ${participant.name}`}
            />
        </>
    );
}
