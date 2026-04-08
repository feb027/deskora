import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/react';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createRoot } from 'react-dom/client';
import { readThemePreference, syncThemePreference } from '@/modules/shared/theme/theme-store';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';
const pageModules = import.meta.glob(['./modules/**/*.tsx', '!./modules/**/*.test.tsx']);
const legacyPages = import.meta.glob(['./Pages/**/*.tsx', '!./Pages/**/*.test.tsx']);

syncThemePreference(readThemePreference());

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => {
        if (name.startsWith('modules/')) {
            return resolvePageComponent(`./${name}.tsx`, pageModules);
        }

        return resolvePageComponent(`./Pages/${name}.tsx`, legacyPages);
    },
    setup({ el, App, props }) {
        const root = createRoot(el);

        root.render(<App {...props} />);
    },
    progress: {
        color: '#4B5563',
    },
});
