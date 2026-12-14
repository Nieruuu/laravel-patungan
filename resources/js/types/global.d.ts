import type { FlashToast } from '@/types';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            [key: string]: unknown;
        };
        flashDataType: {
            toast?: FlashToast;
            /** Set once, right after the host creates the shared link. */
            linkCreated?: boolean;
        };
    }
}

export {};
