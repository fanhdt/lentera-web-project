<script setup>
import { ref } from "vue";
import { router, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";

const props = defineProps({ orders: Object, filters: Object });

const activeStatus = ref(props.filters?.status ?? "");

const STATUS_TABS = [
    { key: "", label: "Semua" },
    { key: "paid", label: "Dibayar" },
    { key: "checked_in", label: "Menunggu Sesi" },
    { key: "selecting", label: "Pilih Foto" },
    { key: "editing", label: "Sedang Diedit" },
    { key: "completed", label: "Selesai" },
];

const STATUS_CONFIG = {
    pending:    { label: "Pending",      color: "#6b7280", bg: "rgba(156,163,175,.12)" },
    paid:       { label: "Dibayar",      color: "#2563eb", bg: "rgba(59,130,246,.12)" },
    checked_in: { label: "Menunggu Sesi",color: "#92400e", bg: "rgba(245,169,29,.12)" },
    shooting:   { label: "Sesi Berlangsung", color: "#7c3aed", bg: "rgba(168,85,247,.12)" },
    uploading:  { label: "Upload Foto",  color: "#d97706", bg: "rgba(245,158,11,.12)" },
    selecting:  { label: "Pilih Foto",   color: "#059669", bg: "rgba(16,185,129,.12)" },
    editing:    { label: "Sedang Diedit",color: "#4338ca", bg: "rgba(99,102,241,.12)" },
    completed:  { label: "Selesai",      color: "#16a34a", bg: "rgba(34,197,94,.12)" },
    cancelled:  { label: "Dibatalkan",   color: "#dc2626", bg: "rgba(239,68,68,.12)" },
};
const getStatus = (k) => STATUS_CONFIG[k] ?? { label: k, color: "#6b7280", bg: "#f3f4f6" };

function filter(status) {
    activeStatus.value = status;
    router.get(route("user.jasa-orders.index"), { status }, { preserveState: true, replace: true });
}
</script>

<template>
    <AppLayout title="Jasa Foto Saya">
        <div class="space-y-5 pb-8">
            <!-- Header -->
            <div>
                <h1 class="text-lg font-bold" style="color:#060606">Jasa Foto Saya</h1>
                <p class="text-sm text-gray-400 mt-0.5">Pantau status sesi foto & unduh hasil editan</p>
            </div>

            <!-- Status Tabs -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="tab in STATUS_TABS"
                    :key="tab.key"
                    @click="filter(tab.key)"
                    class="px-3.5 py-1.5 text-xs font-medium rounded-xl border transition"
                    :class="activeStatus === tab.key
                        ? 'border-[#F5A91D] text-[#92400e]'
                        : 'border-gray-200 text-gray-500 hover:border-gray-300 bg-white'"
                    :style="activeStatus === tab.key ? 'background:rgba(245,169,29,.12)' : ''"
                >
                    {{ tab.label }}
                </button>
            </div>

            <!-- Empty -->
            <div v-if="!orders.data.length" class="bg-white rounded-2xl p-12 text-center border border-gray-100">
                <div class="w-14 h-14 rounded-2xl flex items-center justify-center mx-auto mb-3" style="background:rgba(245,169,29,.08)">
                    <svg class="w-7 h-7" style="color:#F5A91D;opacity:.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-400">Belum ada sesi foto</p>
            </div>

            <!-- Order Cards -->
            <div class="space-y-3">
                <Link
                    v-for="order in orders.data"
                    :key="order.id"
                    :href="route('user.jasa-orders.show', order.id)"
                    class="block bg-white rounded-2xl p-5 border border-gray-100 hover:border-amber-200 hover:shadow-sm transition"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <p class="font-mono text-xs font-semibold text-gray-500">{{ order.order_code }}</p>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :style="`background:${getStatus(order.status).bg};color:${getStatus(order.status).color}`"
                                >
                                    {{ getStatus(order.status).label }}
                                </span>
                            </div>
                            <p class="text-sm font-semibold" style="color:#060606">{{ order.lab.name }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <p class="text-xs text-gray-400">{{ order.created_at }}</p>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-4 text-xs text-gray-500">
                        <span>📸 {{ order.photo_count }} foto</span>
                        <span>✅ Dipilih: {{ order.selected_count }}/{{ order.select_limit }}</span>
                        <span v-if="order.files_delete_at" :class="order.is_files_expired ? 'text-red-500 font-medium' : 'text-amber-600'">
                            🗑 Hapus otomatis: {{ order.files_delete_at }}
                        </span>
                    </div>

                    <!-- Progress bar untuk selecting -->
                    <div v-if="order.status === 'selecting'" class="mt-3">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="text-gray-500">Progres seleksi</span>
                            <span class="font-semibold" style="color:#F5A91D">{{ order.selected_count }}/{{ order.select_limit }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-gray-100 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all"
                                style="background:#F5A91D"
                                :style="`width:${Math.min(order.selected_count / order.select_limit * 100, 100)}%`"
                            />
                        </div>
                    </div>
                </Link>
            </div>

            <AppPagination
                v-if="orders.total > orders.per_page"
                :links="orders.links"
                :meta="{ from: orders.from, to: orders.to, total: orders.total }"
            />
        </div>
    </AppLayout>
</template>