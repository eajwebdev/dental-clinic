import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

// Pages are entries so each one always has a manifest key, which app.blade.php needs to preload it.
const pages = readdirSync('resources/js/Pages', { recursive: true })
    .filter((file) => file.endsWith('.tsx'))
    .map((file) => `resources/js/Pages/${file.replaceAll('\\', '/')}`);

export default defineConfig({
    plugins: [laravel({ input: ['resources/js/app.tsx', ...pages], refresh: true }), react(), tailwindcss()],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
            'ziggy-js': fileURLToPath(new URL('./vendor/tightenco/ziggy', import.meta.url)),
        },
    },
});
