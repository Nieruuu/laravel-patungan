import { StickyFooter } from '@/components/sticky-footer';
import { formatRupiah } from '@/lib/rupiah';
import { cn } from '@/lib/utils';

type LockedTotalBarProps = {
    total: number;
    isPaid: boolean;
};

/**
 * The bottom bar once the bill is locked: the final amount and
 * whether the host has ticked it off as paid.
 */
export function LockedTotalBar({ total, isPaid }: LockedTotalBarProps) {
    return (
        <StickyFooter>
            <div className="flex items-center justify-between gap-3 rounded-lg bg-card p-4">
                <div>
                    <p className="text-sm text-muted-foreground">Tagihanmu</p>
                    <p className="text-xl font-bold tabular-nums">
                        {formatRupiah(total)}
                    </p>
                </div>
                <span
                    className={cn(
                        'rounded-full px-3 py-1 text-sm font-medium',
                        isPaid
                            ? 'bg-success/10 text-success'
                            : 'bg-muted text-muted-foreground',
                    )}
                >
                    {isPaid ? 'Lunas' : 'Belum lunas'}
                </span>
            </div>
        </StickyFooter>
    );
}
