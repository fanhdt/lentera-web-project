<script setup>
import { ref, computed } from "vue";
import { router, Link, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

const props = defineProps({ lab: Object, order: Object });

const STATUS_CONFIG = {
    pending: {
        label: "Pending",
        color: "#6b7280",
        bg: "rgba(156,163,175,.12)",
    },
    paid: { label: "Dibayar", color: "#2563eb", bg: "rgba(59,130,246,.12)" },
    checked_in: {
        label: "Check-in",
        color: "#92400e",
        bg: "rgba(245,169,29,.12)",
    },
    shooting: {
        label: "Sesi Foto",
        color: "#7c3aed",
        bg: "rgba(168,85,247,.12)",
    },
    uploading: {
        label: "Upload",
        color: "#d97706",
        bg: "rgba(245,158,11,.12)",
    },
    selecting: {
        label: "Pilih Foto",
        color: "#059669",
        bg: "rgba(16,185,129,.12)",
    },
    editing: { label: "Editing", color: "#4338ca", bg: "rgba(99,102,241,.12)" },
    completed: {
        label: "Selesai",
        color: "#16a34a",
        bg: "rgba(34,197,94,.12)",
    },
    cancelled: {
        label: "Dibatalkan",
        color: "#dc2626",
        bg: "rgba(239,68,68,.12)",
    },
};
const getStatus = (k) =>
    STATUS_CONFIG[k] ?? { label: k, color: "#6b7280", bg: "#f3f4f6" };

// Upload raw photos
const photoFiles = ref([]);
const uploadLoading = ref(false);
const uploadInput = ref(null);

function handlePhotoSelect(e) {
    photoFiles.value = Array.from(e.target.files ?? []);
}

function uploadPhotos() {
    if (!photoFiles.value.length) return;
    uploadLoading.value = true;
    const fd = new FormData();
    photoFiles.value.forEach((f, i) => fd.append(`photos[${i}]`, f));
    router.post(
        route("lab-admin.jasa-orders.upload-photos", {
            lab: props.lab.id,
            jasaOrder: props.order.id,
        }),
        fd,
        {
            forceFormData: true,
            onSuccess: () => {
                photoFiles.value = [];
                if (uploadInput.value) uploadInput.value.value = "";
            },
            onFinish: () => {
                uploadLoading.value = false;
            },
        },
    );
}

// Start shooting
function startShooting() {
    router.patch(
        route("lab-admin.jasa-orders.start-shooting", {
            lab: props.lab.id,
            jasaOrder: props.order.id,
        }),
    );
}

// Complete
function completeOrder() {
    if (!confirm("Tandai order ini selesai?")) return;
    router.patch(
        route("lab-admin.jasa-orders.complete", {
            lab: props.lab.id,
            jasaOrder: props.order.id,
        }),
    );
}

// Upload final per foto
const finalLoading = ref({});
function uploadFinal(photoId, file) {
    if (!file) return;
    finalLoading.value[photoId] = true;
    const fd = new FormData();
    fd.append("final", file);
    router.post(
        route("lab-admin.jasa-orders.upload-final", {
            lab: props.lab.id,
            jasaOrder: props.order.id,
            photoId,
        }),
        fd,
        {
            forceFormData: true,
            onFinish: () => {
                finalLoading.value[photoId] = false;
            },
        },
    );
}

// Lightbox
const lightbox = ref(null);
function openLightbox(url) {
    lightbox.value = url;
}
function closeLightbox() {
    lightbox.value = null;
}

const selectedPhotos = computed(() =>
    props.order.photos.filter((p) => p.is_selected),
);
const rawPhotos = computed(() =>
    props.order.photos.filter((p) => !p.is_selected),
);
</script>

<template>
    <AppLayout :title="`Order ${order.order_code}`">
        <div class="space-y-5 pb-8">
            <!-- Back -->
            <Link
                :href="route('lab-admin.jasa-orders.index', lab.id)"
                class="inline-flex items-center gap-1.5 text-sm text-gray-500 hover:text-[#F5A91D] transition"
            >
                ← Kembali ke Daftar
            </Link>

            <!-- Header Card -->
            <div class="bg-white rounded-2xl p-5 border border-gray-100">
                <div
                    class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4"
                >
                    <div>
                        <div class="flex items-center gap-3 mb-2">
                            <h1
                                class="text-lg font-bold"
                                style="color: #060606"
                            >
                                {{ order.order_code }}
                            </h1>
                            <span
                                class="px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                :style="`background:${getStatus(order.status).bg};color:${getStatus(order.status).color}`"
                            >
                                {{ getStatus(order.status).label }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600">
                            {{ order.user?.name }} · {{ order.user?.email }}
                        </p>
                        <div
                            class="flex flex-wrap gap-4 mt-3 text-xs text-gray-500"
                        >
                            <span v-if="order.checked_in_at"
                                >✅ Check-in: {{ order.checked_in_at }}</span
                            >
                            <span v-if="order.shooting_at"
                                >📷 Sesi: {{ order.shooting_at }}</span
                            >
                            <span v-if="order.completed_at"
                                >🏁 Selesai: {{ order.completed_at }}</span
                            >
                            <span
                                v-if="order.files_delete_at"
                                :class="
                                    order.is_files_expired
                                        ? 'text-red-500'
                                        : 'text-amber-600'
                                "
                            >
                                🗑 Hapus: {{ order.files_delete_at }}
                            </span>
                        </div>
                    </div>
                    <!-- Stats -->
                    <div class="flex gap-4 shrink-0">
                        <div class="text-center">
                            <p
                                class="text-2xl font-bold"
                                style="color: #060606"
                            >
                                {{ order.photo_count ?? order.photos.length }}
                            </p>
                            <p class="text-xs text-gray-400">Total Foto</p>
                        </div>
                        <div class="text-center">
                            <p
                                class="text-2xl font-bold"
                                style="color: #f5a91d"
                            >
                                {{ order.selected_count }}
                            </p>
                            <p class="text-xs text-gray-400">Dipilih</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-gray-400">
                                {{ order.select_limit }}
                            </p>
                            <p class="text-xs text-gray-400">Kuota</p>
                        </div>
                    </div>
                </div>

                <!-- QR Token -->
                <div
                    v-if="order.qr_token"
                    class="mt-4 pt-4 border-t border-gray-50 flex items-center gap-3"
                >
                    <div
                        class="p-2 rounded-xl"
                        style="background: rgba(245, 169, 29, 0.08)"
                    >
                        <svg
                            class="w-4 h-4"
                            style="color: #f5a91d"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"
                            />
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400">
                            QR Token (untuk check-in)
                        </p>
                        <p
                            class="text-sm font-mono font-semibold text-gray-700"
                        >
                            {{ order.qr_token }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap gap-2">
                <button
                    v-if="order.status === 'checked_in'"
                    @click="startShooting"
                    class="px-4 py-2.5 text-sm font-bold rounded-xl transition hover:opacity-90"
                    style="background: #7c3aed; color: white"
                >
                    📷 Mulai Sesi Foto
                </button>

                <div
                    v-if="['shooting', 'uploading'].includes(order.status)"
                    class="flex items-center gap-2"
                >
                    <label
                        class="px-4 py-2.5 text-sm font-bold rounded-xl cursor-pointer transition hover:opacity-90"
                        style="background: #f5a91d; color: #060606"
                    >
                        📤 Upload Foto Raw
                        <input
                            ref="uploadInput"
                            type="file"
                            multiple
                            accept="image/*"
                            class="hidden"
                            @change="handlePhotoSelect"
                        />
                    </label>
                    <span v-if="photoFiles.length" class="text-xs text-gray-500"
                        >{{ photoFiles.length }} file dipilih</span
                    >
                    <button
                        v-if="photoFiles.length"
                        :disabled="uploadLoading"
                        @click="uploadPhotos"
                        class="px-4 py-2.5 text-sm font-bold rounded-xl transition disabled:opacity-50"
                        style="background: #060606; color: white"
                    >
                        {{ uploadLoading ? "Uploading..." : "Kirim" }}
                    </button>
                </div>

                <button
                    v-if="order.status === 'editing'"
                    @click="completeOrder"
                    class="px-4 py-2.5 text-sm font-bold rounded-xl transition hover:opacity-90"
                    style="background: #16a34a; color: white"
                >
                    ✅ Tandai Selesai
                </button>
            </div>

            <!-- Foto yang Dipilih (untuk editing) -->
            <div
                v-if="selectedPhotos.length > 0"
                class="bg-white rounded-2xl p-5 border border-gray-100"
            >
                <h2 class="text-sm font-bold mb-4" style="color: #060606">
                    Foto Dipilih User ({{ selectedPhotos.length }}/{{
                        order.select_limit
                    }})
                </h2>
                <div
                    class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3"
                >
                    <div
                        v-for="photo in selectedPhotos"
                        :key="photo.id"
                        class="relative group rounded-xl overflow-hidden border-2 border-[#F5A91D] bg-gray-100 aspect-square"
                    >
                        <img
                            v-if="photo.thumbnail_url || photo.url"
                            :src="photo.thumbnail_url || photo.url"
                            class="w-full h-full object-cover cursor-pointer"
                            @click="openLightbox(photo.url)"
                        />
                        <div
                            v-else
                            class="w-full h-full flex items-center justify-center text-gray-300 text-xs"
                        >
                            No Image
                        </div>

                        <!-- Status badge -->
                        <div class="absolute top-1.5 left-1.5">
                            <span
                                class="text-[9px] font-bold px-1.5 py-0.5 rounded"
                                :class="
                                    photo.status === 'final'
                                        ? 'bg-green-500 text-white'
                                        : 'bg-amber-500 text-white'
                                "
                            >
                                {{
                                    photo.status === "final"
                                        ? "Final ✓"
                                        : "Menunggu Edit"
                                }}
                            </span>
                        </div>

                        <!-- Upload final button (editing mode) -->
                        <label
                            v-if="
                                order.status === 'editing' &&
                                photo.status !== 'final'
                            "
                            class="absolute inset-0 flex items-center justify-center bg-black/50 opacity-0 group-hover:opacity-100 transition cursor-pointer"
                        >
                            <div class="text-center">
                                <div
                                    v-if="finalLoading[photo.id]"
                                    class="text-white text-xs"
                                >
                                    Uploading...
                                </div>
                                <div v-else class="text-white text-xs">
                                    📤 Upload Final
                                </div>
                            </div>
                            <input
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="
                                    (e) =>
                                        uploadFinal(photo.id, e.target.files[0])
                                "
                            />
                        </label>

                        <!-- Comments indicator -->
                        <div
                            v-if="photo.comments?.length"
                            class="absolute bottom-1.5 right-1.5"
                        >
                            <span
                                class="bg-black/60 text-white text-[9px] px-1.5 py-0.5 rounded"
                            >
                                💬 {{ photo.comments.length }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Comments section -->
                <div
                    v-for="photo in selectedPhotos.filter(
                        (p) => p.comments?.length,
                    )"
                    :key="`comments-${photo.id}`"
                    class="mt-4 p-3 rounded-xl bg-gray-50 border border-gray-100"
                >
                    <p class="text-xs font-semibold text-gray-600 mb-2">
                        Komentar untuk foto #{{ photo.sort_order }}:
                    </p>
                    <div class="space-y-2">
                        <div
                            v-for="c in photo.comments"
                            :key="c.id"
                            class="flex gap-2"
                        >
                            <div
                                class="w-5 h-5 rounded-full bg-amber-100 flex items-center justify-center text-[10px] font-bold text-amber-700 shrink-0"
                            >
                                {{ c.user.name[0] }}
                            </div>
                            <div>
                                <p class="text-xs font-semibold text-gray-700">
                                    {{ c.user.name }}
                                </p>
                                <p class="text-xs text-gray-600">
                                    {{ c.comment_text }}
                                </p>
                                <p class="text-[10px] text-gray-400">
                                    {{ c.created_at }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Semua Foto Raw -->
            <div
                v-if="order.photos.length > 0"
                class="bg-white rounded-2xl p-5 border border-gray-100"
            >
                <h2 class="text-sm font-bold mb-4" style="color: #060606">
                    Semua Foto ({{ order.photos.length }})
                </h2>
                <div
                    class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-2"
                >
                    <div
                        v-for="photo in order.photos"
                        :key="photo.id"
                        class="relative group rounded-lg overflow-hidden bg-gray-100 aspect-square cursor-pointer"
                        :class="
                            photo.is_selected ? 'ring-2 ring-[#F5A91D]' : ''
                        "
                        @click="openLightbox(photo.url)"
                    >
                        <img
                            v-if="photo.thumbnail_url || photo.url"
                            :src="photo.thumbnail_url || photo.url"
                            class="w-full h-full object-cover"
                        />
                        <div
                            v-else
                            class="w-full h-full flex items-center justify-center text-gray-300 text-[10px]"
                        >
                            No Img
                        </div>
                        <div
                            v-if="photo.is_selected"
                            class="absolute top-0.5 right-0.5"
                        >
                            <span
                                class="w-4 h-4 rounded-full bg-[#F5A91D] flex items-center justify-center text-[8px] font-bold"
                                >✓</span
                            >
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Lightbox -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="lightbox"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 backdrop-blur-sm"
                    @click.self="closeLightbox"
                >
                    <button
                        class="absolute top-4 right-4 text-white/70 hover:text-white"
                        @click="closeLightbox"
                    >
                        <svg
                            class="w-8 h-8"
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
                    <img
                        :src="lightbox"
                        class="max-h-[90vh] max-w-[90vw] object-contain rounded-xl"
                    />
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
