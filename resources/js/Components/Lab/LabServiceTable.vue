<script setup>
/**
 * LabServiceTable.vue
 *
 * Tabel layanan lab — kolom sesuai migrasi lab_services:
 *   name, description, price (decimal 12,2), unit, duration_days, is_active
 *
 * Kolom: Nama · Harga / Unit · Estimasi · Status · Aksi
 *
 * Props:
 *   services   — array layanan (sudah difilter dari parent)
 *   deleting   — Set/Array id yang sedang dihapus (loading state)
 *   canManage  — true → tampilkan Edit & Hapus (admin)
 *                false → tampilkan tombol Pesan (user)
 *
 * Emits:
 *   book(service)    — user klik tombol Pesan
 *   edit(service)    — admin klik tombol Edit
 *   delete(service)  — admin klik tombol Hapus
 */
defineProps({
    services: { type: Array, default: () => [] },
    deleting: { type: [Set, Array], default: () => new Set() },
    canManage: { type: Boolean, default: false },
});

defineEmits(["book", "edit", "delete"]);

// ─── Helpers ──────────────────────────────────────────────────────────────────

/** Rp 150.000 (dari decimal 150000.00) */
function formatPrice(price) {
    if (price == null) return "—";
    return "Rp " + Number(price).toLocaleString("id-ID");
}

/** "3 hari" dari integer 3 */
function formatDuration(days) {
    if (!days && days !== 0) return "—";
    return `${days} hari`;
}

function isDeleting(service, deleting) {
    if (deleting instanceof Set) return deleting.has(service.id);
    if (Array.isArray(deleting)) return deleting.includes(service.id);
    return false;
}
</script>

