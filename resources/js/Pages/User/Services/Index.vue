<script setup>
import { computed, ref } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppSearch from "@/Components/Common/AppSearch.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useCart } from "@/Composables/useCart";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    lab: Object,
    services: Object, // paginated { data, links, meta }
    filters: Object,
});

const {
    items,
    totalItems,
    totalPrice,
    addItem,
    removeItem,
    updateDays,
    toOrderPayload,
} = useCart();
const notes = ref("");
const loading = ref(false);

// ─── Split layanan by tipe ────────────────────────────────────────────────────
const rentalServices = computed(() =>
    props.services.data.filter((s) => s.type === "sewa"),
);
const serviceServices = computed(() =>
    props.services.data.filter((s) => s.type === "jasa"),
);

// ─── Days input (sewa) ────────────────────────────────────────────────────────
const daysInput = ref({});
function getDays(id) {
    return daysInput.value[id] ?? 1;
}

// ─── Cart helpers ─────────────────────────────────────────────────────────────
function isInCart(id) {
    return items.value.some((i) => i.service.id === id);
}
function getCartItem(id) {
    return items.value.find((i) => i.service.id === id);
}

function handleAdd(service) {
    addItem(service, getDays(service.id));
}

// ─── Format helpers ───────────────────────────────────────────────────────────
const IMAGE_FALLBACK =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='200' viewBox='0 0 400 200'%3E%3Crect width='400' height='200' fill='%23F3F4F6'/%3E%3Cpath d='M160 120l40-50 30 36 20-24 40 38H160z' fill='%23D1D5DB'/%3E%3Ccircle cx='240' cy='85' r='16' fill='%23D1D5DB'/%3E%3C/svg%3E";

function imgSrc(service) {
    return service.image_url ?? IMAGE_FALLBACK;
}

function fmtPrice(service) {
    if (service.type === "sewa") {
        return service.price_per_day
            ? "Rp " +
                  Number(service.price_per_day).toLocaleString("id-ID") +
                  " / hari"
            : "Hubungi kami";
    }
    return service.price
        ? "Rp " + Number(service.price).toLocaleString("id-ID")
        : "Custom";
}

function fmtCartSubtotal(item) {
    if (item.service.type === "sewa") {
        return (
            "Rp " +
            (
                Number(item.service.price_per_day || 0) *
                (item.days ?? 1) *
                item.quantity
            ).toLocaleString("id-ID")
        );
    }
    return (
        "Rp " +
        (Number(item.service.price || 0) * item.quantity).toLocaleString(
            "id-ID",
        )
    );
}

// ─── Submit order ─────────────────────────────────────────────────────────────
function submitOrder() {
    loading.value = true;
    router.post(
        route("labs.orders.store", props.lab.id),
        toOrderPayload(notes.value),
        { onFinish: () => (loading.value = false) },
    );
}
</script>

