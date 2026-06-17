<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { router, Link } from "@inertiajs/vue3";
import { ref, computed, onMounted, onUnmounted } from "vue";

const props = defineProps({
    order: Object,
});

const isPending = computed(() => props.order.status === "pending");

// ── Inisialisasi Hari ──────────────────────────────────────────────────────
const daysInput = ref({});

onMounted(() => {
    props.order.items.forEach((item) => {
        const type = item.type || item.lab_service?.type;
        if (type === "sewa") {
            daysInput.value[item.id] = item.days ?? 1;
        }
    });

    // Mulai countdown jika pending dan ada deadline
    if (isPending.value && props.order.pickup_deadline) {
        startCountdown();
    }
});

// ── Countdown Tenggat Pengambilan ──────────────────────────────────────────
const timeLeft = ref(null);
const isExpired = ref(false);
let countdownInterval = null;

function startCountdown() {
    tick();
    countdownInterval = setInterval(tick, 1000);
}

function tick() {
    const deadline = new Date(props.order.pickup_deadline);
    const diff = deadline - Date.now();

    if (diff <= 0) {
        isExpired.value = true;
        timeLeft.value = "00:00:00";
        clearInterval(countdownInterval);
        return;
    }

    const h = Math.floor(diff / 3_600_000);
    const m = Math.floor((diff % 3_600_000) / 60_000);
    const s = Math.floor((diff % 60_000) / 1_000);

    timeLeft.value = [h, m, s].map((n) => String(n).padStart(2, "0")).join(":");
}

onUnmounted(() => clearInterval(countdownInterval));

// ── Deadline urgency color ────────────────────────────────────────────────
const deadlineUrgency = computed(() => {
    if (!props.order.pickup_deadline) return "normal";
    const diff = new Date(props.order.pickup_deadline) - Date.now();
    if (diff <= 0) return "expired";
    if (diff < 3_600_000) return "critical"; // < 1 jam
    if (diff < 10_800_000) return "warning"; // < 3 jam
    return "normal";
});

// ── Kalkulasi Harga ────────────────────────────────────────────────────────
const computedTotal = computed(() => {
    return props.order.items.reduce((sum, item) => {
        const type = item.type || item.lab_service?.type;
        if (type === "sewa" && isPending.value) {
            return (
                sum +
                Number(item.price) *
                    (daysInput.value[item.id] ?? 1) *
                    item.quantity
            );
        }
        return sum + Number(item.subtotal);
    }, 0);
});

function itemSubtotal(item) {
    const type = item.type || item.lab_service?.type;
    if (type === "sewa" && isPending.value) {
        return (
            Number(item.price) * (daysInput.value[item.id] ?? 1) * item.quantity
        );
    }
    return Number(item.subtotal);
}

function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}

function formatDeadline(dt) {
    return new Date(dt).toLocaleString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
}

// ── Aksi ──────────────────────────────────────────────────────────────────
const loadingPay = ref(false);
const loadingCancel = ref(false);

function pay() {
    loadingPay.value = true;
    router.post(
        route("orders.pay", props.order.id),
        { days: daysInput.value },
        { onFinish: () => (loadingPay.value = false) },
    );
}

function cancel() {
    if (!confirm("Batalkan pesanan ini?")) return;
    loadingCancel.value = true;
    router.post(
        route("orders.cancel", props.order.id),
        {},
        { onFinish: () => (loadingCancel.value = false) },
    );
}

const STATUS_LABEL = {
    pending: "Menunggu Pembayaran",
    paid: "Sudah Dibayar",
    processing: "Sedang Diproses",
    completed: "Selesai",
    cancelled: "Dibatalkan",
};

const statusBadgeClass = computed(() => {
    switch (props.order.status) {
        case "pending":
            return "bg-amber-50 text-amber-700 border border-amber-300";
        case "paid":
            return "bg-blue-50 text-blue-700 border border-blue-300";
        case "processing":
            return "bg-purple-50 text-purple-700 border border-purple-300";
        case "completed":
            return "bg-green-50 text-green-700 border border-green-300";
        case "cancelled":
            return "bg-red-50 text-red-700 border border-red-300";
        default:
            return "bg-gray-50 text-gray-700 border border-gray-300";
    }
});
</script>

