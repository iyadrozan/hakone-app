import '../css/app.css'

import { createInertiaApp } from '@inertiajs/vue3'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createApp, createSSRApp, h } from 'vue'

const appName = import.meta.env.VITE_APP_NAME || 'Hakone'

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const inertiaApp = (import.meta.env.SSR ? createSSRApp : createApp)({
            render: () => h(App, props),
        })

        inertiaApp.use(plugin)

        if (! import.meta.env.SSR) {
            inertiaApp.mount(el)
        }

        return inertiaApp
    },
    progress: {
        color: '#0ea5e9',
    },
})
