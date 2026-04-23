<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { router } from "@inertiajs/vue3";
import { onMounted, ref } from "vue";

const props = defineProps({
    order: Object,
    payment: Object,
    clientKey: String,
});

const snapReady = ref(false);

// Load script Midtrans Snap.js saat komponen mount
onMounted(() => {
    const script = document.createElement("script");
    // Gunakan URL sandbox untuk development, production untuk live
    script.src = props.clientKey.startsWith("SB-")
        ? "https://app.sandbox.midtrans.com/snap/snap.js"
        : "https://app.midtrans.com/snap/snap.js";
    script.setAttribute("data-client-key", props.clientKey);
    script.onload = () => (snapReady.value = true);
    document.head.appendChild(script);
});

function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}

function openSnap() {
    if (!snapReady.value) return;

    window.snap.pay(props.payment.snap_token, {
        onSuccess(result) {
            // Midtrans sudah proses — redirect ke detail order
            // Status order akan diupdate via webhook, bukan dari sini
            router.visit(route("orders.show", props.order.id));
        },
        onPending(result) {
            router.visit(route("orders.show", props.order.id));
        },
        onError(result) {
            router.visit(route("orders.show", props.order.id));
        },
        onClose() {
            // User tutup popup tanpa bayar — tidak perlu redirect
        },
    });
}
</script>

<template>
    <AppLayout title="Checkout">
        <div class="max-w-lg mx-auto py-12 px-4">
            <h1 class="text-xl font-semibold mb-6">Ringkasan Pembayaran</h1>

            <!-- Detail order -->
            <div class="border rounded-lg p-4 mb-6">
                <p class="text-sm text-gray-500 mb-3">
                    Order #{{ order.order_number }}
                </p>
                <div
                    v-for="item in order.items"
                    :key="item.id"
                    class="flex justify-between text-sm mb-2"
                >
                    <span>{{ item.service_name }} × {{ item.quantity }}</span>
                    <span>{{ formatPrice(item.subtotal) }}</span>
                </div>
                <div
                    class="border-t pt-3 mt-3 flex justify-between font-semibold"
                >
                    <span>Total Pembayaran</span>
                    <span>{{ formatPrice(order.total) }}</span>
                </div>
            </div>

            <p class="text-sm text-gray-500 mb-4">
                Klik tombol di bawah untuk membuka halaman pembayaran. Tersedia
                transfer bank, GoPay, QRIS, dan kartu kredit.
            </p>

            <AppButton
                variant="primary"
                class="w-full"
                :loading="!snapReady"
                @click="openSnap"
            >
                {{
                    snapReady ? "Bayar Sekarang" : "Memuat metode pembayaran..."
                }}
            </AppButton>

            <p class="text-xs text-center text-gray-400 mt-4">
                Pembayaran diproses secara aman oleh Midtrans
            </p>
        </div>
    </AppLayout>
</template>
