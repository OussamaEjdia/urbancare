import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/base.css',
                'resources/css/public.css',
                'resources/css/citizen.css',
                'resources/css/citizen-report-design.css',
                'resources/css/citizen-report-detail.css',
                'resources/css/notification-center.css',
                'resources/css/agent.css',
                'resources/css/admin.css',
                'resources/css/admin-dashboard.css',
                'resources/css/experience.css',
                'resources/css/field-atlas.css',
                'resources/css/maps.css',
                'resources/js/app.js',
                'resources/js/maps.js',
                'resources/js/charts.js',
            ],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
