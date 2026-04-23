<script setup>
import { Link } from "@inertiajs/vue3";

// Tambahkan navItems ke dalam props!
const props = defineProps({
    collapsed: { type: Boolean, default: false },
    mobileOpen: { type: Boolean, default: false },
    navItems: { type: Array, required: true }, // <-- Ini baru
});

const emit = defineEmits(["update:collapsed", "update:mobileOpen"]);

function isActive(routeName) {
    const matchRoute = routeName.replace(".index", ".*");
    return route().current(matchRoute);
}

function closeMobile() {
    emit("update:mobileOpen", false);
}
</script>

<template>
    <nav class="flex-1 overflow-y-auto py-4 space-y-0.5 px-2">
        <Link
            v-for="item in navItems"
            :key="item.route"
            :href="route(item.route)"
        >
        </Link>
    </nav>
</template>
