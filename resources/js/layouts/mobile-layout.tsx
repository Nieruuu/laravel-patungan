import type { ReactNode } from 'react';

type MobileLayoutProps = {
    children: ReactNode;
};

/**
 * Every page is designed for phones first: one centred column,
 * never wider than a phone screen, even on a desktop browser.
 */
export default function MobileLayout({ children }: MobileLayoutProps) {
    return (
        <div className="min-h-svh bg-background">
            <main className="mx-auto flex min-h-svh w-full max-w-md flex-col px-5 py-8">
                {children}
            </main>
        </div>
    );
}
