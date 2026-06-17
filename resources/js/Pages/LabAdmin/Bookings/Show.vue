<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useForm, Link } from "@inertiajs/vue3";

const props = defineProps({
    lab: Object,
    booking: Object,
});

// Dictionary untuk label dan warna status
const STATUS_LABELS = {
    pending: "Menunggu Persetujuan",
    approved: "Disetujui (Siap Pakai)",
    active: "Sedang Digunakan (In Use)",
    completed: "Selesai / Dikembalikan",
    rejected: "Ditolak",
    cancelled: "Dibatalkan",
};

const STATUS_COLORS = {
    pending: "bg-yellow-100 text-yellow-800",
    approved: "bg-blue-100 text-blue-800",
    active: "bg-purple-100 text-purple-800",
    completed: "bg-green-100 text-green-800",
    rejected: "bg-red-100 text-red-800",
    cancelled: "bg-gray-100 text-gray-800",
};

// Form Inertia untuk update status
const form = useForm({
    status: "",
    notes: "", // Catatan admin (opsional, misal saat alat dikembalikan ada lecet)
});

// Fungsi untuk menembak API Update Status
function updateStatus(newStatus) {
    form.status = newStatus;
    form.patch(
        route("lab-admin.bookings.update-status", {
            lab: props.lab.id,
            booking: props.booking.id,
        }),
        {
            preserveScroll: true,
        },
    );
}

function formatDate(dateStr) {
    return new Date(dateStr).toLocaleDateString("id-ID", {
        weekday: "long",
        day: "numeric",
        month: "long",
        year: "numeric",
    });
}
</script>

<template>
    <AppLayout :title="`Detail Booking #${booking.code}`">
        <div class="max-w-4xl mx-auto py-8 px-4 space-y-6">
            <Link
                :href="route('lab-admin.bookings.index', lab.id)"
                class="text-sm text-gray-500 hover:text-gray-800 flex items-center gap-1"
            >
                &larr; Kembali ke Daftar Booking
            </Link>

            <div
                class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 rounded-xl border shadow-sm"
            >
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Booking
                        <span class="font-mono text-blue-600">{{
                            booking.code
                        }}</span>
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">
                        Dibuat oleh:
                        <span class="font-semibold text-gray-700">{{
                            booking.user?.name
                        }}</span>
                        ({{ booking.user?.email }})
                    </p>
                </div>
                <span
                    :class="STATUS_COLORS[booking.status]"
                    class="px-4 py-1.5 rounded-full text-sm font-semibold border"
                >
                    {{ STATUS_LABELS[booking.status] }}
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white p-6 rounded-xl border shadow-sm space-y-4">
                    <h3 class="font-semibold text-gray-800 border-b pb-2">
                        Informasi Jadwal
                    </h3>

                    <div>
                        <p
                            class="text-xs text-gray-500 uppercase tracking-wider"
                        >
                            Tanggal Penggunaan
                        </p>
                        <p class="font-medium text-gray-800">
                            {{ formatDate(booking.date) }}
                        </p>
                    </div>

                    <div class="flex gap-8">
                        <div>
                            <p
                                class="text-xs text-gray-500 uppercase tracking-wider"
                            >
                                Jam Mulai
                            </p>
                            <p class="font-medium text-gray-800">
                                {{ booking.start_time?.substring(0, 5) }} WIB
                            </p>
                        </div>
                        <div>
                            <p
                                class="text-xs text-gray-500 uppercase tracking-wider"
                            >
                                Jam Selesai
                            </p>
                            <p class="font-medium text-gray-800">
                                {{ booking.end_time?.substring(0, 5) }} WIB
                            </p>
                        </div>
                    </div>

                    <div>
                        <p
                            class="text-xs text-gray-500 uppercase tracking-wider"
                        >
                            Tujuan Penggunaan
                        </p>
                        <p class="text-sm text-gray-700 mt-1">
                            {{ booking.purpose || "-" }}
                        </p>
                    </div>
                </div>

                <div
                    class="bg-white p-6 rounded-xl border shadow-sm flex flex-col justify-center space-y-4"
                >
                    <h3 class="font-semibold text-gray-800 border-b pb-2">
                        Aksi Status
                    </h3>

                    <div v-if="booking.status === 'pending'" class="flex gap-2">
                        <AppButton
                            variant="success"
                            :loading="form.processing"
                            @click="updateStatus('approved')"
                            class="flex-1"
                        >
                            Setujui Booking
                        </AppButton>
                        <AppButton
                            variant="danger"
                            :loading="form.processing"
                            @click="updateStatus('rejected')"
                            class="flex-1"
                        >
                            Tolak
                        </AppButton>
                    </div>

                    <div
                        v-else-if="booking.status === 'approved'"
                        class="space-y-3"
                    >
                        <div
                            class="bg-blue-50 text-blue-800 p-3 rounded-lg text-sm"
                        >
                            Mahasiswa siap menggunakan lab/alat. Tekan tombol di
                            bawah untuk mulai sesi peminjaman.
                        </div>
                        <AppButton
                            variant="primary"
                            :loading="form.processing"
                            @click="updateStatus('active')"
                            class="w-full"
                        >
                            Mulai Gunakan (Check-in)
                        </AppButton>
                    </div>

                    <div
                        v-else-if="booking.status === 'active'"
                        class="space-y-3"
                    >
                        <div
                            class="bg-purple-50 text-purple-800 p-3 rounded-lg text-sm"
                        >
                            Sesi sedang berjalan. Pastikan barang/lab
                            dikembalikan dalam kondisi baik sebelum klik
                            Selesai.
                        </div>
                        <textarea
                            v-model="form.notes"
                            placeholder="Catatan pengembalian (misal: barang aman, atau ada lecet)..."
                            class="w-full border-gray-300 rounded-lg text-sm focus:ring-purple-500 focus:border-purple-500 resize-none"
                            rows="2"
                        ></textarea>
                        <AppButton
                            variant="success"
                            :loading="form.processing"
                            @click="updateStatus('completed')"
                            class="w-full"
                        >
                            Selesai & Kembalikan (Check-out)
                        </AppButton>
                    </div>

                    <div
                        v-else
                        class="text-center py-4 text-gray-500 italic text-sm"
                    >
                        Transaksi ini sudah berada di status akhir dan tidak
                        dapat diubah lagi.
                    </div>
                </div>
            </div>

            <div v-if="booking.notes" class="bg-gray-50 p-4 rounded-lg border">
                <p
                    class="text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1"
                >
                    Catatan Admin
                </p>
                <p class="text-sm text-gray-700">{{ booking.notes }}</p>
            </div>
        </div>
    </AppLayout>
</template>
