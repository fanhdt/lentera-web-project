<script setup>
import { ref, computed } from "vue";
import { router, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";

const props = defineProps({
    lab: Object,
    orders: Object,
    filters: Object,
    statusOptions: Array,
});

const search = ref(props.filters?.search ?? "");
const activeStatus = ref(props.filters?.status ?? "");

let searchTimer = null;
function onSearch(val) {
    search.value = val;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilter(), 400);
}

function applyFilter(extra = {}) {
    router.get(
        route("lab-admin.jasa-orders.index", props.lab.id),
        { status: activeStatus.value, search: search.value, ...extra },
        { preserveState: true, replace: true },
    );
}

const STATUS_CONFIG = {
    pending: {
        label: "Pending",
        bg: "rgba(156,163,175,.12)",
        color: "#6b7280",
    },
    paid: { label: "Dibayar", bg: "rgba(59,130,246,.12)", color: "#2563eb" },
    checked_in: {
        label: "Check-in",
        bg: "rgba(245,169,29,.12)",
        color: "#92400e",
    },
    shooting: {
        label: "Sesi Foto",
        bg: "rgba(168,85,247,.12)",
        color: "#7c3aed",
    },
    uploading: {
        label: "Upload",
        bg: "rgba(245,158,11,.12)",
        color: "#d97706",
    },
    selecting: {
        label: "Pilih Foto",
        bg: "rgba(16,185,129,.12)",
        color: "#059669",
    },
    editing: { label: "Editing", bg: "rgba(99,102,241,.12)", color: "#4338ca" },
    completed: {
        label: "Selesai",
        bg: "rgba(34,197,94,.12)",
        color: "#16a34a",
    },
    cancelled: {
        label: "Dibatalkan",
        bg: "rgba(239,68,68,.12)",
        color: "#dc2626",
    },
};

function getStatus(key) {
    return (
        STATUS_CONFIG[key] ?? { label: key, bg: "#f3f4f6", color: "#6b7280" }
    );
}

const qrInput = ref("");
const qrError = ref("");
const qrLoading = ref(false);

function submitQr() {
    if (!qrInput.value.trim()) return;
    qrLoading.value = true;
    qrError.value = "";
    router.post(
        route("lab-admin.jasa-orders.check-in", props.lab.id),
        { qr_token: qrInput.value.trim() },
        {
            onSuccess: () => {
                qrInput.value = "";
            },
            onError: (e) => {
                qrError.value = e.qr_token ?? "QR tidak valid.";
            },
            onFinish: () => {
                qrLoading.value = false;
            },
        },
    );
}
</script>

<template>
    <AppLayout :title="`Jasa Foto — ${lab.name}`">
        <div class="space-y-5 pb-8">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="flex-1">
                    <h1 class="text-lg font-bold" style="color: #060606">
                        Manajemen Jasa Foto
                    </h1>
                    <p class="text-sm text-gray-400 mt-0.5">{{ lab.name }}</p>
                </div>
            </div>

            <!-- QR Check-in Card -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100">
                <p
                    class="text-xs font-semibold text-gray-400 uppercase tracking-wide mb-3"
                >
                    Scan QR / Input Token Check-in
                </p>
                <div class="flex gap-2">
                    <input
                        v-model="qrInput"
                        type="text"
                        placeholder="Scan atau ketik QR token..."
                        class="flex-1 px-3 py-2.5 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-[#F5A91D] transition"
                        @keydown.enter="submitQr"
                    />
                    <button
                        :disabled="qrLoading || !qrInput.trim()"
                        class="px-5 py-2.5 text-sm font-bold rounded-xl transition disabled:opacity-50"
                        style="background: #f5a91d; color: #060606"
                        @click="submitQr"
                    >
                        {{ qrLoading ? "..." : "Check-in" }}
                    </button>
                </div>
                <p v-if="qrError" class="text-xs text-red-500 mt-2">
                    {{ qrError }}
                </p>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-2 items-center">
                <input
                    :value="search"
                    type="text"
                    placeholder="Cari kode / nama..."
                    class="px-3 py-2 text-sm border border-gray-200 rounded-xl focus:outline-none focus:border-[#F5A91D] transition w-52"
                    @input="onSearch($event.target.value)"
                />
                <button
                    v-for="s in ['', ...statusOptions]"
                    :key="s"
                    class="px-3 py-1.5 text-xs font-medium rounded-xl border transition"
                    :class="
                        activeStatus === s
                            ? 'border-[#F5A91D] text-[#92400e]'
                            : 'border-gray-200 text-gray-500 hover:border-gray-300 bg-white'
                    "
                    :style="
                        activeStatus === s
                            ? 'background:rgba(245,169,29,.12)'
                            : ''
                    "
                    @click="
                        activeStatus = s;
                        applyFilter();
                    "
                >
                    {{ s === "" ? "Semua" : getStatus(s).label }}
                </button>
            </div>

            <!-- Table -->
            <div
                class="bg-white rounded-2xl border border-gray-100 overflow-hidden"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr style="border-bottom: 1px solid #f3f4f6">
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Kode Order
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    User
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Status
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Foto
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Seleksi
                                </th>
                                <th
                                    class="text-left px-5 py-3.5 text-xs font-semibold text-gray-400 uppercase tracking-wide"
                                >
                                    Tanggal
                                </th>
                                <th class="px-5 py-3.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            <tr v-if="!orders.data.length">
                                <td
                                    colspan="7"
                                    class="px-5 py-16 text-center text-sm text-gray-400"
                                >
                                    Tidak ada order ditemukan.
                                </td>
                            </tr>
                            <tr
                                v-for="order in orders.data"
                                :key="order.id"
                                class="hover:bg-gray-50/60 transition-colors"
                            >
                                <td class="px-5 py-4">
                                    <span
                                        class="font-mono text-xs font-semibold text-gray-700"
                                        >{{ order.order_code }}</span
                                    >
                                </td>
                                <td class="px-5 py-4">
                                    <p
                                        class="font-medium text-gray-800 text-xs"
                                    >
                                        {{ order.user.name }}
                                    </p>
                                    <p class="text-xs text-gray-400">
                                        {{ order.user.email }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                        :style="`background:${getStatus(order.status).bg};color:${getStatus(order.status).color}`"
                                    >
                                        {{ getStatus(order.status).label }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-600">
                                    {{ order.photo_count }} foto
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-600">
                                    <span
                                        >{{ order.selected_count }}/{{
                                            order.select_limit
                                        }}</span
                                    >
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-400">
                                    {{ order.created_at }}
                                </td>
                                <td class="px-5 py-4">
                                    <Link
                                        :href="
                                            route(
                                                'lab-admin.jasa-orders.show',
                                                {
                                                    lab: lab.id,
                                                    jasaOrder: order.id,
                                                },
                                            )
                                        "
                                        class="text-xs font-semibold px-3 py-1.5 rounded-lg transition hover:opacity-80"
                                        style="
                                            background: rgba(
                                                245,
                                                169,
                                                29,
                                                0.12
                                            );
                                            color: #92400e;
                                        "
                                    >
                                        Detail →
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <AppPagination
                v-if="orders.total > orders.per_page"
                :links="orders.links"
                :meta="{
                    from: orders.from,
                    to: orders.to,
                    total: orders.total,
                }"
            />
        </div>
    </AppLayout>
</template>
