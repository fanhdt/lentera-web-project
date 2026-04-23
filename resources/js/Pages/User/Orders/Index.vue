<!-- resources/js/Pages/User/Orders/Index.vue -->

<script setup>
import { ref } from "vue";
import { router, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";

const props = defineProps({
    orders: Object, // paginated
    filters: Object,
});

// ─── Filter status ────────────────────────────────────────────────────────────
const filterStatus = ref(props.filters?.status ?? "");

const STATUS_OPTIONS = [
    { value: "", label: "Semua" },
    { value: "pending", label: "Menunggu" },
    { value: "paid", label: "Dibayar" },
    { value: "processing", label: "Diproses" },
    { value: "completed", label: "Selesai" },
    { value: "cancelled", label: "Dibatalkan" },
];

const STATUS_LABEL = {
    pending: "Menunggu Pembayaran",
    paid: "Sudah Dibayar",
    processing: "Sedang Diproses",
    completed: "Selesai",
    cancelled: "Dibatalkan",
};

const STATUS_VARIANT = {
    pending: "warning",
    paid: "info",
    processing: "default",
    completed: "success",
    cancelled: "danger",
};

function applyFilter() {
    router.get(
        route("orders.my"),
        { status: filterStatus.value || undefined },
        { preserveState: true, replace: true },
    );
}

// ─── Helpers ─────────────────────────────────────────────────────────────────
function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}

function formatDate(date) {
    return new Date(date).toLocaleDateString("id-ID", {
        day: "numeric",
        month: "long",
        year: "numeric",
    });
}
</script>

<template>
    <AppLayout title="Pesanan Saya">
        <div class="max-w-3xl mx-auto py-8 px-4 space-y-6">
            <!-- ── Header ─────────────────────────────────────────────────── -->
            <div>
                <h1 class="text-xl font-semibold text-gray-800">
                    Pesanan Saya
                </h1>
                <p class="text-sm text-gray-500 mt-0.5">
                    Riwayat semua order layanan lab kamu
                </p>
            </div>

            <!-- ── Filter status ──────────────────────────────────────────── -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="opt in STATUS_OPTIONS"
                    :key="opt.value"
                    class="px-3 py-1.5 text-xs font-medium rounded-full border transition"
                    :class="
                        filterStatus === opt.value
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'bg-white text-gray-600 border-gray-200 hover:border-indigo-300 hover:text-indigo-600'
                    "
                    @click="
                        filterStatus = opt.value;
                        applyFilter();
                    "
                >
                    {{ opt.label }}
                </button>
            </div>

            <!-- ── List order ─────────────────────────────────────────────── -->
            <div class="space-y-3">
                <Link
                    v-for="order in orders.data"
                    :key="order.id"
                    :href="route('orders.show', order.id)"
                    class="block bg-white border border-gray-100 rounded-xl px-4 py-4 hover:shadow-sm hover:border-indigo-100 transition"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p
                                class="text-sm font-semibold text-gray-800 truncate"
                            >
                                {{ order.lab?.name ?? "—" }}
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5 font-mono">
                                #{{ order.order_number }}
                            </p>
                        </div>
                        <AppBadge
                            :variant="STATUS_VARIANT[order.status]"
                            class="shrink-0"
                        >
                            {{ STATUS_LABEL[order.status] }}
                        </AppBadge>
                    </div>

                    <!-- Item preview -->
                    <div class="mt-3 space-y-0.5">
                        <p
                            v-for="item in order.items.slice(0, 2)"
                            :key="item.id"
                            class="text-xs text-gray-500 truncate"
                        >
                            · {{ item.service_name }}
                            <span class="text-gray-400"
                                >× {{ item.quantity }} {{ item.unit }}</span
                            >
                        </p>
                        <p
                            v-if="order.items.length > 2"
                            class="text-xs text-gray-400"
                        >
                            +{{ order.items.length - 2 }} layanan lainnya
                        </p>
                    </div>

                    <!-- Footer -->
                    <div class="mt-3 flex items-center justify-between">
                        <p class="text-xs text-gray-400">
                            {{ formatDate(order.created_at) }}
                        </p>
                        <p class="text-sm font-bold text-gray-800">
                            {{ formatPrice(order.total) }}
                        </p>
                    </div>
                </Link>

                <!-- Empty state -->
                <div
                    v-if="orders.data.length === 0"
                    class="text-center py-16 text-gray-400"
                >
                    <svg
                        class="w-10 h-10 mx-auto mb-3 text-gray-200"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                        />
                    </svg>
                    <p class="font-medium">Belum ada pesanan</p>
                    <p class="text-sm mt-1">
                        Pesanan yang kamu buat akan muncul di sini
                    </p>
                </div>
            </div>

            <!-- ── Pagination ─────────────────────────────────────────────── -->
            <AppPagination :links="orders.links" :meta="orders.meta" />
        </div>
    </AppLayout>
</template>
