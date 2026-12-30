import {defineConfig} from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/editor.css',
                'resources/js/editor.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        forwardConsole: true,
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
