<script setup>
import { ref, computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    labs: { type: Array, default: () => [] },
});

const search = ref("");

const filtered = computed(() =>
    props.labs.filter(
        (l) =>
            l.name.toLowerCase().includes(search.value.toLowerCase()) ||
            (l.description ?? "")
                .toLowerCase()
                .includes(search.value.toLowerCase()),
    ),
);
</script>

<template>
    <AppLayout title="Jelajahi Lab">
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <div class="flex-1">
                    <h1 class="text-xl font-bold" style="color: #060606">
                        Jelajahi Laboratorium
                    </h1>
                    <p class="text-sm text-gray-400 mt-0.5">
                        Temukan lab yang sesuai kebutuhanmu.
                    </p>
                </div>

                <!-- Search -->
                <div class="relative sm:w-64">
                    <svg
                        class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                        />
                    </svg>
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari laboratorium..."
                        class="w-full pl-9 pr-4 py-2.5 text-sm rounded-xl border border-gray-200 bg-white text-gray-700 placeholder-gray-400 focus:outline-none transition"
                        style="--tw-ring-color: #f5a91d"
                        @focus="$event.target.style.borderColor = '#F5A91D'"
                        @blur="$event.target.style.borderColor = ''"
                    />
                </div>
            </div>

            <!-- Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                <Link
                    v-for="lab in filtered"
                    :key="lab.id"
                    :href="route('labs.show', lab.id)"
                    class="group bg-white rounded-2xl overflow-hidden transition-all duration-200 hover:-translate-y-0.5"
                    style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
                    :style-hover="'box-shadow: 0 8px 24px rgba(0,0,0,0.10);'"
                >
                    <!-- Image / placeholder -->
                    <div
                        class="aspect-video w-full relative overflow-hidden bg-gray-50"
                    >
                        <img
                            v-if="lab.image"
                            :src="`/storage/${lab.image}`"
                            :alt="lab.name"
                            class="absolute inset-0 w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                        />
                        <div
                            v-else
                            class="absolute inset-0 flex items-center justify-center transition-transform duration-500 group-hover:scale-105"
                            style="
                                background: linear-gradient(
                                    135deg,
                                    #060606 0%,
                                    #1a1a1a 100%
                                );
                            "
                        >
                            <svg
                                class="w-10 h-10 opacity-20"
                                style="color: #f5a91d"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"
                                />
                            </svg>
                            <!-- Decorative name initial -->
                            <span
                                class="absolute text-4xl font-black opacity-10"
                                style="color: #f5a91d"
                                >{{ lab.name.charAt(0) }}</span
                            >
                        </div>

                        <!-- Verified badge overlay -->
                        <div class="absolute top-3 left-3">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold backdrop-blur-sm"
                                style="
                                    background-color: rgba(245, 169, 29, 0.9);
                                    color: #060606;
                                "
                            >
                                <svg
                                    class="w-2.5 h-2.5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="3"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 12l2 2 4-4"
                                    />
                                </svg>
                                Terverifikasi
                            </span>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-4">
                        <h2
                            class="font-bold text-base mb-1.5 transition-colors group-hover:text-[#F5A91D]"
                            style="color: #060606"
                        >
                            {{ lab.name }}
                        </h2>
                        <p
                            class="text-sm text-gray-400 line-clamp-2 mb-3 leading-relaxed"
                        >
                            {{
                                lab.description ??
                                "Laboratorium riset dan layanan teknologi."
                            }}
                        </p>

                        <div class="flex items-center justify-between">
                            <div
                                class="flex items-center gap-1.5 text-xs text-gray-400"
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
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                    />
                                </svg>
                                Layanan tersedia
                            </div>
                            <span
                                class="text-xs font-medium transition-colors group-hover:text-[#F5A91D] text-gray-400"
                            >
                                Lihat jadwal →
                            </span>
                        </div>
                    </div>
                </Link>

                <!-- Empty state -->
                <div
                    v-if="filtered.length === 0"
                    class="col-span-full flex flex-col items-center justify-center py-20 bg-white rounded-2xl"
                    style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
                >
                    <div
                        class="w-14 h-14 rounded-2xl flex items-center justify-center mb-4"
                        style="background-color: rgba(245, 169, 29, 0.1)"
                    >
                        <svg
                            class="w-7 h-7"
                            style="color: #f5a91d"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"
                            />
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-gray-600">
                        Tidak ada lab ditemukan
                    </p>
                    <p class="text-xs text-gray-400 mt-1">
                        Coba ubah kata pencarian
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
