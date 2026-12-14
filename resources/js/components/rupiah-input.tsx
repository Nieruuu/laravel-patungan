import { useState } from 'react';
import type { ChangeEvent, ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

type RupiahInputProps = Omit<
    ComponentProps<typeof Input>,
    'value' | 'onChange' | 'type'
> & {
    value: number;
    onChange: (value: number) => void;
    /** Shows a +/− button, for amounts like "pembulatan" that can go below zero. */
    allowNegative?: boolean;
};

/**
 * A number field for rupiah. Shows "25.000" while you type, and gives
 * back the plain number 25000. Opens the number keypad on phones.
 */
export function RupiahInput({
    value,
    onChange,
    allowNegative = false,
    className,
    ...props
}: RupiahInputProps) {
    const [isNegative, setIsNegative] = useState(value < 0);

    function handleChange(event: ChangeEvent<HTMLInputElement>) {
        const digits = event.target.value.replace(/\D/g, '');
        const amount = digits === '' ? 0 : Number(digits);

        onChange(isNegative ? -amount : amount);
    }

    function toggleSign() {
        setIsNegative(!isNegative);
        onChange(-value);
    }

    return (
        <div className="flex gap-2">
            {allowNegative && (
                <Button
                    type="button"
                    variant="outline"
                    className="w-10 shrink-0 text-base"
                    onClick={toggleSign}
                    aria-label={isNegative ? 'Jadikan plus' : 'Jadikan minus'}
                >
                    {isNegative ? '−' : '+'}
                </Button>
            )}

            <div className="relative flex-1">
                <span className="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-muted-foreground">
                    Rp
                </span>
                <Input
                    type="text"
                    inputMode="numeric"
                    placeholder="0"
                    value={
                        value === 0
                            ? ''
                            : Math.abs(value).toLocaleString('id-ID')
                    }
                    onChange={handleChange}
                    className={cn('pl-9 text-right tabular-nums', className)}
                    {...props}
                />
            </div>
        </div>
    );
}
