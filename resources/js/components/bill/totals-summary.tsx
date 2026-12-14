import { Panel } from '@/components/panel';
import { formatRupiah } from '@/lib/rupiah';
import type { ParticipantTotal } from '@/types';

type TotalsSummaryProps = {
    participants: ParticipantTotal[];
    /** What nobody has picked yet, extra charge included. */
    unassigned: number;
    myId: number | null;
};

/**
 * Everyone's total, so the whole group can see the bill adds up.
 */
export function TotalsSummary({
    participants,
    unassigned,
    myId,
}: TotalsSummaryProps) {
    return (
        <Panel>
            <h2 className="font-semibold">Rekap semua orang</h2>

            <ul className="mt-3 divide-y">
                {participants.map((participant) => (
                    <li
                        key={participant.id}
                        className="flex justify-between gap-3 py-2"
                    >
                        <span className="truncate">
                            {participant.name}
                            {participant.id === myId && (
                                <span className="text-muted-foreground">
                                    {' '}
                                    (kamu)
                                </span>
                            )}
                        </span>
                        <span className="tabular-nums">
                            {formatRupiah(participant.total)}
                        </span>
                    </li>
                ))}
            </ul>

            {unassigned > 0 ? (
                <p className="mt-3 flex justify-between gap-3 rounded-md bg-warning/20 px-3 py-2 text-sm text-warning-foreground">
                    <span>Belum diambil</span>
                    <span className="font-semibold tabular-nums">
                        {formatRupiah(unassigned)}
                    </span>
                </p>
            ) : (
                <p className="mt-3 rounded-md bg-success/10 px-3 py-2 text-sm text-success">
                    Semua item sudah ada yang ambil.
                </p>
            )}
        </Panel>
    );
}
