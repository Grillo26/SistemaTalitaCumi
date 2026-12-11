import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'

const vitePort = Number(process.env.VITE_PORT ?? 5175)
const appPort = Number(process.env.APP_PORT ?? 8091)

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
        },
        dedupe: ['preact', '@fullcalendar/core', '@full-ui/headless-calendar'],
    },
    optimizeDeps: {
        exclude: [
            '@fullcalendar/vue3',
            'fullcalendar',
            '@full-ui/headless-calendar',
            'preact',
            'preact/compat',
            'preact/hooks',
            'preact/jsx-runtime',
        ],
    },
    build: {
        target: 'esnext',
    },
    server: {
        host: '0.0.0.0',
        port: vitePort,
        strictPort: true,
        origin: `http://localhost:${vitePort}`,
        cors: {
            origin: [`http://localhost:${appPort}`, `http://127.0.0.1:${appPort}`],
        },
        hmr: {
            host: 'localhost',
            port: vitePort,
        },
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
})
