import { PaidCheckbox } from '@/components/host/paid-checkbox';
import { ParticipantMenu } from '@/components/host/participant-menu';
import { formatRupiah } from '@/lib/rupiah';
import type { BillParticipant } from '@/types';

type ParticipantRowProps = {
    hostToken: string;
    participant: BillParticipant;
    isLocked: boolean;
};

/**
 * One person on the Kelola page: name and total, then the ⋯ menu while
 * the bill is open, or the "Lunas" tick once it is locked.
 */
export function ParticipantRow({
    hostToken,
    participant,
    isLocked,
}: ParticipantRowProps) {
    return (
        <li className="flex items-center gap-2 py-3">
            <span className="min-w-0 flex-1 truncate">
                {participant.name}
                {participant.isHost && (
                    <span className="text-muted-foreground"> (kamu)</span>
                )}
            </span>
            <span className="font-semibold tabular-nums">
                {formatRupiah(participant.total)}
            </span>

            {isLocked ? (
                <PaidCheckbox hostToken={hostToken} participant={participant} />
            ) : (
                <ParticipantMenu
                    hostToken={hostToken}
                    participant={participant}
                />
            )}
        </li>
    );
}
