<script setup>
import AppLayout from "./AppLayout.vue";

// Super Admin bersifat global, sehingga tidak membutuhkan labId spesifik.
// Route yang dipanggil juga mengarah ke area super-admin.

const menus = [
    {
        label: "Dashboard",
        route: "dashboard",
        // Icon Home / Dashboard
        icon: "M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6",
    },
    {
        label: "Kelola Lab",
        route: "super-admin.labs.index",
        // Icon Gedung / Office Building (Representasi Lab)
        icon: "M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4",
    },
    {
        label: "Pengguna & Admin",
        route: "super-admin.users.index", // Sesuaikan jika nama route-mu berbeda
        // Icon Users
        icon: "M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z",
    },
    {
        label: "Semua Booking",
        route: "super-admin.bookings.index", // Opsional, untuk memantau seluruh transaksi
        // Icon Clipboard / Dokumen
        icon: "M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01",
    },
];
</script>

<template>
    <AppLayout :navItems="menus">
        <template #header><slot name="header" /></template>
        <slot />
    </AppLayout>
</template>
