import { Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { RupiahInput } from '@/components/rupiah-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** One line of the receipt while the host edits it. */
export type ReceiptLine = {
    /** Only used by React to tell rows apart. */
    key: string;
    /** The saved item, or null for a new line. */
    id: number | null;
    name: string;
    quantity: number;
    /** The price of the whole line, as printed on the receipt. */
    price: number;
};

type ReceiptLineRowProps = {
    line: ReceiptLine;
    errors: {
        name?: string;
        quantity?: string;
        price?: string;
    };
    canRemove: boolean;
    onChange: (changes: Partial<ReceiptLine>) => void;
    onRemove: () => void;
};

export function ReceiptLineRow({
    line,
    errors,
    canRemove,
    onChange,
    onRemove,
}: ReceiptLineRowProps) {
    const id = `line-${line.key}`;

    return (
        <li className="space-y-3 rounded-lg bg-card p-4">
            <div className="flex gap-2">
                <Label htmlFor={`${id}-name`} className="sr-only">
                    Nama item
                </Label>
                <Input
                    id={`${id}-name`}
                    value={line.name}
                    placeholder="Nama item"
                    maxLength={100}
                    onChange={(event) => onChange({ name: event.target.value })}
                />
                {canRemove && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={onRemove}
                        aria-label={`Hapus ${line.name || 'item'}`}
                    >
                        <Trash2 />
                    </Button>
                )}
            </div>

            <div className="flex gap-2">
                <div className="w-20 shrink-0 space-y-1">
                    <Label
                        htmlFor={`${id}-quantity`}
                        className="text-xs text-muted-foreground"
                    >
                        Jumlah
                    </Label>
                    <Input
                        id={`${id}-quantity`}
                        type="number"
                        inputMode="numeric"
                        min={1}
                        max={50}
                        value={line.quantity}
                        className="text-center tabular-nums"
                        onChange={(event) =>
                            onChange({ quantity: Number(event.target.value) })
                        }
                    />
                </div>
                <div className="flex-1 space-y-1">
                    <Label
                        htmlFor={`${id}-price`}
                        className="text-xs text-muted-foreground"
                    >
                        Harga total
                    </Label>
                    <RupiahInput
                        id={`${id}-price`}
                        value={line.price}
                        onChange={(price) => onChange({ price })}
                    />
                </div>
            </div>

            <InputError
                message={errors.name ?? errors.quantity ?? errors.price}
            />
        </li>
    );
}
