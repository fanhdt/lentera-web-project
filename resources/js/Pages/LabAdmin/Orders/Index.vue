<script setup>
import { router } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    lab: Object,
    orders: Object,
    filters: Object,
});

const columns = [
    { key: "order_number", label: "No. Order" },
    { key: "user", label: "Mahasiswa" },
    { key: "total", label: "Total Pembayaran" },
    { key: "status", label: "Status" },
    { key: "created_at", label: "Tanggal" },
    { key: "action", label: "Aksi" },
];

const STATUS_VARIANT = {
    pending: "warning",
    paid: "info",
    processing: "primary",
    completed: "success",
    cancelled: "danger",
};

const STATUS_LABEL = {
    pending: "Menunggu",
    paid: "Dibayar",
    processing: "Proses",
    completed: "Selesai",
    cancelled: "Batal",
};

function applyFilter(status) {
    router.get(
        route("lab-admin.orders.index", props.lab.id),
        { status: status },
        { preserveState: true, replace: true },
    );
}

function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}
</script>

<template>
    <AppLayout :title="`Daftar Pesanan — ${lab.name}`">
        <div class="space-y-6">
            <div
                class="flex flex-col md:flex-row md:items-center justify-between gap-4"
            >
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Manajemen Pesanan
                    </h1>
                    <p class="text-sm text-gray-500">
                        Mengelola semua layanan dan jasa di
                        <span class="font-semibold">{{ lab.name }}</span>
                    </p>
                </div>

                <div
                    class="flex items-center gap-2 overflow-x-auto pb-2 md:pb-0"
                >
                    <button
                        @click="applyFilter('')"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg transition"
                        :class="
                            !filters.status
                                ? 'bg-gray-800 text-white'
                                : 'bg-white text-gray-600 border hover:bg-gray-50'
                        "
                    >
                        Semua
                    </button>
                    <button
                        v-for="(label, key) in STATUS_LABEL"
                        :key="key"
                        @click="applyFilter(key)"
                        class="px-3 py-1.5 text-xs font-medium rounded-lg border transition"
                        :class="
                            filters.status === key
                                ? 'bg-gray-800 text-white'
                                : 'bg-white text-gray-600 hover:bg-gray-50'
                        "
                    >
                        {{ label }}
                    </button>
                </div>
            </div>

            <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
                <AppTable
                    :columns="columns"
                    :rows="orders.data"
                    empty-message="Tidak ada pesanan ditemukan."
                >
                    <tr
                        v-for="order in orders.data"
                        :key="order.id"
                        class="hover:bg-gray-50 transition border-b last:border-0"
                    >
                        <td
                            class="px-4 py-4 font-mono text-sm font-semibold text-blue-600"
                        >
                            #{{ order.order_number }}
                        </td>
                        <td class="px-4 py-4">
                            <div class="text-sm font-medium text-gray-900">
                                {{ order.user.name }}
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ order.user.email }}
                            </div>
                        </td>
                        <td
                            class="px-4 py-4 text-sm font-semibold text-gray-800"
                        >
                            {{ formatPrice(order.total) }}
                        </td>
                        <td class="px-4 py-4">
                            <AppBadge :variant="STATUS_VARIANT[order.status]">
                                {{ STATUS_LABEL[order.status] }}
                            </AppBadge>
                        </td>
                        <td class="px-4 py-4 text-sm text-gray-600">
                            {{
                                new Date(order.created_at).toLocaleDateString(
                                    "id-ID",
                                )
                            }}
                        </td>
                        <td class="px-4 py-4">
                            <Link
                                :href="
                                    route('lab-admin.orders.show', {
                                        lab: lab.id,
                                        order: order.id,
                                    })
                                "
                                class="inline-flex items-center text-sm font-medium text-indigo-600 hover:text-indigo-900"
                            >
                                Detail &rarr;
                            </Link>
                        </td>
                    </tr>
                </AppTable>
            </div>

            <AppPagination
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
