<script setup>
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import DashboardStatsCard from "@/Components/Lab/DashboardStatsCard.vue";
import AppCard from "@/Components/Common/AppCard.vue";

const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            total_labs: 0,
            total_bookings: 0,
            total_orders: 0,
            total_users: 0,
            pending_bookings: 0,
            revenue_month: 0,
        }),
    },
    recentBookings: { type: Array, default: () => [] },
    recentOrders: { type: Array, default: () => [] },
});

const statCards = computed(() => [
    {
        label: "Total Lab",
        value: props.stats.total_labs,
        color: "indigo",
        icon: "M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z",
    },
    {
        label: "Total Booking",
        value: props.stats.total_bookings,
        color: "sky",
        icon: "M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z",
        trend: 12,
    },
    {
        label: "Total Order",
        value: props.stats.total_orders,
        color: "green",
        icon: "M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2",
        trend: 8,
    },
    {
        label: "Booking Pending",
        value: props.stats.pending_bookings,
        color: "amber",
        icon: "M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z",
    },
    {
        label: "Total Pengguna",
        value: props.stats.total_users,
        color: "indigo",
        icon: "M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z",
        trend: 5,
    },
    {
        label: "Pendapatan Bulan Ini",
        value: `Rp ${Number(props.stats.revenue_month).toLocaleString("id-ID")}`,
        color: "green",
        icon: "M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z",
        trend: 20,
    },
]);

function bookingStatusClass(status) {
    const map = {
        pending: "bg-amber-50 text-amber-700",
        confirmed: "bg-green-50 text-green-700",
        completed: "bg-blue-50 text-blue-700",
        cancelled: "bg-red-50 text-red-600",
    };
    return map[status] ?? "bg-gray-100 text-gray-600";
}
</script>

<template>
    <div class="space-y-6">
        <!-- Page header -->
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-semibold text-gray-800">Dashboard</h2>
                <p class="text-sm text-gray-500 mt-0.5">
                    Selamat datang kembali. Berikut ringkasan sistem.
                </p>
            </div>
            <Link
                :href="route('labs.index')"
                class="hidden sm:inline-flex items-center gap-1.5 text-sm text-indigo-600 hover:text-indigo-700 font-medium"
            >
                Kelola Lab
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
                        d="M9 5l7 7-7 7"
                    />
                </svg>
            </Link>
        </div>

        <!-- Stats grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <DashboardStatsCard
                v-for="card in statCards"
                :key="card.label"
                :label="card.label"
                :value="card.value"
                :icon="card.icon"
                :color="card.color"
                :trend="card.trend ?? null"
            />
        </div>

        <!-- Recent activity row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Recent Bookings -->
            <AppCard title="Booking Terbaru">
                <template #action>
                    <Link
                        :href="route('bookings.index')"
                        class="text-xs text-indigo-500 hover:text-indigo-700"
                        >Lihat semua</Link
                    >
                </template>

                <div
                    v-if="recentBookings.length === 0"
                    class="py-8 text-center text-sm text-gray-400"
                >
                    Belum ada booking
                </div>
                <ul v-else class="divide-y divide-gray-50">
                    <li
                        v-for="b in recentBookings"
                        :key="b.id"
                        class="flex items-center justify-between py-3 gap-3"
                    >
                        <div class="min-w-0">
                            <p
                                class="text-sm font-medium text-gray-700 truncate"
                            >
                                {{ b.user?.name ?? "—" }}
                            </p>
                            <p class="text-xs text-gray-400 truncate">
                                {{ b.lab?.name ?? "—" }}
                            </p>
                        </div>
                        <span
                            :class="[
                                'flex-shrink-0 inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                                bookingStatusClass(b.status),
                            ]"
                        >
                            {{ b.status }}
                        </span>
                    </li>
                </ul>
            </AppCard>

            <!-- Recent Orders -->
            <AppCard title="Order Terbaru">
                <template #action>
                    <Link
                        :href="route('orders.index')"
                        class="text-xs text-indigo-500 hover:text-indigo-700"
                        >Lihat semua</Link
                    >
                </template>

                <div
                    v-if="recentOrders.length === 0"
                    class="py-8 text-center text-sm text-gray-400"
                >
                    Belum ada order
                </div>
                <ul v-else class="divide-y divide-gray-50">
                    <li
                        v-for="o in recentOrders"
                        :key="o.id"
                        class="flex items-center justify-between py-3 gap-3"
                    >
                        <div class="min-w-0">
                            <p
                                class="text-sm font-medium text-gray-700 truncate"
                            >
                                {{ o.invoice_number ?? "#" + o.id }}
                            </p>
                            <p class="text-xs text-gray-400 truncate">
                                {{ o.user?.name ?? "—" }}
                            </p>
                        </div>
                        <span
                            class="flex-shrink-0 text-sm font-semibold text-gray-700 tabular-nums"
                        >
                            {{
                                o.total != null
                                    ? `Rp ${Number(o.total).toLocaleString("id-ID")}`
                                    : "—"
                            }}
                        </span>
                    </li>
                </ul>
            </AppCard>
        </div>
    </div>
</template>