<template>
    <!-- ══════════════════════════════════════════════════════════
         DESKTOP TABLE (sm ke atas)
    ══════════════════════════════════════════════════════════════ -->
    <div
        class="hidden sm:block rounded-xl overflow-hidden ring-1 ring-gray-100"
    >
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100">
                    <th
                        class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide w-[34%]"
                    >
                        Nama Layanan
                    </th>
                    <th
                        class="text-right px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Harga
                    </th>
                    <th
                        class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Estimasi
                    </th>
                    <th
                        class="text-center px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Status
                    </th>
                    <!-- Kolom aksi selalu ada, isinya beda tergantung canManage -->
                    <th class="px-4 py-3 w-[120px]" />
                </tr>
            </thead>

            <tbody class="bg-white divide-y divide-gray-50">
                <!-- Empty state -->
                <tr v-if="services.length === 0">
                    <td colspan="5" class="px-4 py-12 text-center">
                        <div
                            class="flex flex-col items-center gap-2 text-gray-300"
                        >
                            <svg
                                class="w-10 h-10"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                />
                            </svg>
                            <span class="text-sm text-gray-400"
                                >Belum ada layanan</span
                            >
                        </div>
                    </td>
                </tr>

                <!-- Data rows -->
                <tr
                    v-for="service in services"
                    :key="service.id"
                    class="hover:bg-gray-50/60 transition-colors"
                    :class="{ 'opacity-50': isDeleting(service, deleting) }"
                >
                    <!-- Nama + deskripsi singkat -->
                    <td class="px-4 py-3.5">
                        <p class="font-medium text-gray-800">
                            {{ service.name }}
                        </p>
                        <p
                            v-if="service.description"
                            class="text-xs text-gray-400 mt-0.5 line-clamp-1"
                        >
                            {{ service.description }}
                        </p>
                    </td>

                    <!-- Harga + satuan unit -->
                    <td class="px-4 py-3.5 text-right">
                        <p class="font-semibold text-gray-800 tabular-nums">
                            {{ formatPrice(service.price) }}
                        </p>
                        <p
                            v-if="service.unit"
                            class="text-xs text-gray-400 mt-0.5"
                        >
                            / {{ service.unit }}
                        </p>
                    </td>

                    <!-- Estimasi selesai -->
                    <td class="px-4 py-3.5 text-center">
                        <span
                            class="inline-flex items-center gap-1 text-xs text-gray-500"
                        >
                            <svg
                                class="w-3.5 h-3.5 text-gray-400 flex-shrink-0"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            {{ formatDuration(service.duration_days) }}
                        </span>
                    </td>

                    <!-- Badge status -->
                    <td class="px-4 py-3.5 text-center">
                        <span
                            :class="[
                                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                service.is_active
                                    ? 'bg-green-50 text-green-700 ring-1 ring-green-200'
                                    : 'bg-gray-100 text-gray-500 ring-1 ring-gray-200',
                            ]"
                        >
                            {{ service.is_active ? "Aktif" : "Nonaktif" }}
                        </span>
                    </td>

                    <!-- Aksi: USER → tombol Pesan | ADMIN → Edit + Hapus -->
                    <td class="px-4 py-3.5">
                        <div class="flex items-center justify-end gap-1">
                            <!-- USER: tombol Pesan -->
                            <template v-if="!canManage">
                                <button
                                    :disabled="!service.is_active"
                                    :title="
                                        service.is_active
                                            ? 'Pesan layanan ini'
                                            : 'Layanan nonaktif'
                                    "
                                    :class="[
                                        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors',
                                        service.is_active
                                            ? 'bg-indigo-600 text-white hover:bg-indigo-700'
                                            : 'bg-gray-100 text-gray-400 cursor-not-allowed',
                                    ]"
                                    @click="
                                        service.is_active &&
                                        $emit('book', service)
                                    "
                                >
                                    <svg
                                        class="w-3.5 h-3.5"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                        />
                                    </svg>
                                    Pesan
                                </button>
                            </template>

                            <!-- ADMIN: Edit + Hapus -->
                            <template v-else>
                                <!-- Edit -->
                                <button
                                    class="p-1.5 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 transition-colors"
                                    title="Edit layanan"
                                    @click="$emit('edit', service)"
                                >
                                    <svg
                                        class="w-4 h-4"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                        />
                                    </svg>
                                </button>

                                <!-- Hapus -->
                                <button
                                    class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
                                    title="Hapus layanan"
                                    :disabled="isDeleting(service, deleting)"
                                    @click="$emit('delete', service)"
                                >
                                    <svg
                                        v-if="isDeleting(service, deleting)"
                                        class="w-4 h-4 animate-spin"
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
                                            d="M4 12a8 8 0 018-8v8H4z"
                                        />
                                    </svg>
                                    <svg
                                        v-else
                                        class="w-4 h-4"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                        />
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- ══════════════════════════════════════════════════════════
         MOBILE CARDS (di bawah sm)
    ══════════════════════════════════════════════════════════════ -->
    <div class="sm:hidden space-y-3">
        <!-- Empty state mobile -->
        <div
            v-if="services.length === 0"
            class="flex flex-col items-center gap-2 text-gray-300 py-12"
        >
            <svg
                class="w-10 h-10"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="1"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                />
            </svg>
            <span class="text-sm text-gray-400">Belum ada layanan</span>
        </div>

        <!-- Kartu per layanan -->
        <div
            v-for="service in services"
            :key="service.id"
            class="bg-white rounded-xl ring-1 ring-gray-100 p-4 space-y-3"
            :class="{ 'opacity-50': isDeleting(service, deleting) }"
        >
            <!-- Baris atas: nama + status -->
            <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                    <p class="font-medium text-gray-800 text-sm">
                        {{ service.name }}
                    </p>
                    <p
                        v-if="service.description"
                        class="text-xs text-gray-400 mt-0.5 line-clamp-2"
                    >
                        {{ service.description }}
                    </p>
                </div>
                <span
                    :class="[
                        'flex-shrink-0 inline-flex rounded-full px-2 py-0.5 text-xs font-medium',
                        service.is_active
                            ? 'bg-green-50 text-green-700 ring-1 ring-green-200'
                            : 'bg-gray-100 text-gray-500 ring-1 ring-gray-200',
                    ]"
                >
                    {{ service.is_active ? "Aktif" : "Nonaktif" }}
                </span>
            </div>

            <!-- Baris harga & estimasi -->
            <div class="flex items-center gap-4 text-xs">
                <div>
                    <p class="text-gray-400">Harga</p>
                    <p class="font-semibold text-gray-800 tabular-nums mt-0.5">
                        {{ formatPrice(service.price) }}
                        <span
                            v-if="service.unit"
                            class="font-normal text-gray-400"
                            >/ {{ service.unit }}</span
                        >
                    </p>
                </div>
                <div v-if="service.duration_days">
                    <p class="text-gray-400">Estimasi</p>
                    <p
                        class="font-medium text-gray-600 mt-0.5 flex items-center gap-1"
                    >
                        <svg
                            class="w-3.5 h-3.5 text-gray-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        {{ formatDuration(service.duration_days) }}
                    </p>
                </div>
            </div>

            <!-- Baris aksi -->
            <div class="flex items-center gap-2 pt-2 border-t border-gray-50">
                <!-- USER: tombol Pesan full width -->
                <button
                    v-if="!canManage"
                    :disabled="!service.is_active"
                    :class="[
                        'flex-1 flex items-center justify-center gap-1.5 py-2 rounded-lg text-xs font-semibold transition-colors',
                        service.is_active
                            ? 'bg-indigo-600 text-white hover:bg-indigo-700'
                            : 'bg-gray-100 text-gray-400 cursor-not-allowed',
                    ]"
                    @click="service.is_active && $emit('book', service)"
                >
                    <svg
                        class="w-3.5 h-3.5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                    </svg>
                    {{ service.is_active ? "Pesan Layanan" : "Tidak Tersedia" }}
                </button>

                <!-- ADMIN: Edit + Hapus -->
                <template v-else>
                    <button
                        class="flex-1 flex items-center justify-center gap-1.5 py-2 rounded-lg text-xs font-medium text-indigo-600 hover:bg-indigo-50 transition-colors"
                        @click="$emit('edit', service)"
                    >
                        <svg
                            class="w-3.5 h-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                            />
                        </svg>
                        Edit
                    </button>
                    <button
                        class="flex-1 flex items-center justify-center gap-1.5 py-2 rounded-lg text-xs font-medium text-red-500 hover:bg-red-50 transition-colors disabled:opacity-40"
                        :disabled="isDeleting(service, deleting)"
                        @click="$emit('delete', service)"
                    >
                        <svg
                            v-if="isDeleting(service, deleting)"
                            class="w-3.5 h-3.5 animate-spin"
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
                                d="M4 12a8 8 0 018-8v8H4z"
                            />
                        </svg>
                        <svg
                            v-else
                            class="w-3.5 h-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                            />
                        </svg>
                        Hapus
                    </button>
                </template>
            </div>
        </div>
    </div>
</template>
