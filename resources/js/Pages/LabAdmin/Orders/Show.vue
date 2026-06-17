<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useForm } from "@inertiajs/vue3";

// 1. Tambahkan 'lab' ke dalam defineProps agar Vue bisa membacanya
const props = defineProps({
    lab: Object, // <-- Tambahan baru
    order: Object,
});

const STATUS_LABELS = {
    pending: "Menunggu Pembayaran",
    paid: "Sudah Dibayar",
    processing: "Sedang Diproses",
    completed: "Selesai",
    cancelled: "Dibatalkan",
};

const STATUS_COLORS = {
    pending: "bg-yellow-100 text-yellow-800",
    paid: "bg-blue-100 text-blue-800",
    processing: "bg-purple-100 text-purple-800",
    completed: "bg-green-100 text-green-800",
    cancelled: "bg-red-100 text-red-800",
};

const form = useForm({
    status: "",
    lab_notes: props.order.lab_notes ?? "",
});

// 2. Perbaiki fungsi updateStatus dengan dua parameter
function updateStatus(newStatus) {
    form.status = newStatus;

    // Gunakan format object { lab: ..., order: ... } agar posisinya akurat
    form.patch(
        route("lab-admin.orders.update-status", {
            lab: props.lab.id,
            order: props.order.id,
        }),
        {
            preserveScroll: true, // Supaya layar tidak loncat ke atas saat loading selesai
        },
    );
}

function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}
</script>

<template>
    <AppLayout :title="`Order #${order.order_number}`">
        <div class="max-w-3xl mx-auto py-8 px-4 space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold">
                        Order #{{ order.order_number }}
                    </h1>
                    <p class="text-sm text-gray-500">
                        {{ order.user.name }} · {{ order.user.email }}
                    </p>
                </div>
                <span
                    :class="STATUS_COLORS[order.status]"
                    class="px-3 py-1 rounded-full text-sm font-medium"
                >
                    {{ STATUS_LABELS[order.status] }}
                </span>
            </div>

            <!-- Item-item -->
            <div class="border rounded-lg overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="text-left px-4 py-3">Layanan</th>
                            <th class="text-right px-4 py-3">Qty</th>
                            <th class="text-right px-4 py-3">Harga</th>
                            <th class="text-right px-4 py-3">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in order.items"
                            :key="item.id"
                            class="border-t"
                        >
                            <td class="px-4 py-3">
                                {{ item.lab_service?.name || "Layanan/Barang" }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ item.quantity }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                {{ formatPrice(item.price) }}
                            </td>
                            <td class="px-4 py-3 text-right font-medium">
                                {{ formatPrice(item.subtotal) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot class="border-t bg-gray-50">
                        <tr>
                            <td
                                colspan="3"
                                class="px-4 py-3 font-semibold text-right"
                            >
                                Total
                            </td>
                            <td class="px-4 py-3 font-bold text-right">
                                {{ formatPrice(order.total) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Catatan user -->
            <div v-if="order.notes" class="border rounded-lg p-4">
                <p class="text-sm font-medium mb-1">Catatan dari pasien</p>
                <p class="text-sm text-gray-600">{{ order.notes }}</p>
            </div>

            <!-- Update status — hanya kalau bukan cancelled/completed -->
            <div
                v-if="!['cancelled', 'completed'].includes(order.status)"
                class="border rounded-lg p-4 space-y-3"
            >
                <p class="font-medium">Update Status Order</p>

                <textarea
                    v-model="form.lab_notes"
                    placeholder="Catatan untuk user (opsional)"
                    rows="3"
                    class="w-full border rounded p-2 text-sm resize-none"
                />

                <div class="flex gap-2 flex-wrap">
                    <AppButton
                        v-if="order.status === 'paid'"
                        variant="primary"
                        :loading="form.processing"
                        @click="updateStatus('processing')"
                    >
                        Mulai Proses
                    </AppButton>
                    <AppButton
                        v-if="order.status === 'processing'"
                        variant="primary"
                        :loading="form.processing"
                        @click="updateStatus('completed')"
                    >
                        Tandai Selesai
                    </AppButton>
                    <AppButton
                        variant="danger"
                        :loading="form.processing"
                        @click="updateStatus('cancelled')"
                    >
                        Batalkan Order
                    </AppButton>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
