import '../css/app.css';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';

createInertiaApp({
    title: (titulo) => (titulo ? `${titulo} — Lemari Store` : 'Lemari Store'),
    resolve: (nome) =>
        resolvePageComponent(
            `./Pages/${nome}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#b08d57',
        showSpinner: false,
    },
});
