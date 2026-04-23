<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import DashboardStatsCard from "@/Components/Lab/DashboardStatsCard.vue";
import AppCard from "@/Components/Common/AppCard.vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_labs: 0,
            active_labs: 0,
            total_users: 0,
        }),
    },
});

const statCards = [
    {
        label: "Total Lab",
        value: props.stats?.total_labs ?? 0,
        icon: `<path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>`,
    },
    {
        label: "Lab Aktif",
        value: props.stats?.active_labs ?? 0,
        icon: `<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>`,
        trend: 5,
    },
    {
        label: "Total Pengguna",
        value: props.stats?.total_users ?? 0,
        icon: `<path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>`,
        trend: 12,
    },
];
</script>

<template>
    <AppLayout title="Dashboard Super Admin">
        <template #header>
            <h1 class="text-sm font-semibold text-gray-700">Dashboard</h1>
        </template>

        <div class="space-y-6">
            <!-- Page header -->
            <div class="flex items-start justify-between gap-4 flex-wrap">
                <div>
                    <h2 class="text-xl font-bold" style="color: #060606">
                        Selamat datang 👋
                    </h2>
                    <p class="text-sm text-gray-400 mt-0.5">
                        Berikut ringkasan sistem Lentera Lab Management.
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <Link
                        :href="route('super-admin.labs.index')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-sm font-semibold text-[#060606] transition-all hover:opacity-90"
                        style="background-color: #f5a91d"
                    >
                        <svg
                            class="w-4 h-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 4v16m8-8H4"
                            />
                        </svg>
                        Tambah Lab
                    </Link>
                </div>
            </div>

            <!-- Stats grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <DashboardStatsCard
                    v-for="card in statCards"
                    :key="card.label"
                    :label="card.label"
                    :value="card.value"
                    :icon="card.icon"
                    :trend="card.trend ?? null"
                />
            </div>

            <!-- Quick action cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <AppCard title="Manajemen Lab">
                    <template #action>
                        <Link
                            :href="route('super-admin.labs.index')"
                            class="text-xs font-medium transition hover:opacity-70"
                            style="color: #f5a91d"
                            >Lihat semua →</Link
                        >
                    </template>
                    <p class="text-sm text-gray-400 leading-relaxed">
                        Tambah, edit, dan atur status lab yang terdaftar di
                        sistem. Pantau aktivitas dan ketersediaan setiap
                        laboratorium.
                    </p>
                    <Link
                        :href="route('super-admin.labs.index')"
                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-[#060606] transition hover:opacity-90"
                        style="background-color: #f5a91d"
                    >
                        Kelola Lab
                    </Link>
                </AppCard>

                <AppCard title="Manajemen Pengguna">
                    <template #action>
                        <Link
                            :href="route('super-admin.users.index')"
                            class="text-xs font-medium transition hover:opacity-70"
                            style="color: #f5a91d"
                            >Lihat semua →</Link
                        >
                    </template>
                    <p class="text-sm text-gray-400 leading-relaxed">
                        Atur role, aktifkan atau nonaktifkan akun pengguna, dan
                        pantau seluruh pengguna yang terdaftar.
                    </p>
                    <Link
                        :href="route('super-admin.users.index')"
                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold border border-gray-200 text-gray-700 hover:border-[#F5A91D] hover:text-[#060606] transition"
                    >
                        Kelola Pengguna
                    </Link>
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>
