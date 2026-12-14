import { Head } from '@inertiajs/react';
import { formatRupiah } from '@/lib/rupiah';
import type { Item } from '@/types';

type ShowBillProps = {
    bill: {
        title: string;
        items: Item[];
    };
};

/**
 * The shared link friends open. Picking items comes in the next step;
 * for now it lists what is on the receipt.
 */
export default function ShowBill({ bill }: ShowBillProps) {
    return (
        <>
            <Head title={bill.title} />

            <header className="mb-6">
                <p className="text-sm text-muted-foreground">Patungan</p>
                <h1 className="text-2xl font-bold">{bill.title}</h1>
            </header>

            <ul className="space-y-3">
                {bill.items.map((item) => (
                    <li
                        key={item.id}
                        className="flex items-center justify-between rounded-lg bg-card p-4"
                    >
                        <span>{item.name}</span>
                        <span className="font-semibold tabular-nums">
                            {formatRupiah(item.price)}
                        </span>
                    </li>
                ))}
            </ul>
        </>
    );
}
