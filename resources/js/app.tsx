import '../css/app.css';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { Toaster } from 'sonner';
import { route as routeFn } from 'ziggy-js';

declare global {
    const route: typeof routeFn;
}

createInertiaApp({
    title: (title) => (title ? `${title} | Alipan Dental Clinic` : 'Alipan Dental Clinic'),
    resolve: (name) => resolvePageComponent(`./Pages/${name}.tsx`, import.meta.glob('./Pages/**/*.tsx')),
    setup({ el, App, props }) {
        createRoot(el).render(
            <>
                <App {...props} />
                <Toaster position="top-center" richColors />
            </>,
        );
    },
    progress: { color: '#4F6348' },
});
