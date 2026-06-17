<!-- resources/js/Pages/LabAdmin/Services/Index.vue -->

<script setup>
import { ref } from "vue";
import { router, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
// FIX: hapus import useServiceForm — tidak ada hubungannya dengan halaman index

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps({
    lab: { type: Object, required: true },
    services: { type: Object, required: true },
});

// ─── Filter State ─────────────────────────────────────────────────────────────
const filterType = ref("");

const typeOptions = [
    { value: "", label: "Semua Tipe" },
    { value: "sewa", label: "Sewa" },
    { value: "jasa", label: "Jasa" },
];

function applyFilters() {
    router.get(
        route("lab-admin.services.index", props.lab.id),
        { type: filterType.value || undefined },
        { preserveState: true, replace: true },
    );
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

const IMAGE_PLACEHOLDER =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='48' viewBox='0 0 48 48'%3E%3Crect width='48' height='48' rx='8' fill='%23F3F4F6'/%3E%3Cpath d='M16 30l7-9 5 6 3-4 7 7H16z' fill='%23D1D5DB'/%3E%3Ccircle cx='30' cy='19' r='3' fill='%23D1D5DB'/%3E%3C/svg%3E";

function getImageSrc(service) {
    return service.image_url ?? IMAGE_PLACEHOLDER;
}

function typeBadgeVariant(type) {
    return type === "sewa" ? "info" : "warning";
}

function typeLabel(type) {
    return type === "sewa" ? "Sewa" : "Jasa";
}

// FIX: priceLabel didefinisikan sebagai function lokal di sini,
//      bukan diambil dari useServiceForm (yang memang tidak mengexportnya).
//      Model sudah punya formatted_price & formatted_price_per_day via $appends,
//      jadi kita tinggal pakai langsung.
function priceLabel(service) {
    if (service.type === "sewa") {
        // formatted_price_per_day dari model: "Rp 150.000 / hari" atau "-"
        return service.formatted_price_per_day ?? "-";
    }
    // formatted_price dari model: "Rp 200.000" atau "Custom"
    return service.formatted_price ?? "Custom";
}

// ─── Actions ──────────────────────────────────────────────────────────────────
function toggleActive(service) {
    router.patch(
        route("lab-admin.services.toggle-active", {
            lab: props.lab.id,
            service: service.id,
        }),
        {},
        { preserveScroll: true },
    );
}

function deleteService(service) {
    if (
        !confirm(
            `Hapus layanan "${service.name}"? Tindakan ini tidak bisa dibatalkan.`,
        )
    )
        return;
    router.delete(
        route("lab-admin.services.destroy", {
            lab: props.lab.id,
            service: service.id,
        }),
        { preserveScroll: true },
    );
}

// ─── Table Columns ────────────────────────────────────────────────────────────
const columns = [
    { key: "image", label: "" },
    { key: "name", label: "Layanan" },
    { key: "type", label: "Tipe" },
    { key: "price", label: "Harga" },
    { key: "status", label: "Status" },
    { key: "action", label: "Aksi" },
];
</script>

<template>
    <AppLayout :title="`Layanan — ${lab.name}`">
        <div class="space-y-6">
            <!-- ── Header ───────────────────────────────────────────────── -->
            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div>
                    <h1 class="text-xl font-semibold text-gray-800">
                        Kelola Layanan
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">{{ lab.name }}</p>
                </div>
                <Link
                    :href="route('lab-admin.services.create', lab.id)"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition"
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 4v16m8-8H4"
                        />
                    </svg>
                    Tambah Layanan
                </Link>
            </div>

            <!-- ── Filters ───────────────────────────────────────────────── -->
            <div
                class="flex flex-wrap items-center gap-3 bg-gray-50 rounded-xl px-4 py-3 border border-gray-100"
            >
                <div class="flex items-center gap-2">
                    <label
                        class="text-xs font-medium text-gray-500 uppercase tracking-wide"
                        >Tipe</label
                    >
                    <select
                        v-model="filterType"
                        class="text-sm border border-gray-200 rounded-lg px-3 py-1.5 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-400"
                        @change="applyFilters"
                    >
                        <option
                            v-for="opt in typeOptions"
                            :key="opt.value"
                            :value="opt.value"
                        >
                            {{ opt.label }}
                        </option>
                    </select>
                </div>

                <button
                    v-if="filterType"
                    class="text-xs text-gray-400 hover:text-gray-600 underline ml-auto"
                    @click="
                        filterType = '';
                        applyFilters();
                    "
                >
                    Reset filter
                </button>
            </div>

            <!-- ── Table ─────────────────────────────────────────────────── -->
            <AppTable
                :columns="columns"
                :rows="services.data"
                empty-message="Belum ada layanan. Klik tombol Tambah Layanan untuk memulai."
            >
                <tr
                    v-for="service in services.data"
                    :key="service.id"
                    class="hover:bg-gray-50/70 transition group"
                >
                    <!-- Thumbnail -->
                    <td class="px-4 py-3 w-14">
                        <img
                            :src="getImageSrc(service)"
                            :alt="service.name"
                            class="w-10 h-10 rounded-lg object-cover border border-gray-100 bg-gray-50"
                            @error="$event.target.src = IMAGE_PLACEHOLDER"
                        />
                    </td>

                    <!-- Name + description -->
                    <td class="px-4 py-3 max-w-xs">
                        <div class="text-sm font-medium text-gray-800 truncate">
                            {{ service.name }}
                        </div>
                        <div class="text-xs text-gray-400 mt-0.5 line-clamp-1">
                            {{ service.description || "—" }}
                        </div>
                    </td>

                    <!-- Type badge -->
                    <td class="px-4 py-3">
                        <AppBadge :variant="typeBadgeVariant(service.type)">
                            {{ typeLabel(service.type) }}
                        </AppBadge>
                    </td>

                    <!-- Price — pakai function priceLabel lokal -->
                    <td
                        class="px-4 py-3 text-sm font-medium text-gray-700 whitespace-nowrap"
                    >
                        {{ priceLabel(service) }}
                    </td>

                    <!-- Status -->
                    <td class="px-4 py-3">
                        <AppBadge
                            :variant="service.is_active ? 'success' : 'default'"
                        >
                            {{ service.is_active ? "Aktif" : "Nonaktif" }}
                        </AppBadge>
                    </td>

                    <!-- Actions -->
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1 flex-wrap">
                            <!-- Kunjungi (eksternal) -->
                            <a
                                v-if="service.external_link"
                                :href="service.external_link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-md bg-teal-50 text-teal-700 hover:bg-teal-100 transition"
                            >
                                <svg
                                    class="w-3 h-3"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4m4-8h-4m0 0V4m0 4l-8 8"
                                    />
                                </svg>
                                Kunjungi
                            </a>

                            <!-- Edit -->
                            <Link
                                :href="
                                    route('lab-admin.services.edit', {
                                        lab: lab.id,
                                        service: service.id,
                                    })
                                "
                                class="inline-flex items-center text-xs font-medium px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition"
                            >
                                Edit
                            </Link>

                            <!-- Toggle active -->
                            <button
                                class="inline-flex items-center text-xs font-medium px-2.5 py-1 rounded-md transition"
                                :class="
                                    service.is_active
                                        ? 'bg-amber-50 text-amber-700 hover:bg-amber-100'
                                        : 'bg-green-50 text-green-700 hover:bg-green-100'
                                "
                                @click="toggleActive(service)"
                            >
                                {{
                                    service.is_active
                                        ? "Nonaktifkan"
                                        : "Aktifkan"
                                }}
                            </button>

                            <!-- Hapus -->
                            <button
                                class="inline-flex items-center text-xs font-medium px-2.5 py-1 rounded-md bg-red-50 text-red-700 hover:bg-red-100 transition"
                                @click="deleteService(service)"
                            >
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            </AppTable>

            <!-- ── Pagination ────────────────────────────────────────────── -->
            <AppPagination
                :links="services.links"
                :meta="{
                    from: services.from,
                    to: services.to,
                    total: services.total,
                }"
            />
        </div>
    </AppLayout>
</template>
