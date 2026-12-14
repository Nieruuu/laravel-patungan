import { router, usePage } from '@inertiajs/react';
import { Lock, LockOpen } from 'lucide-react';
import { useState } from 'react';
import LockController from '@/actions/App/Http/Controllers/LockController';
import InputError from '@/components/input-error';
import { StickyFooter } from '@/components/sticky-footer';
import { Button } from '@/components/ui/button';
import { formatRupiah } from '@/lib/rupiah';

type LockBarProps = {
    hostToken: string;
    isLocked: boolean;
    /** What nobody has picked yet. Locking waits until this is 0. */
    unassignedTotal: number;
    hasUnpickedItems: boolean;
    /** Someone other than the host is ticked as paid. */
    someoneHasPaid: boolean;
};

/**
 * "Kunci tagihan" or "Buka kunci" at the bottom of the Kelola page.
 * When the button cannot be used, the reason is shown right above it.
 */
export function LockBar({
    hostToken,
    isLocked,
    unassignedTotal,
    hasUnpickedItems,
    someoneHasPaid,
}: LockBarProps) {
    const { errors } = usePage().props;
    const [processing, setProcessing] = useState(false);

    let reasonItCannot: string | null = null;

    if (!isLocked && hasUnpickedItems) {
        reasonItCannot = `Masih ada ${formatRupiah(unassignedTotal)} yang belum diambil.`;
    }

    if (isLocked && someoneHasPaid) {
        reasonItCannot = 'Batalkan tanda lunas dulu untuk membuka kunci.';
    }

    const hint = isLocked
        ? 'Buka kunci kalau ada pilihan yang perlu diperbaiki.'
        : 'Setelah dikunci, pilihan tidak bisa diubah lagi dan teman-teman melihat info cara bayar.';

    function toggleLock() {
        router.visit(
            isLocked
                ? LockController.destroy(hostToken)
                : LockController.store(hostToken),
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );
    }

    return (
        <StickyFooter>
            <InputError message={errors.bill} className="mb-2" />

            <p
                className={
                    reasonItCannot
                        ? 'mb-3 text-sm text-warning-foreground'
                        : 'mb-3 text-sm text-muted-foreground'
                }
            >
                {reasonItCannot ?? hint}
            </p>

            <Button
                variant={isLocked ? 'outline' : 'default'}
                className="h-12 w-full text-base"
                disabled={reasonItCannot !== null || processing}
                onClick={toggleLock}
            >
                {isLocked ? <LockOpen /> : <Lock />}
                {isLocked ? 'Buka kunci' : 'Kunci tagihan'}
            </Button>
        </StickyFooter>
    );
}
