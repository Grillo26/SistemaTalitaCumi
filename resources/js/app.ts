import '../css/app.css'

import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'

import AppLayout from '@/layout/shell/app-layout/AppLayout.vue'
import { initTheme } from '@/core/composables/useTheme'
import { initDirection } from '@/core/composables/useDirection'

initTheme()
initDirection()

const appName = import.meta.env.VITE_APP_NAME || 'Sistema Talita Cumi'

const adminPrefixes = [
    'dashboard/',
    'calendar/',
    'profile/',
    'forms/',
    'tables/',
    'ui-elements/',
    'charts/',
    'components-showcase/',
    'faqs/',
    'pricing-tables/',
    'file-manager/',
    'task/',
    'blank/',
    'ecommerce/',
    'modulos/',
]

createInertiaApp({
    title: (title) => (title ? `${title} | ${appName}` : appName),
    resolve: async (name) => {
        const page = (await resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob('./pages/**/*.vue'),
        )) as { default: { layout?: unknown } }

        if (adminPrefixes.some((prefix) => name.startsWith(prefix))) {
            page.default.layout = page.default.layout ?? AppLayout
        }

        return page as never
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
    progress: {
        color: '#465fff',
    },
})
