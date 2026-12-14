import type { ReactNode } from 'react';

/**
 * Keeps the main button of a page within thumb reach at the bottom
 * of the screen, while the content above it scrolls.
 */
export function StickyFooter({ children }: { children: ReactNode }) {
    return (
        <div className="sticky bottom-0 -mx-5 mt-auto bg-background px-5 pt-4 pb-5">
            {children}
        </div>
    );
}
