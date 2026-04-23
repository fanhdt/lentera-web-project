<script setup>
import AppLayout from "./AppLayout.vue";
import { usePage } from "@inertiajs/vue3";

const page = usePage();
// Asumsi lab_id ada di data user atau dikirim dari backend
const labId = page.props.auth.user.managed_lab_id;

const menus = [
    { label: "Lab Dashboard", route: "dashboard", icon: "M3 12l2-2..." },
    {
        label: "Bookings",
        route: "lab-admin.bookings.index",
        icon: "M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z",
        params: { lab: labId },
    },
    {
        label: "Services",
        route: "lab-admin.services.index",
        icon: "M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z",
        params: { lab: labId },
    },
];
</script>
<template>
    <AppLayout :navItems="menus">
        <template #header><slot name="header" /></template>
        <slot />
    </AppLayout>
</template>
