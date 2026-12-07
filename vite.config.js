import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig(({ command }) => ({
    // Alamat aset relatif saat build: aplikasi tetap jalan di subfolder
    // (misal http://localhost/admin-laptop di htdocs XAMPP).
    base: command === 'build' ? './' : undefined,
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/receipt.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    build: {
        // ApexCharts hanya dimuat di dashboard (dynamic import), ukurannya memang besar.
        chunkSizeWarningLimit: 700,
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
}));