<template>
    <AppLayout title="Detail Pesanan">
        <div class="max-w-3xl mx-auto py-8 px-4 space-y-6">
            <!-- Breadcrumb kembali -->
            <Link
                :href="route('orders.my')"
                class="inline-flex items-center gap-2 text-sm text-gray-500 hover:text-[#F5A91D] transition"
            >
                <svg
                    class="w-4 h-4"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M15 19l-7-7 7-7"
                    />
                </svg>
                Kembali ke Pesanan Saya
            </Link>

            <!-- ── BANNER TENGGAT ────────────────────────────────────────── -->
            <div
                v-if="isPending && order.pickup_deadline"
                class="border-l-4 rounded-r-xl p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3"
                :class="{
                    'border-red-500 bg-red-50':
                        deadlineUrgency === 'expired' ||
                        deadlineUrgency === 'critical',
                    'border-amber-400 bg-amber-50':
                        deadlineUrgency === 'warning',
                    'border-blue-400 bg-blue-50': deadlineUrgency === 'normal',
                }"
            >
                <div class="flex items-start gap-3">
                    <svg
                        class="w-5 h-5 mt-0.5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"
                        />
                    </svg>
                    <div>
                        <p class="font-semibold text-sm text-gray-900">
                            <span v-if="isExpired"
                                >Tenggat Pengambilan Terlewat!</span
                            >
                            <span v-else>Tenggat Pengambilan</span>
                        </p>
                        <p class="text-xs mt-0.5 text-gray-600">
                            {{ formatDeadline(order.pickup_deadline) }}
                        </p>
                        <p
                            v-if="isExpired"
                            class="text-xs mt-1 font-medium text-red-600"
                        >
                            Pesanan akan segera dibatalkan otomatis.
                        </p>
                    </div>
                </div>

                <div v-if="!isExpired" class="shrink-0 text-right">
                    <p class="text-xs text-gray-500 mb-0.5">Sisa waktu</p>
                    <p
                        class="font-mono font-bold text-xl tracking-widest text-gray-900"
                    >
                        {{ timeLeft }}
                    </p>
                </div>
                <div v-else class="shrink-0">
                    <span
                        class="inline-block bg-red-100 text-red-700 font-bold text-xs px-3 py-1 rounded-full"
                    >
                        KEDALUWARSA
                    </span>
                </div>
            </div>

            <!-- Block 1: Info Pesanan & Pemesan -->
            <div
                class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
                style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
            >
                <div
                    class="p-5 flex flex-col sm:flex-row justify-between gap-4"
                >
                    <div>
                        <div class="flex items-center gap-2 mb-2">
                            <svg
                                class="w-5 h-5 text-[#F5A91D]"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                />
                            </svg>
                            <h2 class="text-lg font-bold text-[#060606]">
                                Dipesan Atas Nama
                            </h2>
                        </div>
                        <p class="font-semibold text-[#060606] ml-7">
                            {{ order.user?.name ?? "—" }}
                        </p>
                        <p class="text-sm text-gray-500 ml-7 mt-0.5">
                            Lab Layanan: {{ order.lab?.name }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right">
                        <span
                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium"
                            :class="statusBadgeClass"
                        >
                            {{ STATUS_LABEL[order.status] }}
                        </span>
                        <p class="text-xs text-gray-400 mt-2 font-mono">
                            No. Pesanan: #{{ order.order_number }}
                        </p>
                    </div>
                </div>
                
            </div>

            <!-- Block 2: Rincian Produk & Input Hari -->
            <div
                class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden"
                style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
            >
                <div class="px-5 py-4 border-b bg-gray-50">
                    <h3 class="font-semibold text-[#060606]">Produk Dipesan</h3>
                </div>
                <div class="divide-y divide-gray-100">
                    <div v-for="item in order.items" :key="item.id" class="p-5">
                        <div class="flex items-start justify-between">
                            <div class="flex gap-4">
                                <div
                                    class="w-14 h-14 rounded-xl bg-gray-100 shrink-0 border border-gray-200 flex items-center justify-center text-gray-400"
                                >
                                    <svg
                                        class="w-6 h-6"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="1.5"
                                            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                        />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-medium text-[#060606]">
                                        {{ item.service_name }}
                                    </p>
                                    <p class="text-xs text-gray-500 mt-1">
                                        Harga: {{ formatPrice(item.price) }}
                                        <span
                                            v-if="
                                                (item.type ||
                                                    item.lab_service?.type) ===
                                                'sewa'
                                            "
                                            >/ hari</span
                                        >
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        Kuantitas: {{ item.quantity }} unit
                                    </p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-semibold text-[#060606]">
                                    {{ formatPrice(itemSubtotal(item)) }}
                                </p>
                            </div>
                        </div>

                        <!-- Input Hari (Sewa) -->
                        <div
                            v-if="
                                (item.type || item.lab_service?.type) === 'sewa'
                            "
                            class="mt-4 pt-4 border-t border-dashed border-gray-200 flex justify-end items-center gap-3"
                        >
                            <span class="text-sm font-medium text-[#060606]"
                                >Lama Pinjam:</span
                            >
                            <div
                                v-if="isPending"
                                class="flex items-center border border-gray-300 rounded-lg overflow-hidden w-28"
                            >
                                <button
                                    class="w-8 py-1 bg-gray-50 hover:bg-gray-100 font-bold text-gray-600 transition"
                                    @click="
                                        daysInput[item.id] = Math.max(
                                            1,
                                            (daysInput[item.id] ?? 1) - 1,
                                        )
                                    "
                                >
                                    −
                                </button>
                                <input
                                    v-model.number="daysInput[item.id]"
                                    type="number"
                                    min="1"
                                    class="w-full text-center text-sm py-1 border-x border-gray-300 focus:outline-none focus:ring-1 focus:ring-[#F5A91D] focus:border-[#F5A91D]"
                                />
                                <button
                                    class="w-8 py-1 bg-gray-50 hover:bg-gray-100 font-bold text-gray-600 transition"
                                    @click="
                                        daysInput[item.id] =
                                            (daysInput[item.id] ?? 1) + 1
                                    "
                                >
                                    +
                                </button>
                            </div>
                            <span
                                v-else
                                class="text-sm font-semibold text-[#060606] bg-gray-100 px-3 py-1 rounded-lg"
                            >
                                {{ item.days }} Hari
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Catatan -->
                <div
                    v-if="order.notes || order.lab_notes"
                    class="px-5 py-4 border-t bg-gray-50/50 space-y-2"
                >
                    <div v-if="order.notes">
                        <span class="text-xs font-semibold text-gray-500"
                            >Pesan (Opsional):</span
                        >
                        <p class="text-sm text-[#060606]">{{ order.notes }}</p>
                    </div>
                    <div v-if="order.lab_notes">
                        <span class="text-xs font-semibold text-[#F5A91D]"
                            >Catatan Lab:</span
                        >
                        <p class="text-sm text-[#060606]">
                            {{ order.lab_notes }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Block 3: Action Buttons & Total -->
            <div
                class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 flex flex-col sm:flex-row justify-between items-center gap-4"
                style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
            >
                <div class="w-full sm:w-auto order-2 sm:order-1">
                    <button
                        v-if="isPending"
                        @click="cancel"
                        :disabled="loadingCancel"
                        class="text-sm text-red-500 hover:text-red-700 font-bold transition w-full sm:w-auto text-center rounded-xl bg-gray-100 p-4"
                    >
                        Batalkan Pesanan
                    </button>
                </div>

                <div
                    class="flex items-center gap-6 w-full sm:w-auto order-1 sm:order-2 justify-between sm:justify-end"
                >
                    <div class="text-right">
                        <p class="text-xs text-gray-500 mb-0.5">
                            Total Pembayaran
                        </p>
                        <p class="text-2xl font-bold text-[#F5A91D]">
                            {{
                                isPending
                                    ? formatPrice(computedTotal)
                                    : formatPrice(order.total)
                            }}
                        </p>
                    </div>
                    <button
                        v-if="isPending && !isExpired"
                        @click="pay"
                        :disabled="loadingPay"
                        class="inline-flex items-center justify-center px-6 py-3 bg-[#F5A91D] text-[#060606] font-semibold rounded-xl shadow-md hover:shadow-lg hover:bg-[#e69900] transition disabled:opacity-50 gap-2"
                    >
                        <svg
                            v-if="loadingPay"
                            class="animate-spin h-4 w-4 text-[#060606]"
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle
                                class="opacity-25"
                                cx="12"
                                cy="12"
                                r="10"
                                stroke="currentColor"
                                stroke-width="4"
                            />
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                            />
                        </svg>
                        <span v-else>Lanjut Bayar</span>
                    </button>
                    <span
                        v-if="isPending && isExpired"
                        class="text-sm text-red-500 font-medium"
                    >
                        Tidak bisa bayar — tenggat terlewat
                    </span>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
