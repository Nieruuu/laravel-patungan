import { Link, router } from '@inertiajs/react';
import { Ellipsis } from 'lucide-react';
import { useState } from 'react';
import HostParticipantController from '@/actions/App/Http/Controllers/HostParticipantController';
import HostPickController from '@/actions/App/Http/Controllers/HostPickController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { BillParticipant } from '@/types';

type ParticipantMenuProps = {
    hostToken: string;
    participant: BillParticipant;
};

/**
 * The ⋯ menu while the bill is open: pick items for this person,
 * or remove them after a confirmation.
 */
export function ParticipantMenu({
    hostToken,
    participant,
}: ParticipantMenuProps) {
    const [confirmingRemoval, setConfirmingRemoval] = useState(false);
    const [removing, setRemoving] = useState(false);

    function remove() {
        router.visit(
            HostParticipantController.destroy([hostToken, participant.id]),
            {
                preserveScroll: true,
                onStart: () => setRemoving(true),
                onFinish: () => setRemoving(false),
            },
        );
    }

    return (
        <>
            {/* modal={false} lets the dialog open cleanly from the menu. */}
            <DropdownMenu modal={false}>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`Menu untuk ${participant.name}`}
                    >
                        <Ellipsis />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem asChild>
                        <Link
                            href={HostPickController.edit([
                                hostToken,
                                participant.id,
                            ])}
                        >
                            {participant.isHost
                                ? 'Pilih itemku'
                                : 'Pilih item untuknya'}
                        </Link>
                    </DropdownMenuItem>
                    {!participant.isHost && (
                        <DropdownMenuItem
                            variant="destructive"
                            onSelect={() => setConfirmingRemoval(true)}
                        >
                            Hapus
                        </DropdownMenuItem>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>

            <Dialog
                open={confirmingRemoval}
                onOpenChange={setConfirmingRemoval}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Hapus {participant.name}?</DialogTitle>
                        <DialogDescription>
                            Pilihan itemnya ikut terhapus, jadi item itu kembali
                            ke "Belum diambil".
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="outline">Batal</Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            onClick={remove}
                            disabled={removing}
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
