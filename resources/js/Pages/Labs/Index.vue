<script setup>
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AppCard from "@/Components/Common/AppCard.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppSearchInput from "@/Components/Common/AppSearchInput.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";

const props = defineProps({
    labs: { type: Object, required: true }, // paginated response dari Laravel
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters?.search ?? "");

// Debounced server-side search (Inertia visit)
let searchTimer = null;
function onSearch(val) {
    search.value = val;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            route("labs.index"),
            { search: val },
            {
                preserveState: true,
                replace: true,
            },
        );
    }, 350);
}

function statusClass(active) {
    return active
        ? "bg-green-50 text-green-700 ring-1 ring-green-200"
        : "bg-gray-100 text-gray-500 ring-1 ring-gray-200";
}
</script>

<template>
    <div class="space-y-5">
        <!-- Header -->
        <div
            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
            <div>
                <h2 class="text-lg font-semibold text-gray-800">
                    Laboratorium
                </h2>
                <p class="text-sm text-gray-500">
                    Kelola semua laboratorium yang terdaftar
                </p>
            </div>
            <AppButton :href="route('labs.create')" color="indigo">
                + Tambah Lab
            </AppButton>
        </div>

        <!-- Search + filter bar -->
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 max-w-sm">
                <AppSearchInput
                    :model-value="search"
                    placeholder="Cari nama atau kota lab..."
                    @update:modelValue="onSearch"
                />
            </div>
        </div>

        <!-- Card grid -->
        <div
            v-if="labs.data?.length"
            class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4"
        >
            <Link
                v-for="lab in labs.data"
                :key="lab.id"
                :href="route('labs.show', lab.id)"
                class="group block rounded-xl bg-white shadow-sm ring-1 ring-gray-100 hover:shadow-md hover:ring-indigo-200 transition-all duration-200 overflow-hidden"
            >
                <!-- Header gradient strip -->
                <div
                    class="h-2 bg-gradient-to-r from-indigo-500 to-indigo-400"
                />

                <div class="p-5">
                    <!-- Name + status -->
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <h3
                            class="text-sm font-semibold text-gray-800 group-hover:text-indigo-700 transition-colors line-clamp-2"
                        >
                            {{ lab.name }}
                        </h3>
                        <span
                            :class="[
                                'flex-shrink-0 inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                statusClass(lab.is_active),
                            ]"
                        >
                            {{ lab.is_active ? "Aktif" : "Nonaktif" }}
                        </span>
                    </div>

                    <!-- Meta -->
                    <div class="space-y-1.5 text-xs text-gray-500">
                        <div v-if="lab.city" class="flex items-center gap-1.5">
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
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                />
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                />
                            </svg>
                            {{ lab.city }}
                        </div>
                        <div class="flex items-center gap-1.5">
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
                                    d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"
                                />
                            </svg>
                            {{ lab.services_count ?? 0 }} layanan
                        </div>
                    </div>

                    <!-- Footer arrow hint -->
                    <div
                        class="mt-4 flex items-center justify-end text-xs text-indigo-500 font-medium gap-0.5 opacity-0 group-hover:opacity-100 transition-opacity"
                    >
                        Lihat detail
                        <svg
                            class="w-3.5 h-3.5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 5l7 7-7 7"
                            />
                        </svg>
                    </div>
                </div>
            </Link>
        </div>

        <!-- Empty state -->
        <div
            v-else
            class="flex flex-col items-center justify-center py-20 text-center"
        >
            <div
                class="w-14 h-14 rounded-full bg-gray-100 flex items-center justify-center mb-3"
            >
                <svg
                    class="w-7 h-7 text-gray-400"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.5"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                    />
                </svg>
            </div>
            <p class="text-sm font-medium text-gray-600">
                Tidak ada lab ditemukan
            </p>
            <p class="text-xs text-gray-400 mt-1">
                Coba gunakan kata kunci lain atau tambah lab baru
            </p>
        </div>

        <!-- Pagination -->
        <AppPagination
            v-if="labs.last_page > 1"
            :links="labs.links"
            class="mt-4"
        />
    </div>
</template>
