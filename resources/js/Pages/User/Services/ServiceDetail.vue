<script setup>
import { ref, computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { router, Link } from "@inertiajs/vue3";

const props = defineProps({
    lab: Object,
    service: Object,
});

const IMAGE_FALLBACK =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='800' height='400' viewBox='0 0 800 400'%3E%3Crect width='800' height='400' fill='%23F3F4F6'/%3E%3Cpath d='M320 240l80-100 60 72 40-48 80 76H320z' fill='%23D1D5DB'/%3E%3Ccircle cx='480' cy='170' r='32' fill='%23D1D5DB'/%3E%3C/svg%3E";

function formatImageUrl(path) {
    if (!path) return null;
    if (path.startsWith("http")) return path;
    if (path.startsWith("/storage")) return path;
    return "/storage/" + path;
}

const mainImage = computed(
    () =>
        props.service.image_url_formatted ??
        formatImageUrl(props.service.image),
);

const activePhoto = ref(mainImage.value);

const allPhotos = computed(() => {
    const gallery = Array.isArray(props.service.gallery)
        ? props.service.gallery
        : [];
    const photos = [
        mainImage.value,
        ...gallery.map((img) => formatImageUrl(img)),
    ];
    return photos.filter(Boolean);
});

const isRental = computed(() => props.service.type === "sewa");
const isService = computed(() => props.service.type === "jasa");
const isExternal = computed(() => !!props.service.external_link);

const quantity = ref(1);
const startDate = ref("");
const endDate = ref("");
const notes = ref("");
const loading = ref(false);

const rentalDays = computed(() => {
    if (!startDate.value || !endDate.value) return 0;
    const ms = new Date(endDate.value) - new Date(startDate.value);
    return Math.max(0, Math.ceil(ms / (1000 * 60 * 60 * 24)));
});

function fmt(number) {
    if (!number && number !== 0) return "Custom";
    return "Rp " + Number(number).toLocaleString("id-ID");
}

const displayPrice = computed(() => {
    if (isRental.value) {
        return props.service.price_per_day
            ? fmt(props.service.price_per_day) + " / hari"
            : "Hubungi kami";
    }
    return props.service.price
        ? fmt(props.service.price)
        : "Custom / Hubungi kami";
});

const totalPrice = computed(() => {
    if (isRental.value && props.service.price_per_day && rentalDays.value > 0) {
        return fmt(Number(props.service.price_per_day) * rentalDays.value);
    }
    if (isService.value && props.service.price) {
        return fmt(Number(props.service.price) * quantity.value);
    }
    return null;
});

const canOrder = computed(() => {
    if (isRental.value)
        return startDate.value && endDate.value && rentalDays.value > 0;
    return true;
});

function order() {
    if (!canOrder.value) return;
    loading.value = true;
    const payload = { notes: notes.value };
    if (isRental.value) {
        payload.items = [
            {
                lab_service_id: props.service.id,
                quantity: rentalDays.value,
                start_date: startDate.value,
                end_date: endDate.value,
            },
        ];
    } else {
        payload.items = [
            {
                lab_service_id: props.service.id,
                quantity: quantity.value,
            },
        ];
    }
    router.post(route("labs.orders.store", props.lab.id), payload, {
        onFinish: () => (loading.value = false),
    });
}

const today = new Date().toISOString().split("T")[0];
</script>

<template>
    <AppLayout :title="`${service.name} — ${lab.name}`">
        <div class="max-w-4xl mx-auto py-8 px-4 space-y-8">
            <!-- Breadcrumb -->
            <div class="flex items-center gap-2 text-sm text-gray-400">
                <Link
                    :href="route('labs.services.index', lab.id)"
                    class="hover:text-gray-700 transition"
                >
                    ← Kembali ke Layanan
                </Link>
                <span>/</span>
                <span class="text-gray-600 font-medium truncate">{{
                    service.name
                }}</span>
            </div>

            <!-- Grid utama: foto + form order -->
            <div class="grid md:grid-cols-5 gap-8">
                <!-- Kiri: Foto -->
                <div class="md:col-span-3 space-y-3">
                    <div
                        class="rounded-2xl overflow-hidden bg-gray-100 aspect-video"
                    >
                        <img
                            :src="activePhoto ?? IMAGE_FALLBACK"
                            :alt="service.name"
                            class="w-full h-full object-cover"
                            @error="$event.target.src = IMAGE_FALLBACK"
                        />
                    </div>
                    <div
                        v-if="allPhotos.length > 1"
                        class="flex gap-2 overflow-x-auto pb-1"
                    >
                        <button
                            v-for="(photo, i) in allPhotos"
                            :key="i"
                            class="shrink-0 w-20 h-16 rounded-xl overflow-hidden border-2 transition"
                            :class="
                                activePhoto === photo
                                    ? 'border-amber-500'
                                    : 'border-transparent hover:border-gray-300'
                            "
                            @click="activePhoto = photo"
                        >
                            <img
                                :src="photo"
                                class="w-full h-full object-cover"
                                @error="$event.target.src = IMAGE_FALLBACK"
                            />
                        </button>
                    </div>
                </div>

                <!-- Kanan: Info & Order -->
                <div class="md:col-span-2 flex flex-col gap-5">
                    <div>
                        <span
                            class="inline-block text-xs font-semibold px-2.5 py-1 rounded-full mb-2"
                            :class="
                                isRental
                                    ? 'bg-blue-100 text-blue-700'
                                    : 'bg-amber-100 text-amber-700'
                            "
                        >
                            {{ isRental ? "Sewa / Rental" : "Layanan Jasa" }}
                        </span>
                        <h1
                            class="text-2xl font-bold text-gray-900 leading-snug"
                        >
                            {{ service.name }}
                        </h1>
                        <p class="text-2xl font-bold text-amber-600 mt-2">
                            {{ displayPrice }}
                        </p>
                    </div>

                    <!-- Link Eksternal -->
                    <a
                        v-if="isExternal"
                        :href="service.external_link"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center justify-center gap-2 w-full py-3 rounded-2xl text-sm font-semibold bg-teal-500 text-white hover:bg-teal-600 transition"
                    >
                        Pesanan via Link Eksternal
                    </a>

                    <!-- Form order internal -->
                    <template v-else>
                        <div class="space-y-3">
                            <template v-if="isRental">
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label
                                            class="text-xs text-gray-500 mb-1 block"
                                            >Tanggal Mulai</label
                                        >
                                        <input
                                            v-model="startDate"
                                            type="date"
                                            :min="today"
                                            class="w-full text-sm border border-gray-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-400"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            class="text-xs text-gray-500 mb-1 block"
                                            >Tanggal Selesai</label
                                        >
                                        <input
                                            v-model="endDate"
                                            type="date"
                                            :min="startDate || today"
                                            class="w-full text-sm border border-gray-200 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-400"
                                        />
                                    </div>
                                </div>
                                <div
                                    v-if="rentalDays > 0"
                                    class="flex items-center justify-between text-sm bg-amber-50 border border-amber-100 rounded-xl px-3 py-2"
                                >
                                    <span class="text-amber-700"
                                        >{{ rentalDays }} hari sewa</span
                                    >
                                    <span
                                        v-if="totalPrice"
                                        class="font-bold text-amber-800"
                                        >{{ totalPrice }}</span
                                    >
                                </div>
                            </template>

                            <template v-else>
                                <div>
                                    <label
                                        class="text-xs text-gray-500 mb-1.5 block"
                                        >Jumlah</label
                                    >
                                    <div
                                        class="flex items-center border border-gray-200 rounded-xl overflow-hidden w-fit"
                                    >
                                        <button
                                            class="w-9 h-9 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-lg transition"
                                            @click="
                                                quantity = Math.max(
                                                    1,
                                                    quantity - 1,
                                                )
                                            "
                                        >
                                            −
                                        </button>
                                        <span
                                            class="w-10 text-center text-sm font-semibold text-gray-800"
                                            >{{ quantity }}</span
                                        >
                                        <button
                                            class="w-9 h-9 flex items-center justify-center bg-gray-50 hover:bg-gray-100 text-gray-700 font-bold text-lg transition"
                                            :disabled="
                                                service.stock !== null &&
                                                quantity >= service.stock
                                            "
                                            @click="quantity++"
                                        >
                                            +
                                        </button>
                                    </div>
                                </div>
                                <div v-if="totalPrice" class="text-right">
                                    <span class="text-xs text-gray-400"
                                        >Total</span
                                    >
                                    <p class="text-xl font-bold text-gray-900">
                                        {{ totalPrice }}
                                    </p>
                                </div>
                            </template>

                            <textarea
                                v-model="notes"
                                placeholder="Catatan tambahan (opsional)"
                                rows="2"
                                class="w-full text-sm border border-gray-200 rounded-xl p-2.5 resize-none focus:outline-none focus:ring-2 focus:ring-amber-400"
                            />

                            <AppButton
                                variant="primary"
                                class="w-full"
                                :loading="loading"
                                :disabled="!canOrder"
                                @click="order"
                            >
                                Pesan Sekarang
                            </AppButton>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Deskripsi -->
            <div
                v-if="service.description"
                class="bg-white rounded-2xl border border-gray-100 p-6"
            >
                <h2
                    class="text-lg font-bold text-gray-800 mb-3 flex items-center gap-2"
                >
                    Tentang Layanan
                </h2>
                <div
                    class="prose prose-sm max-w-none text-gray-600 whitespace-pre-line leading-relaxed"
                >
                    {{ service.description }}
                </div>
            </div>

            <!-- Spesifikasi & Detail Layanan (Dinamis & Muncul Sesuai Data Yang Ada) -->
            <div
                v-if="
                    service.duration ||
                    service.session_count ||
                    (service.equipment && service.equipment.length > 0) ||
                    service.notes
                "
                class="bg-white rounded-2xl border border-gray-100 p-6 space-y-4"
            >
                <h2
                    class="text-lg font-bold text-gray-800 flex items-center gap-2"
                >
                    Spesifikasi &amp; Detail Fasilitas
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div
                        v-if="service.duration"
                        class="bg-gray-50 rounded-xl p-4 border border-gray-100"
                    >
                        <p class="text-xs text-gray-400 font-medium mb-1">
                            Durasi
                        </p>
                        <p class="text-sm font-semibold text-gray-800">
                            {{ service.duration }}
                        </p>
                    </div>
                    <div
                        v-if="service.session_count"
                        class="bg-gray-50 rounded-xl p-4 border border-gray-100"
                    >
                        <p class="text-xs text-gray-400 font-medium mb-1">
                            Jumlah Sesi
                        </p>
                        <p class="text-sm font-semibold text-gray-800">
                            {{ service.session_count }} Sesi
                        </p>
                    </div>
                </div>

                <!-- Equipment List -->
                <div
                    v-if="service.equipment && service.equipment.length > 0"
                    class="pt-2"
                >
                    <p class="text-xs text-gray-400 font-medium mb-2">
                        Peralatan yang Termasuk:
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <span
                            v-for="(gear, i) in service.equipment"
                            :key="i"
                            class="text-xs bg-gray-100 text-gray-700 rounded-full px-3 py-1 font-medium"
                        >
                            {{ gear }}
                        </span>
                    </div>
                </div>

                <!-- Notes Box -->
                <div
                    v-if="service.notes"
                    class="bg-amber-50 border border-amber-100 rounded-xl p-4 flex items-start gap-2"
                >
                    <div class="flex-1">
                        <p class="text-xs font-bold text-amber-700">
                            Catatan Khusus Pengelola Lab:
                        </p>
                        <p
                            class="text-sm text-amber-800 whitespace-pre-line mt-1"
                        >
                            {{ service.notes }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tombol kembali -->
            <div class="pt-2 border-t border-gray-100">
                <Link
                    :href="route('labs.services.index', lab.id)"
                    class="inline-flex items-center gap-2 text-md text-gray-700 hover:text-gray-800 transition rounded-xl bg-white font-semibold p-4"
                >
                    < Kembali ke Katalog Layanan {{ lab.name }}
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