<template>
    <AppLayout :title="`Layanan — ${lab.name}`">
        <div class="max-w-6xl mx-auto py-8 px-4 space-y-12">
            <!-- ── Header ─────────────────────────────────────────────────── -->
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ lab.name }}</h1>
                <p class="text-gray-500 mt-1">
                    Pilih layanan yang ingin dipesan
                </p>
            </div>

            <!-- ── Search ─────────────────────────────────────────────────── -->
            <AppSearch
                :model-value="filters.search"
                placeholder="Cari layanan..."
                route-name="labs.services.index"
            />

            <!-- ══════════════════════════════════════════════════════════════
                 SECTION: SEWA
            ══════════════════════════════════════════════════════════════ -->
            <section v-if="rentalServices.length > 0">
                <div class="flex items-center gap-3 mb-5">
                    <div
                        class="flex items-center gap-2 px-3 py-1.5 bg-blue-50 rounded-full"
                    >
                        <svg
                            class="w-4 h-4 text-blue-600"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                            />
                        </svg>
                        <span class="text-sm font-semibold text-blue-700"
                            >Sewa Peralatan</span
                        >
                    </div>
                    <div class="flex-1 h-px bg-gray-100" />
                    <span class="text-xs text-gray-400"
                        >{{ rentalServices.length }} item</span
                    >
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="service in rentalServices"
                        :key="service.id"
                        class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 overflow-hidden flex flex-col"
                    >
                        <!-- Gambar -->
                        <div
                            class="relative h-44 overflow-hidden bg-gray-50 shrink-0"
                        >
                            <img
                                :src="imgSrc(service)"
                                :alt="service.name"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                @error="$event.target.src = IMAGE_FALLBACK"
                            />
                            <div
                                v-if="service.stock != null"
                                class="absolute top-3 right-3 text-xs font-medium px-2.5 py-1 rounded-full"
                                :class="
                                    service.stock > 0
                                        ? 'bg-green-500/90 text-white'
                                        : 'bg-red-500/90 text-white'
                                "
                            >
                                {{
                                    service.stock > 0
                                        ? `${service.stock} tersedia`
                                        : "Habis"
                                }}
                            </div>
                        </div>

                        <!-- Konten -->
                        <div class="p-4 flex flex-col flex-1">
                            <h3 class="font-semibold text-gray-900">
                                {{ service.name }}
                            </h3>
                            <p
                                v-if="service.description"
                                class="text-sm text-gray-500 mt-1 line-clamp-2 flex-1"
                            >
                                {{ service.description }}
                            </p>

                            <div class="mt-4">
                                <p class="text-xs text-gray-400 mb-0.5">
                                    Harga sewa
                                </p>
                                <p class="text-xl font-bold text-blue-600">
                                    {{ fmtPrice(service) }}
                                </p>
                            </div>

                            <!-- Input hari + tombol (belum di keranjang) -->
                            <div
                                v-if="!isInCart(service.id)"
                                class="mt-3 flex items-center gap-2"
                            >
                                <div
                                    class="flex items-center border border-gray-200 rounded-lg overflow-hidden flex-1"
                                >
                                    <span
                                        class="px-2.5 text-xs text-gray-400 bg-gray-50 border-r border-gray-200 py-2 whitespace-nowrap"
                                        >Hari</span
                                    >
                                    <input
                                        v-model.number="daysInput[service.id]"
                                        type="number"
                                        min="1"
                                        placeholder="1"
                                        class="flex-1 px-2 py-2 text-sm text-center focus:outline-none w-0"
                                    />
                                </div>
                                <AppButton
                                    variant="primary"
                                    size="sm"
                                    class="shrink-0"
                                    :disabled="service.stock === 0"
                                    @click="handleAdd(service)"
                                >
                                    Tambah
                                </AppButton>
                            </div>

                            <!-- Sudah di keranjang — bisa edit hari -->
                            <div v-else class="mt-3 space-y-2">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="flex items-center border border-blue-200 rounded-lg overflow-hidden flex-1"
                                    >
                                        <span
                                            class="px-2.5 text-xs text-blue-400 bg-blue-50 border-r border-blue-200 py-2 whitespace-nowrap"
                                            >Hari</span
                                        >
                                        <input
                                            :value="
                                                getCartItem(service.id)?.days ??
                                                1
                                            "
                                            type="number"
                                            min="1"
                                            class="flex-1 px-2 py-2 text-sm text-center focus:outline-none w-0"
                                            @change="
                                                updateDays(
                                                    service.id,
                                                    Number($event.target.value),
                                                )
                                            "
                                        />
                                    </div>
                                    <button
                                        class="text-xs text-red-500 hover:text-red-700 font-medium px-2 py-2"
                                        @click="removeItem(service.id)"
                                    >
                                        Hapus
                                    </button>
                                </div>
                                <div
                                    class="text-xs text-blue-600 font-medium text-right"
                                >
                                    = Rp
                                    {{
                                        (
                                            Number(service.price_per_day || 0) *
                                            (getCartItem(service.id)?.days ?? 1)
                                        ).toLocaleString("id-ID")
                                    }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ══════════════════════════════════════════════════════════════
                 SECTION: JASA
            ══════════════════════════════════════════════════════════════ -->
            <section v-if="serviceServices.length > 0">
                <div class="flex items-center gap-3 mb-5">
                    <div
                        class="flex items-center gap-2 px-3 py-1.5 bg-amber-50 rounded-full"
                    >
                        <svg
                            class="w-4 h-4 text-amber-600"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"
                            />
                        </svg>
                        <span class="text-sm font-semibold text-amber-700"
                            >Layanan Jasa</span
                        >
                    </div>
                    <div class="flex-1 h-px bg-gray-100" />
                    <span class="text-xs text-gray-400"
                        >{{ serviceServices.length }} item</span
                    >
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="service in serviceServices"
                        :key="service.id"
                        class="group bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200 overflow-hidden flex flex-col"
                    >
                        <!-- Gambar -->
                        <div
                            class="relative h-44 overflow-hidden bg-gray-50 shrink-0"
                        >
                            <img
                                :src="imgSrc(service)"
                                :alt="service.name"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                @error="$event.target.src = IMAGE_FALLBACK"
                            />
                            <!-- Badge eksternal -->
                            <div
                                v-if="service.external_link"
                                class="absolute top-3 left-3 flex items-center gap-1 text-xs font-medium px-2.5 py-1 rounded-full bg-teal-500/90 text-white"
                            >
                                <svg
                                    class="w-3 h-3"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4m4-8h-4m0 0V4m0 4l-8 8"
                                    />
                                </svg>
                                Eksternal
                            </div>
                        </div>

                        <!-- Konten -->
                        <div class="p-4 flex flex-col flex-1">
                            <h3 class="font-semibold text-gray-900">
                                {{ service.name }}
                            </h3>
                            <p
                                v-if="service.description"
                                class="text-sm text-gray-500 mt-1 line-clamp-2 flex-1"
                            >
                                {{ service.description }}
                            </p>

                            <div class="mt-4">
                                <p class="text-xs text-gray-400 mb-0.5">
                                    Harga layanan
                                </p>
                                <p class="text-xl font-bold text-amber-600">
                                    {{ fmtPrice(service) }}
                                </p>
                            </div>

                            <!-- CTA -->
                            <div class="mt-3">
                                <!-- Eksternal: buka link -->
                                <a
                                    v-if="service.external_link"
                                    :href="service.external_link"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="flex items-center justify-center gap-2 w-full py-2 px-4 rounded-xl text-sm font-semibold bg-teal-500 text-white hover:bg-teal-600 transition"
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
                                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4m4-8h-4m0 0V4m0 4l-8 8"
                                        />
                                    </svg>
                                    Kunjungi Layanan
                                </a>

                                <!-- Internal: keranjang -->
                                <template v-else>
                                    <AppButton
                                        v-if="!isInCart(service.id)"
                                        variant="primary"
                                        size="sm"
                                        class="w-full"
                                        @click="handleAdd(service)"
                                    >
                                        + Tambah ke Keranjang
                                    </AppButton>
                                    <div
                                        v-else
                                        class="flex items-center justify-between bg-amber-50 rounded-xl px-3 py-2.5"
                                    >
                                        <span
                                            class="text-sm text-amber-700 font-medium"
                                            >✓ Ditambahkan</span
                                        >
                                        <button
                                            class="text-xs text-red-500 hover:text-red-700 font-medium"
                                            @click="removeItem(service.id)"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ── Empty state ────────────────────────────────────────────── -->
            <div
                v-if="services.data.length === 0"
                class="text-center py-20 text-gray-400"
            >
                <svg
                    class="w-12 h-12 mx-auto mb-3 text-gray-200"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.5"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                    />
                </svg>
                <p class="font-medium">Tidak ada layanan ditemukan</p>
                <p class="text-sm mt-1">Coba ubah kata kunci pencarian</p>
            </div>

            <AppPagination
                :links="services.links"
                :meta="services.meta"
                class="mt-6"
            />
        </div>

        <!-- ══════════════════════════════════════════════════════════════════
             KERANJANG FLOATING
        ══════════════════════════════════════════════════════════════════ -->
        <Transition
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="opacity-0 translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 translate-y-4"
        >
            <div
                v-if="totalItems > 0"
                class="fixed bottom-6 right-6 bg-white border border-gray-100 shadow-xl rounded-2xl p-4 z-50"
                style="width: 300px"
            >
                <div class="flex items-center justify-between mb-3">
                    <p class="font-semibold text-gray-900">Keranjang</p>
                    <span
                        class="text-xs font-medium px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600"
                    >
                        {{ totalItems }} layanan
                    </span>
                </div>

                <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
                    <div
                        v-for="item in items"
                        :key="item.service.id"
                        class="flex justify-between items-start text-sm"
                    >
                        <div class="flex-1 min-w-0 mr-2">
                            <p class="truncate text-gray-700 font-medium">
                                {{ item.service.name }}
                            </p>
                            <p class="text-xs text-gray-400">
                                <template v-if="item.service.type === 'sewa'"
                                    >{{ item.days ?? 1 }} hari</template
                                >
                                <template v-else
                                    >× {{ item.quantity }}</template
                                >
                            </p>
                        </div>
                        <span class="shrink-0 text-gray-700 text-xs">{{
                            fmtCartSubtotal(item)
                        }}</span>
                    </div>
                </div>

                <div
                    class="border-t border-gray-100 mt-3 pt-3 flex justify-between font-semibold text-gray-900"
                >
                    <span>Total</span>
                    <span
                        >Rp
                        {{ Number(totalPrice).toLocaleString("id-ID") }}</span
                    >
                </div>

                <textarea
                    v-model="notes"
                    placeholder="Catatan untuk lab (opsional)"
                    rows="2"
                    class="w-full mt-3 text-sm border border-gray-200 rounded-xl p-2.5 resize-none focus:outline-none focus:ring-2 focus:ring-indigo-400"
                />

                <AppButton
                    variant="primary"
                    class="w-full mt-3"
                    :loading="loading"
                    @click="submitOrder"
                >
                    Buat Order
                </AppButton>
            </div>
        </Transition>
    </AppLayout>
</template>
