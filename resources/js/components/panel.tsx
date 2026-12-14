import type { ComponentProps } from 'react';
import { cn } from '@/lib/utils';

/**
 * A white card on the grey page background.
 */
export function Panel({ className, ...props }: ComponentProps<'section'>) {
    return (
        <section
            className={cn('rounded-lg bg-card p-5', className)}
            {...props}
        />
    );
}
