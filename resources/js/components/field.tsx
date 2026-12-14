import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

type FieldProps = {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: string;
    children: ReactNode;
};

/**
 * A label, the input below it, and its validation error if there is one.
 */
export function Field({ label, htmlFor, error, hint, children }: FieldProps) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            {hint && !error && (
                <p className="text-sm text-muted-foreground">{hint}</p>
            )}
            <InputError message={error} />
        </div>
    );
}
