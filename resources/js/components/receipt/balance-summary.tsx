import { CircleAlert, CircleCheck } from 'lucide-react';
import { formatRupiah } from '@/lib/rupiah';
import { cn } from '@/lib/utils';

type BalanceSummaryProps = {
    itemsTotal: number;
    extra: number;
    receiptTotal: number;
};

/**
 * Shows whether items + extra charges match the receipt total,
 * and if not, exactly how far off they are.
 */
export function BalanceSummary({
    itemsTotal,
    extra,
    receiptTotal,
}: BalanceSummaryProps) {
    const sum = itemsTotal + extra;
    const difference = receiptTotal - sum;
    const matches = difference === 0;

    return (
        <div
            role="status"
            className={cn(
                'flex gap-3 rounded-lg p-4 text-sm',
                matches
                    ? 'bg-success/10 text-success'
                    : 'bg-warning/20 text-warning-foreground',
            )}
        >
            {matches ? (
                <CircleCheck className="size-5 shrink-0" />
            ) : (
                <CircleAlert className="size-5 shrink-0" />
            )}

            <p className="tabular-nums">
                Item {formatRupiah(itemsTotal)} + biaya {formatRupiah(extra)} ={' '}
                <strong>{formatRupiah(sum)}</strong>.{' '}
                {matches ? (
                    'Cocok dengan total struk.'
                ) : (
                    <>
                        Total struk {formatRupiah(receiptTotal)}:{' '}
                        <strong>
                            {difference > 0 ? 'kurang' : 'lebih'}{' '}
                            {formatRupiah(Math.abs(difference))}
                        </strong>
                        .
                    </>
                )}
            </p>
        </div>
    );
}
