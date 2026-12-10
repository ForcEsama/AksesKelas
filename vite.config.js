import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/student-dashboard.js', 'resources/js/student-material-detail.js', 'resources/js/student-recommendations.js', 'resources/js/student-accessibility-settings.js', 'resources/js/student-evaluations.js', 'resources/js/teacher-evaluation-grading.js', 'resources/js/admin.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
