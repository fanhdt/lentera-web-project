<script setup>
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import { useLabServices } from "@/Composables/useLabServices";
import AppCard from "@/Components/Common/AppCard.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppSearchInput from "@/Components/Common/AppSearchInput.vue";

const props = defineProps({
    lab: { type: Object, required: true },
    services: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

// Services composable
const servicesRef = computed(() => props.services);
const { search, filter, deleting, filteredServices, confirmDelete } =
    useLabServices(servicesRef);

// Modal state untuk add/edit service (opsional: bisa juga Inertia modal)
const serviceModalOpen = ref(false);
const editingService = ref(null);

function openAddService() {
    editingService.value = null;
    serviceModalOpen.value = true;
}

function openEditService(service) {
    editingService.value = service;
    serviceModalOpen.value = true;
}

// Status lab info helper
function labStatusClass(active) {
    return active
        ? "bg-green-50 text-green-700 ring-1 ring-green-200"
        : "bg-gray-100 text-gray-500 ring-1 ring-gray-200";
}
</script>

<template>
    <div class="space-y-6">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-1.5 text-xs text-gray-500">
            <Link
                :href="route('labs.index')"
                class="hover:text-indigo-600 transition-colors"
                >Labs</Link
            >
            <svg
                class="w-3.5 h-3.5 text-gray-300"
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
            <span class="text-gray-700 font-medium truncate max-w-[200px]">{{
                lab.name
            }}</span>
        </nav>

        <!-- Lab Info Card -->
        <AppCard>
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <!-- Icon -->
                <div
                    class="flex-shrink-0 w-14 h-14 rounded-2xl bg-indigo-50 flex items-center justify-center ring-1 ring-indigo-200"
                >
                    <svg
                        class="w-7 h-7 text-indigo-600"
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

                <!-- Lab info -->
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-start gap-2 mb-1">
                        <h1 class="text-xl font-bold text-gray-800">
                            {{ lab.name }}
                        </h1>
                        <span
                            :class="[
                                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
                                labStatusClass(lab.is_active),
                            ]"
                        >
                            {{ lab.is_active ? "Aktif" : "Nonaktif" }}
                        </span>
                    </div>

                    <p
                        v-if="lab.description"
                        class="text-sm text-gray-500 mb-3"
                    >
                        {{ lab.description }}
                    </p>

                    <!-- Meta grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-3">
                        <div v-if="lab.city" class="text-xs">
                            <span
                                class="text-gray-400 uppercase tracking-wide font-medium"
                                >Kota</span
                            >
                            <p class="text-gray-700 font-medium mt-0.5">
                                {{ lab.city }}
                            </p>
                        </div>
                        <div v-if="lab.phone" class="text-xs">
                            <span
                                class="text-gray-400 uppercase tracking-wide font-medium"
                                >Telepon</span
                            >
                            <p class="text-gray-700 font-medium mt-0.5">
                                {{ lab.phone }}
                            </p>
                        </div>
                        <div v-if="lab.email" class="text-xs">
                            <span
                                class="text-gray-400 uppercase tracking-wide font-medium"
                                >Email</span
                            >
                            <p class="text-gray-700 font-medium mt-0.5">
                                {{ lab.email }}
                            </p>
                        </div>
                        <div class="text-xs">
                            <span
                                class="text-gray-400 uppercase tracking-wide font-medium"
                                >Total Layanan</span
                            >
                            <p class="text-gray-700 font-medium mt-0.5">
                                {{ services.length }} layanan
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Actions (edit lab) -->
                <div v-if="canManage" class="flex-shrink-0 flex gap-2">
                    <AppButton
                        :href="route('labs.edit', lab.id)"
                        variant="secondary"
                        size="sm"
                    >
                        Edit Lab
                    </AppButton>
                </div>
            </div>
        </AppCard>

        <!-- Services Section -->
        <div>
            <!-- Services header -->
            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4"
            >
                <div>
                    <h2 class="text-base font-semibold text-gray-800">
                        Layanan Lab
                    </h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        {{ filteredServices.length }} dari
                        {{ services.length }} layanan ditampilkan
                    </p>
                </div>
                <AppButton
                    v-if="canManage"
                    color="indigo"
                    size="sm"
                    @click="openAddService"
                >
                    + Tambah Layanan
                </AppButton>
            </div>

            <!-- Search + filter bar -->
            <div class="flex flex-col sm:flex-row gap-3 mb-4">
                <div class="flex-1 max-w-xs">
                    <AppSearchInput
                        v-model="search"
                        placeholder="Cari nama atau deskripsi layanan..."
                    />
                </div>

                <!-- Status filter tabs -->
                <div class="flex gap-1 bg-gray-100 rounded-lg p-1 self-start">
                    <button
                        v-for="opt in [
                            { label: 'Semua', value: 'all' },
                            { label: 'Aktif', value: 'active' },
                            { label: 'Nonaktif', value: 'inactive' },
                        ]"
                        :key="opt.value"
                        :class="[
                            'px-3 py-1.5 rounded-md text-xs font-medium transition-colors',
                            filter === opt.value
                                ? 'bg-white text-gray-800 shadow-sm'
                                : 'text-gray-500 hover:text-gray-700',
                        ]"
                        @click="filter = opt.value"
                    >
                        {{ opt.label }}
                    </button>
                </div>
            </div>

            <!-- Table component -->
            <LabServiceTable
                :services="filteredServices"
                :deleting="deleting"
                :can-manage="canManage"
                @edit="openEditService"
                @delete="confirmDelete"
            />
        </div>
    </div>

    <!-- Service Modal (slot untuk konten form, bisa ganti dengan komponen modal khusus) -->
    <Teleport to="body">
        <Transition name="modal">
            <div
                v-if="serviceModalOpen"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-4"
            >
                <div
                    class="absolute inset-0 bg-black/40"
                    @click="serviceModalOpen = false"
                />
                <div
                    class="relative w-full max-w-lg bg-white rounded-2xl shadow-2xl p-6"
                >
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-semibold text-gray-800">
                            {{
                                editingService
                                    ? "Edit Layanan"
                                    : "Tambah Layanan Baru"
                            }}
                        </h3>
                        <button
                            class="p-1 rounded-lg text-gray-400 hover:bg-gray-100"
                            @click="serviceModalOpen = false"
                        >
                            <svg
                                class="w-5 h-5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <!-- Slot untuk form content -->
                    <slot
                        name="service-form"
                        :service="editingService"
                        :lab="lab"
                    >
                        <!-- Default: arahkan ke Inertia route form -->
                        <p class="text-sm text-gray-500 text-center py-4">
                            Form layanan (isi dengan komponen ServiceForm.vue)
                        </p>
                        <div class="flex justify-end gap-2 mt-4">
                            <AppButton
                                variant="secondary"
                                @click="serviceModalOpen = false"
                                >Batal</AppButton
                            >
                            <Link
                                :href="
                                    editingService
                                        ? route('labs.services.edit', [
                                              lab.id,
                                              editingService.id,
                                          ])
                                        : route('labs.services.create', lab.id)
                                "
                            >
                                <AppButton color="indigo">
                                    {{ editingService ? "Edit" : "Tambah" }}
                                </AppButton>
                            </Link>
                        </div>
                    </slot>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.2s;
}
.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}
.modal-enter-active .relative,
.modal-leave-active .relative {
    transition: transform 0.2s;
}
.modal-enter-from .relative {
    transform: translateY(16px);
}
</style>
