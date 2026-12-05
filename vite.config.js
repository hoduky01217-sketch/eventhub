import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/scss/bootstrap-eventhub.scss',
                'resources/js/bootstrap-ui.js',
                'resources/js/checkin.js',
                'resources/js/admin-dashboard.js',
            ],
            refresh: true,
        }),
    ],
});
