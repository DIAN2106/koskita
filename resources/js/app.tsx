import { createInertiaApp } from '@inertiajs/react';
import { TooltipProvider } from '@/components/ui/tooltip';
import LayoutPengunjung from '@/layouts/layout-pengunjung';

const appName = import.meta.env.VITE_APP_NAME || 'KosKita';

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    layout: () => LayoutPengunjung,
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>{app}</TooltipProvider>
        );
    },
    progress: {
        color: '#1673B8',
    },
});
