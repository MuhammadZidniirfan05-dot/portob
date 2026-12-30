import './bootstrap';
import '@fontsource/instrument-serif/latin-400-italic.css';
import '../css/dewan-base.css';
import '../css/dewan-extra.css';
import '../css/navy-theme.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';

createInertiaApp({
    title: (title) => (title ? `${title} · Bambang Supradono` : 'Bambang Supradono'),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });
        return pages[`./Pages/${name}.vue`];
    },
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        app.directive('reveal', {
            mounted(element) {
                if (
                    !('IntersectionObserver' in window) ||
                    window.matchMedia('(prefers-reduced-motion: reduce)').matches
                ) {
                    return;
                }
                element.classList.add('reveal', 'reveal-hidden');
                element._observer = new IntersectionObserver(
                    ([entry]) => {
                        element.classList.toggle('reveal-hidden', !entry.isIntersecting);
                    },
                    {
                        threshold: 0.08,
                        rootMargin: '-32px 0px -32px 0px',
                    },
                );
                element._observer.observe(element);
            },
            unmounted(element) {
                element._observer?.disconnect();
            },
        });

        app.use(plugin).mount(el);
    },
});
