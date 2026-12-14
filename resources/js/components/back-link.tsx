import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';

type BackLinkProps = {
    href: InertiaLinkProps['href'];
    children: ReactNode;
};

/**
 * A small "← Back" link above a page title.
 */
export function BackLink({ href, children }: BackLinkProps) {
    return (
        <Link
            href={href}
            className="mb-3 inline-flex items-center gap-1 text-sm font-medium text-primary"
        >
            <ArrowLeft className="size-4" />
            {children}
        </Link>
    );
}
