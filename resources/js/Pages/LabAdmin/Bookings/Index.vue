<!-- resources/js/Pages/LabAdmin/Bookings/Index.vue -->

<script setup>
import { router } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    lab: Object,
    bookings: Object,
    filters: Object,
});

// Format [{ key, label }] sesuai AppTable
const columns = [
    { key: "code", label: "Kode" },
    { key: "user", label: "User" },
    { key: "date", label: "Tanggal" },
    { key: "time", label: "Waktu" },
    { key: "type", label: "Tipe" },
    { key: "status", label: "Status" },
    { key: "action", label: "Aksi" },
];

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

function applyFilter(extra = {}) {
    router.get(
        route("lab-admin.bookings.index", props.lab.id),
        { ...props.filters, ...extra },
        { preserveState: true, replace: true },
    );
}
</script>

<template>
    <AppLayout :title="`Booking — ${lab.name}`">
        <div class="space-y-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-800">
                    Kelola Booking
                </h1>
                <p class="text-sm text-gray-500 mt-1">{{ lab.name }}</p>
            </div>

            <!-- Filter bar -->
            <div class="flex items-center gap-3 flex-wrap">
                <select
                    :value="filters?.status ?? ''"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    @change="applyFilter({ status: $event.target.value })"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="approved">Disetujui</option>
                    <option value="rejected">Ditolak</option>
                </select>

                <select
                    :value="filters?.type ?? ''"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    @change="applyFilter({ type: $event.target.value })"
                >
                    <option value="">Semua Tipe</option>
                    <option value="free">Gratis</option>
                    <option value="paid">Berbayar</option>
                </select>

                <input
                    type="date"
                    :value="filters?.date ?? ''"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    @change="applyFilter({ date: $event.target.value })"
                />
            </div>

            <!-- :rows wajib di-pass ke AppTable -->
            <AppTable
                :columns="columns"
                :rows="bookings.data"
                empty-message="Belum ada booking."
            >
                <tr
                    v-for="booking in bookings.data"
                    :key="booking.id"
                    class="hover:bg-gray-50 transition"
                >
                    <td class="px-4 py-3 font-mono text-sm text-gray-700">
                        {{ booking.code }}
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-sm font-medium text-gray-800">
                            {{ booking.user.name }}
                        </div>
                        <div class="text-xs text-gray-400">
                            {{ booking.user.email }}
                        </div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        {{
                            new Date(booking.date).toLocaleDateString("id-ID", {
                                weekday: "short",
                                day: "2-digit",
                                month: "short",
                                year: "numeric",
                            })
                        }}
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        {{ booking.start_time.substring(0, 5) }} –
                        {{ booking.end_time.substring(0, 5) }}
                    </td>
                    <td class="px-4 py-3">
                        <AppBadge
                            :variant="
                                booking.type === 'free' ? 'info' : 'warning'
                            "
                        >
                            {{
                                booking.type === "free" ? "Gratis" : "Berbayar"
                            }}
                        </AppBadge>
                    </td>
                    <td class="px-4 py-3">
                        <AppBadge :variant="statusVariant[booking.status]">
                            {{ statusLabel[booking.status] }}
                        </AppBadge>
                    </td>
                    <td class="px-4 py-3">
                        <Link
                            :href="
                                route('lab-admin.bookings.show', {
                                    lab: lab.id,
                                    booking: booking.id,
                                })
                            "
                            class="text-sm text-indigo-600 hover:underline"
                        >
                            Detail →
                        </Link>
                    </td>
                </tr>
            </AppTable>

            <!-- meta diambil dari root paginator Laravel -->
            <AppPagination
                :links="bookings.links"
                :meta="{
                    from: bookings.from,
                    to: bookings.to,
                    total: bookings.total,
                }"
            />
        </div>
    </AppLayout>
</template>
