import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [bunny('Fira Sans', { weights: [400, 500, 600, 700] })],
        }),
        tailwindcss(),
        vue(),
    ],
    resolve: { alias: { '@': new URL('./resources/js', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1').replace(/%20/g, ' ') } },
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
