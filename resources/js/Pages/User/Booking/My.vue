<script setup>
import { computed } from "vue";
import { router, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import AppButton from "@/Components/Common/AppButton.vue";

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps({
    bookings: {
        type: Object,
        default: () => ({ data: [], links: [], from: 0, to: 0, total: 0 }),
    },
    filters: { type: Object, default: () => ({}) },
});

// ─── Status config ────────────────────────────────────────────────────────────
const STATUS = {
    pending: {
        label: "Menunggu",
        bg: "rgba(245,169,29,0.12)",
        color: "#92400e",
    },
    approved: {
        label: "Disetujui",
        bg: "rgba(34,197,94,0.1)",
        color: "#15803d",
    },
    rejected: { label: "Ditolak", bg: "rgba(239,68,68,0.1)", color: "#dc2626" },
    cancelled: {
        label: "Dibatalkan",
        bg: "rgba(107,114,128,0.1)",
        color: "#6b7280",
    },
};

const FILTER_TABS = [
    { key: "", label: "Semua" },
    { key: "pending", label: "Menunggu" },
    { key: "approved", label: "Disetujui" },
    { key: "rejected", label: "Ditolak" },
    { key: "cancelled", label: "Dibatalkan" },
];

const activeFilter = computed(() => props.filters?.status ?? "");

function filterStatus(val) {
    router.get(
        route("bookings.my"),
        { status: val },
        { preserveState: true, replace: true },
    );
}

function cancel(booking) {
    if (!confirm("Batalkan booking ini?")) return;
    router.patch(
        route("bookings.cancel", { lab: booking.lab_id, booking: booking.id }),
        {},
        { preserveScroll: true },
    );
}

function fmtDate(ds) {
    return new Date(ds).toLocaleDateString("id-ID", {
        weekday: "short",
        day: "2-digit",
        month: "short",
        year: "numeric",
    });
}

function getStatus(key) {
    return STATUS[key] ?? STATUS.cancelled;
}
</script>

<template>
    <AppLayout title="Booking Saya">
        <div class="space-y-5">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="flex-1">
                    <h1 class="text-xl font-bold" style="color: #060606">
                        Booking Saya
                    </h1>
                    <p class="text-sm text-gray-400 mt-0.5">
                        Riwayat dan status booking kamu.
                    </p>
                </div>
                <AppButton :href="route('bookings.index')" size="md">
                    + Booking Baru
                </AppButton>
            </div>

            <!-- Filter tabs -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <button
                    v-for="tab in FILTER_TABS"
                    :key="tab.key"
                    class="px-3.5 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 border"
                    :class="
                        activeFilter === tab.key
                            ? 'text-[#060606] border-[#F5A91D]'
                            : 'border-gray-200 text-gray-500 hover:border-gray-300 bg-white'
                    "
                    :style="
                        activeFilter === tab.key
                            ? 'background-color: rgba(245,169,29,0.12);'
                            : ''
                    "
                    @click="filterStatus(tab.key)"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Table card -->
            <div
                class="bg-white rounded-2xl overflow-hidden"
                style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
            >
                <!-- Desktop table -->
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr style="border-bottom: 1px solid #f3f4f6">
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Kode
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Lab
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Tanggal
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Waktu
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Tipe
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Status
                                </th>
                                <th class="px-5 py-3.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-if="bookings.data.length === 0">
                                <td colspan="7" class="px-5 py-16 text-center">
                                    <div
                                        class="flex flex-col items-center gap-3"
                                    >
                                        <div
                                            class="w-12 h-12 rounded-2xl flex items-center justify-center"
                                            style="
                                                background-color: rgba(
                                                    245,
                                                    169,
                                                    29,
                                                    0.1
                                                );
                                            "
                                        >
                                            <svg
                                                class="w-6 h-6"
                                                style="color: #f5a91d"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                />
                                            </svg>
                                        </div>
                                        <p class="text-sm text-gray-400">
                                            Belum ada booking
                                        </p>
                                    </div>
                                </td>
                            </tr>

                            <tr
                                v-for="b in bookings.data"
                                :key="b.id"
                                class="hover:bg-gray-50/70 transition-colors"
                            >
                                <td
                                    class="px-5 py-4 font-mono text-xs text-gray-500 font-medium"
                                >
                                    {{ b.code }}
                                </td>
                                <td class="px-5 py-4 font-medium text-gray-700">
                                    {{ b.lab?.name ?? "—" }}
                                </td>
                                <td class="px-5 py-4 text-gray-500">
                                    {{ fmtDate(b.date) }}
                                </td>
                                <td
                                    class="px-5 py-4 text-gray-500 whitespace-nowrap"
                                >
                                    {{ b.start_time?.substring(0, 5) }} –
                                    {{ b.end_time?.substring(0, 5) }}
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        :style="
                                            b.type === 'free'
                                                ? 'background-color: rgba(245,169,29,0.12); color: #92400e;'
                                                : 'background-color: rgba(99,102,241,0.1); color: #4338ca;'
                                        "
                                    >
                                        {{
                                            b.type === "free"
                                                ? "Gratis"
                                                : "Berbayar"
                                        }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium"
                                        :style="`background-color: ${getStatus(b.status).bg}; color: ${getStatus(b.status).color};`"
                                    >
                                        {{ getStatus(b.status).label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <button
                                        v-if="b.status === 'pending'"
                                        class="text-xs font-medium px-3 py-1.5 rounded-lg transition"
                                        style="
                                            background-color: rgba(
                                                239,
                                                68,
                                                68,
                                                0.08
                                            );
                                            color: #dc2626;
                                        "
                                        @click="cancel(b)"
                                    >
                                        Batalkan
                                    </button>
                                    <span v-else class="text-gray-300 text-xs"
                                        >—</span
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile card list -->
                <div class="md:hidden divide-y divide-gray-50">
                    <div
                        v-if="bookings.data.length === 0"
                        class="py-16 text-center"
                    >
                        <p class="text-sm text-gray-400">Belum ada booking</p>
                    </div>

                    <div
                        v-for="b in bookings.data"
                        :key="b.id"
                        class="px-4 py-4 space-y-2.5"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p
                                    class="font-semibold text-sm"
                                    style="color: #060606"
                                >
                                    {{ b.lab?.name ?? "—" }}
                                </p>
                                <p
                                    class="text-xs text-gray-400 font-mono mt-0.5"
                                >
                                    {{ b.code }}
                                </p>
                            </div>
                            <span
                                class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium shrink-0"
                                :style="`background-color: ${getStatus(b.status).bg}; color: ${getStatus(b.status).color};`"
                            >
                                {{ getStatus(b.status).label }}
                            </span>
                        </div>

                        <div
                            class="flex items-center gap-3 text-xs text-gray-500 flex-wrap"
                        >
                            <span>📅 {{ fmtDate(b.date) }}</span>
                            <span
                                >🕐 {{ b.start_time?.substring(0, 5) }} –
                                {{ b.end_time?.substring(0, 5) }}</span
                            >
                            <span
                                class="inline-flex px-2 py-0.5 rounded-full font-medium"
                                :style="
                                    b.type === 'free'
                                        ? 'background-color: rgba(245,169,29,0.12); color: #92400e;'
                                        : 'background-color: rgba(99,102,241,0.1); color: #4338ca;'
                                "
                            >
                                {{ b.type === "free" ? "Gratis" : "Berbayar" }}
                            </span>
                        </div>

                        <button
                            v-if="b.status === 'pending'"
                            class="w-full py-2 rounded-xl text-xs font-medium transition"
                            style="
                                background-color: rgba(239, 68, 68, 0.08);
                                color: #dc2626;
                            "
                            @click="cancel(b)"
                        >
                            Batalkan Booking
                        </button>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <AppPagination
                :links="bookings.links"
                :meta="{
                    from: bookings.from,
                    to: bookings.to,
                    total: bookings.total,
                }"
            />
        </div>
    </AppLayout>
</template>
