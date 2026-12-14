import { Panel } from '@/components/panel';
import { formatRupiah } from '@/lib/rupiah';
import type { Item } from '@/types';

type UnassignedPanelProps = {
    /** The unpicked items plus their share of the extra charge. */
    total: number;
    items: Item[];
};

/**
 * Items nobody has picked yet. The bill cannot be locked until this is empty.
 */
export function UnassignedPanel({ total, items }: UnassignedPanelProps) {
    return (
        <Panel className="border-2 border-warning">
            <div className="flex items-baseline justify-between gap-3">
                <h2 className="font-semibold">Belum diambil</h2>
                <span className="font-semibold text-warning-foreground tabular-nums">
                    {formatRupiah(total)}
                </span>
            </div>
            <p className="mt-1 text-sm text-muted-foreground">
                Sudah termasuk bagiannya dari biaya tambahan. Minta teman
                memilih, atau pilihkan lewat menu di daftar peserta.
            </p>

            <ul className="mt-3 space-y-1 text-sm">
                {items.map((item) => (
                    <li key={item.id} className="flex justify-between gap-3">
                        <span className="truncate">{item.name}</span>
                        <span className="tabular-nums">
                            {formatRupiah(item.price)}
                        </span>
                    </li>
                ))}
            </ul>
        </Panel>
    );
}
