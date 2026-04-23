<!-- resources/js/Components/Common/AppTable.vue -->
<!--
  Komponen tabel reusable. Kenapa dibuat generik?
  Karena kita akan punya banyak tabel (lab, user, booking, dll)
  dan semua punya struktur header + rows + empty state yang sama.
-->
<script setup>
defineProps({
    columns: {
        type: Array, // [{ key, label, class }]
        required: true,
    },
    rows: {
        type: Array,
        required: true,
    },
    loading: {
        type: Boolean,
        default: false,
    },
    emptyMessage: {
        type: String,
        default: "Tidak ada data.",
    },
});
</script>

<template>
    <div class="overflow-x-auto rounded-xl border border-gray-100">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr>
                    <th
                        v-for="col in columns"
                        :key="col.key"
                        :class="[
                            'px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wide',
                            col.class,
                        ]"
                    >
                        {{ col.label }}
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-50 bg-white">
                <!-- Loading state -->
                <tr v-if="loading">
                    <td
                        :colspan="columns.length"
                        class="px-4 py-12 text-center text-gray-400"
                    >
                        <div class="flex items-center justify-center gap-2">
                            <svg
                                class="animate-spin w-4 h-4"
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
                                    d="M4 12a8 8 0 018-8v8z"
                                />
                            </svg>
                            Memuat data...
                        </div>
                    </td>
                </tr>

                <!-- Empty state -->
                <tr v-else-if="!rows.length">
                    <td
                        :colspan="columns.length"
                        class="px-4 py-12 text-center text-gray-400"
                    >
                        {{ emptyMessage }}
                    </td>
                </tr>

                <!-- Data rows — gunakan slot agar flexible -->
                <slot v-else />
            </tbody>
        </table>
    </div>
</template>
