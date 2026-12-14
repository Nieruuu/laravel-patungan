import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import MobileLayout from '@/layouts/mobile-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Patungan';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: () => MobileLayout,
    strictMode: true,
    withApp(app) {
        return (
            <>
                {app}
                <Toaster />
            </>
        );
    },
    progress: {
        color: '#4f46e5',
    },
});
