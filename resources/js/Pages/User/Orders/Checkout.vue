<script setup>
import { onMounted, ref } from "vue";
import { router, Link } from "@inertiajs/vue3"; // Pastikan Link diimport jika digunakan
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";

const props = defineProps({
    order: Object,
    payment: Object,
    clientKey: String,
    isLocal: Boolean, // <-- Daftarkan prop baru di sini
});

const snapReady = ref(false);
const simulationLoading = ref(false); // Ref untuk loading status simulasi

onMounted(() => {
    const clientKey = props.clientKey;

    // Jika di lokal dan clientKey kosong, kita skip inisialisasi Midtrans agar tidak error di console
    if (!clientKey && props.isLocal) {
        console.warn(
            "Client key tidak tersedia, menggunakan mode simulasi lokal.",
        );
        return;
    }

    if (!clientKey) {
        console.error("Client key tidak tersedia");
        return;
    }

    const script = document.createElement("script");
    const isProduction = clientKey.startsWith("SB-") ? false : true;
    script.src = isProduction
        ? "https://app.midtrans.com/snap/snap.js"
        : "https://app.sandbox.midtrans.com/snap/snap.js";
    script.setAttribute("data-client-key", clientKey);
    script.onload = () => {
        snapReady.value = true;
        if (window.snap && props.payment?.snap_token) {
            window.snap.pay(props.payment.snap_token, {
                onSuccess: (result) => {
                    router.visit(route("orders.show", props.order.id));
                },
                onPending: (result) => {
                    router.visit(route("orders.show", props.order.id));
                },
                onError: (result) => {
                    router.visit(route("orders.show", props.order.id));
                },
                onClose: () => {},
            });
        }
    };
    document.head.appendChild(script);
});

function openSnap() {
    if (!snapReady.value || !window.snap) return;
    window.snap.pay(props.payment.snap_token, {
        onSuccess: (result) => {
            router.visit(route("orders.show", props.order.id));
        },
        onPending: (result) => {
            router.visit(route("orders.show", props.order.id));
        },
        onError: (result) => {
            router.visit(route("orders.show", props.order.id));
        },
        onClose: () => {},
    });
}

// Fungsi baru untuk mengeksekusi simulasi pembayaran lokal
function handleSimulation() {
    router.post(
        route("orders.simulate-payment", props.order.id),
        {},
        {
            onBefore: () => {
                simulationLoading.value = true;
            },
            onFinish: () => {
                simulationLoading.value = false;
            },
        },
    );
}
</script>

<template>
    <AppLayout title="Pembayaran">
        <div class="max-w-lg mx-auto py-20 px-4 text-center space-y-6">
            <div
                class="w-20 h-20 bg-indigo-50 rounded-full flex items-center justify-center mx-auto mb-6"
            >
                <svg
                    class="w-10 h-10 text-indigo-500"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"
                    />
                </svg>
            </div>

            <h1 class="text-2xl font-bold text-gray-900">
                Menyelesaikan Pembayaran
            </h1>
            <p class="text-gray-500">
                Mohon selesaikan pembayaran pada popup Midtrans yang muncul di
                layar Anda.
            </p>

            <div
                class="pt-8 border-t border-gray-100 flex flex-col items-center gap-3"
            >
                <p class="text-sm text-gray-400 mb-2">
                    Popup tidak sengaja tertutup?
                </p>

                <AppButton
                    variant="primary"
                    :loading="!snapReady && !isLocal"
                    @click="openSnap"
                    class="w-full sm:w-auto px-8"
                >
                    Buka Ulang Pembayaran
                </AppButton>

                <AppButton
                    v-if="isLocal"
                    variant="secondary"
                    :loading="simulationLoading"
                    @click="handleSimulation"
                    class="w-full sm:w-auto px-8 bg-emerald-600 hover:bg-emerald-700 text-white border-none mt-2"
                >
                    ⚡ Simulasi Bayar Lunas (Lokal)
                </AppButton>

                <Link
                    :href="route('orders.show', order.id)"
                    class="text-sm text-indigo-600 font-medium hover:underline mt-4"
                >
                    Kembali ke Detail Pesanan
                </Link>
                <p>Status Lokal: {{ isLocal }}</p>
            </div>
        </div>
    </AppLayout>
</template>
