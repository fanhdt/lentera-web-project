<!-- resources/js/Pages/User/Orders/Show.vue -->

<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import { router } from "@inertiajs/vue3";
import { Link } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({
    order: Object,
});

const loadingPay = ref(false);
const loadingCancel = ref(false);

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

function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}

function pay() {
    loadingPay.value = true;
    router.post(
        route("orders.pay", props.order.id),
        {},
        { onFinish: () => (loadingPay.value = false) },
    );
}

function cancel() {
    if (!confirm("Batalkan order ini?")) return;
    loadingCancel.value = true;
    router.post(
        route("orders.cancel", props.order.id),
        {},
        { onFinish: () => (loadingCancel.value = false) },
    );
}
</script>

<template>
    <AppLayout title="Detail Order">
        <div class="max-w-2xl mx-auto py-8 px-4 space-y-6">
            <!-- Header -->
            <div class="flex items-start justify-between">
                <div>
                    <Link
                        :href="route('orders.my')"
                        class="text-sm text-gray-500 hover:text-gray-700"
                    >
                        ← Kembali ke Pesanan Saya
                    </Link>
                    <h1 class="text-xl font-semibold text-gray-800 mt-2">
                        Order #{{ order.order_number }}
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        {{ order.lab?.name }}
                    </p>
                </div>
                <AppBadge :variant="STATUS_VARIANT[order.status]">
                    {{ STATUS_LABEL[order.status] }}
                </AppBadge>
            </div>

            <!-- Item-item layanan -->
            <div class="bg-white border rounded-xl overflow-hidden">
                <div class="px-4 py-3 border-b bg-gray-50">
                    <p class="text-sm font-medium text-gray-700">
                        Layanan Dipesan
                    </p>
                </div>
                <div class="divide-y">
                    <div
                        v-for="item in order.items"
                        :key="item.id"
                        class="px-4 py-3 flex justify-between text-sm"
                    >
                        <div>
                            <p class="font-medium text-gray-800">
                                {{ item.service_name }}
                            </p>
                            <p class="text-gray-400 text-xs">
                                {{ formatPrice(item.price) }} ×
                                {{ item.quantity }} {{ item.unit }}
                            </p>
                        </div>
                        <p class="font-medium text-gray-700">
                            {{ formatPrice(item.subtotal) }}
                        </p>
                    </div>
                </div>
                <div
                    class="px-4 py-3 border-t bg-gray-50 flex justify-between font-semibold"
                >
                    <span>Total</span>
                    <span>{{ formatPrice(order.total) }}</span>
                </div>
            </div>

            <!-- Catatan user -->
            <div
                v-if="order.notes"
                class="bg-white border rounded-xl px-4 py-3"
            >
                <p class="text-xs text-gray-400 mb-1">Catatan kamu</p>
                <p class="text-sm text-gray-700">{{ order.notes }}</p>
            </div>

            <!-- Catatan lab -->
            <div
                v-if="order.lab_notes"
                class="bg-white border rounded-xl px-4 py-3"
            >
                <p class="text-xs text-gray-400 mb-1">Catatan dari lab</p>
                <p class="text-sm text-gray-700">{{ order.lab_notes }}</p>
            </div>

            <!-- Info pembayaran kalau sudah ada -->
            <div
                v-if="order.payment"
                class="bg-white border rounded-xl px-4 py-3 space-y-1"
            >
                <p class="text-xs text-gray-400">Informasi Pembayaran</p>
                <p class="text-sm text-gray-700">
                    Nomor:
                    <span class="font-mono">{{
                        order.payment.payment_number
                    }}</span>
                </p>
                <p class="text-sm text-gray-700">
                    Metode: {{ order.payment.payment_type ?? "—" }}
                </p>
                <p class="text-sm text-gray-700">
                    Status:
                    <span
                        :class="{
                            'text-green-600': order.payment.status === 'paid',
                            'text-yellow-600':
                                order.payment.status === 'pending',
                            'text-red-500': ['failed', 'expired'].includes(
                                order.payment.status,
                            ),
                        }"
                    >
                        {{ order.payment.status }}
                    </span>
                </p>
            </div>

            <!-- Tombol aksi -->
            <div class="flex gap-3">
                <!-- Tombol Bayar — muncul kalau status pending -->
                <AppButton
                    v-if="order.status === 'pending'"
                    variant="primary"
                    class="flex-1"
                    :loading="loadingPay"
                    @click="pay"
                >
                    Bayar Sekarang
                </AppButton>

                <!-- Tombol Batalkan — muncul kalau pending atau paid -->
                <AppButton
                    v-if="['pending', 'paid'].includes(order.status)"
                    variant="danger"
                    :loading="loadingCancel"
                    @click="cancel"
                >
                    Batalkan Order
                </AppButton>
            </div>
        </div>
    </AppLayout>
</template>
