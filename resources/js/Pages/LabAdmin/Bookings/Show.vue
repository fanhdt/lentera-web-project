<!-- resources/js/Pages/LabAdmin/Bookings/Show.vue -->

<script setup>
import { ref } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppButton from "@/Components/Common/AppButton.vue";

const props = defineProps({
    lab: Object,
    booking: Object,
});

const statusVariant = {
    pending: "warning",
    approved: "success",
    rejected: "danger",
    cancelled: "default",
};

const statusLabel = {
    pending: "Menunggu",
    approved: "Disetujui",
    rejected: "Ditolak",
    cancelled: "Dibatalkan",
};

const showRejectForm = ref(false);

const rejectForm = useForm({ reason: "" });

function approve() {
    if (!confirm("Setujui booking ini?")) return;
    router.patch(
        route("lab-admin.bookings.approve", {
            lab: props.lab.id,
            booking: props.booking.id,
        }),
        {},
        { preserveScroll: true },
    );
}

function reject() {
    rejectForm.patch(
        route("lab-admin.bookings.reject", {
            lab: props.lab.id,
            booking: props.booking.id,
        }),
        {
            onSuccess: () => {
                showRejectForm.value = false;
            },
        },
    );
}
</script>

<template>
    <AppLayout :title="`Detail Booking — ${booking.code}`">
        <div class="max-w-2xl space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-gray-800">
                        Detail Booking
                    </h1>
                    <p class="font-mono text-sm text-gray-500 mt-1">
                        {{ booking.code }}
                    </p>
                </div>
                <AppBadge
                    :variant="statusVariant[booking.status]"
                    class="text-sm px-3 py-1"
                >
                    {{ statusLabel[booking.status] }}
                </AppBadge>
            </div>

            <!-- Info booking -->
            <div
                class="bg-white rounded-xl border border-gray-100 divide-y divide-gray-50"
            >
                <div class="px-5 py-4 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-400">User</p>
                        <p class="text-sm font-medium text-gray-800 mt-0.5">
                            {{ booking.user.name }}
                        </p>
                        <p class="text-xs text-gray-400">
                            {{ booking.user.email }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400">Lab</p>
                        <p class="text-sm font-medium text-gray-800 mt-0.5">
                            {{ lab.name }}
                        </p>
                    </div>
                </div>
                <div class="px-5 py-4 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-400">Tanggal</p>
                        <p class="text-sm font-medium text-gray-800 mt-0.5">
                            {{
                                new Date(booking.date).toLocaleDateString(
                                    "id-ID",
                                    {
                                        weekday: "long",
                                        day: "2-digit",
                                        month: "long",
                                        year: "numeric",
                                    },
                                )
                            }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400">Waktu</p>
                        <p class="text-sm font-medium text-gray-800 mt-0.5">
                            {{ booking.start_time.substring(0, 5) }} –
                            {{ booking.end_time.substring(0, 5) }}
                        </p>
                    </div>
                </div>
                <div class="px-5 py-4 grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-gray-400">Tipe</p>
                        <AppBadge
                            :variant="
                                booking.type === 'free' ? 'info' : 'warning'
                            "
                            class="mt-1"
                        >
                            {{
                                booking.type === "free" ? "Gratis" : "Berbayar"
                            }}
                        </AppBadge>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400">Keperluan</p>
                        <p class="text-sm text-gray-800 mt-0.5">
                            {{ booking.purpose }}
                        </p>
                    </div>
                </div>
                <div v-if="booking.notes" class="px-5 py-4">
                    <p class="text-xs text-gray-400">Catatan</p>
                    <p class="text-sm text-gray-700 mt-0.5">
                        {{ booking.notes }}
                    </p>
                </div>
            </div>

            <!-- Items -->
            <div
                class="bg-white rounded-xl border border-gray-100 p-5 space-y-3"
            >
                <h2 class="font-medium text-gray-700">Item Booking</h2>
                <div
                    v-for="item in booking.items"
                    :key="item.id"
                    class="flex items-center justify-between text-sm"
                >
                    <span class="text-gray-700">
                        {{
                            item.type === "room"
                                ? "🏢 Ruangan Lab"
                                : `🔧 ${item.lab_item?.name}`
                        }}
                    </span>
                    <span class="text-gray-500">x{{ item.quantity }}</span>
                </div>
            </div>

            <!-- Reject reason jika ada -->
            <div
                v-if="booking.status === 'rejected' && booking.reject_reason"
                class="bg-red-50 border border-red-100 rounded-xl p-5"
            >
                <p class="text-sm font-medium text-red-700">Alasan Penolakan</p>
                <p class="text-sm text-red-600 mt-1">
                    {{ booking.reject_reason }}
                </p>
            </div>

            <!-- Action buttons (hanya jika pending) -->
            <div v-if="booking.status === 'pending'" class="space-y-3">
                <div class="flex items-center gap-3">
                    <AppButton variant="primary" @click="approve">
                        ✓ Setujui Booking
                    </AppButton>
                    <AppButton
                        variant="danger"
                        @click="showRejectForm = !showRejectForm"
                    >
                        ✕ Tolak Booking
                    </AppButton>
                </div>

                <!-- Form reject -->
                <div
                    v-if="showRejectForm"
                    class="bg-red-50 border border-red-100 rounded-xl p-5 space-y-3"
                >
                    <p class="text-sm font-medium text-red-700">
                        Alasan Penolakan
                    </p>
                    <textarea
                        v-model="rejectForm.reason"
                        rows="3"
                        placeholder="Tuliskan alasan penolakan..."
                        class="w-full border border-red-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-300"
                        :class="{ 'border-red-400': rejectForm.errors.reason }"
                    />
                    <p
                        v-if="rejectForm.errors.reason"
                        class="text-xs text-red-500"
                    >
                        {{ rejectForm.errors.reason }}
                    </p>
                    <div class="flex gap-2">
                        <AppButton
                            variant="danger"
                            :loading="rejectForm.processing"
                            @click="reject"
                        >
                            Kirim Penolakan
                        </AppButton>
                        <AppButton
                            variant="ghost"
                            @click="showRejectForm = false"
                        >
                            Batal
                        </AppButton>
                    </div>
                </div>
            </div>

            <!-- Back -->
            <AppButton
                variant="ghost"
                :href="route('lab-admin.bookings.index', lab.id)"
            >
                ← Kembali
            </AppButton>
        </div>
    </AppLayout>
</template>
