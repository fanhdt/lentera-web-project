import "../css/app.css";
import "./bootstrap";
import VueApexCharts from "vue3-apexcharts";

import { createApp, h } from "vue";
import { createInertiaApp, Link, Head } from "@inertiajs/vue3";
import { resolvePageComponent } from "laravel-vite-plugin/inertia-helpers";
import { ZiggyVue } from "../../vendor/tightenco/ziggy";

createInertiaApp({
    title: (title) => `${title} Lentera`,

    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob("./Pages/**/*.vue"),
        ),

    setup({ el, App, props, plugin }) {
        // BUG FIX: app harus dibuat dulu, komponen didaftarkan SEBELUM .mount()
        // Sebelumnya: createApp(...).use(...).mount(el) lalu app.component() — app tidak accessible
        const app = createApp({ render: () => h(App, props) });

        app.use(plugin)
            .use(ZiggyVue)
            .use(VueApexCharts)           // daftarkan plugin ApexCharts via .use()
            .component("Link", Link)
            .component("Head", Head)
            .component("apexchart", VueApexCharts) // juga daftarkan sebagai komponen manual
            .mount(el);
    },

    progress: {
        color: "#6366f1",
    },
});