<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import AppSearch from "@/Components/Common/AppSearch.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useCart } from "@/Composables/useCart";
import { router } from "@inertiajs/vue3";
import { ref } from "vue";

const props = defineProps({
    lab: Object,
    services: Object, // paginated
    filters: Object,
});

const { items, totalItems, totalPrice, addItem, removeItem, toOrderPayload } =
    useCart();
const notes = ref("");
const loading = ref(false);

// ─── Helpers ──────────────────────────────────────────────────────────────────
function formatPrice(service) {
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

function formatSubtotal(item) {
    if (item.service.type === "sewa") {
        const total =
            Number(item.service.price_per_day ?? 0) *
            (item.days ?? 1) *
            item.quantity;
        return "Rp " + total.toLocaleString("id-ID");
    }
    return (
        "Rp " +
        (Number(item.service.price ?? 0) * item.quantity).toLocaleString(
            "id-ID",
        )
    );
}

function isInCart(serviceId) {
    return items.value.some((i) => i.service.id === serviceId);
}

function getCartItem(serviceId) {
    return items.value.find((i) => i.service.id === serviceId);
}

// ─── Days input per sewa item ─────────────────────────────────────────────────
const daysInput = ref({}); // { [serviceId]: days }

function getDays(serviceId) {
    return daysInput.value[serviceId] ?? 1;
}

function handleAddItem(service) {
    addItem(service, getDays(service.id));
}

// ─── Submit ───────────────────────────────────────────────────────────────────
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
        <div class="max-w-5xl mx-auto py-8 px-4">
            <h1 class="text-2xl font-semibold mb-2">{{ lab.name }}</h1>
            <p class="text-gray-500 mb-6">Pilih layanan yang ingin dipesan</p>

            <AppSearch
                :default-value="filters.search"
                placeholder="Cari layanan..."
                class="mb-6"
            />

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="service in services.data"
                    :key="service.id"
                    class="border rounded-lg p-4 flex flex-col justify-between"
                >
                    <!-- Thumbnail -->
                    <img
                        v-if="service.image_url"
                        :src="service.image_url"
                        :alt="service.name"
                        class="w-full h-32 object-cover rounded-md mb-3"
                    />

                    <div>
                        <!-- Badge tipe -->
                        <span
                            class="inline-block text-xs font-medium px-2 py-0.5 rounded-full mb-2"
                            :class="
                                service.type === 'sewa'
                                    ? 'bg-blue-50 text-blue-600'
                                    : 'bg-amber-50 text-amber-600'
                            "
                        >
                            {{ service.type === "sewa" ? "Sewa" : "Jasa" }}
                        </span>

                        <h3 class="font-medium">{{ service.name }}</h3>
                        <p class="text-sm text-gray-500 mt-1">
                            {{ service.description }}
                        </p>

                        <!-- Stok (sewa) -->
                        <p
                            v-if="
                                service.type === 'sewa' && service.stock != null
                            "
                            class="text-xs text-gray-400 mt-1"
                        >
                            Stok tersedia: {{ service.stock }} unit
                        </p>
                    </div>

                    <!-- Input hari (sewa, sebelum masuk keranjang) -->
                    <div
                        v-if="service.type === 'sewa' && !isInCart(service.id)"
                        class="mt-3 flex items-center gap-2"
                    >
                        <label class="text-xs text-gray-500 whitespace-nowrap"
                            >Jumlah hari:</label
                        >
                        <input
                            v-model.number="daysInput[service.id]"
                            type="number"
                            min="1"
                            :placeholder="1"
                            class="w-20 border border-gray-300 rounded px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-indigo-400"
                        />
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <span class="font-semibold text-blue-600 text-sm">
                            {{ formatPrice(service) }}
                        </span>

                        <!-- Tombol tambah / hapus -->
                        <template v-if="service.external_link">
                            <a
                                :href="service.external_link"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 text-sm font-medium px-3 py-1.5 rounded-lg bg-teal-50 text-teal-700 hover:bg-teal-100 transition"
                            >
                                Kunjungi
                            </a>
                        </template>
                        <template v-else>
                            <AppButton
                                v-if="!isInCart(service.id)"
                                variant="primary"
                                size="sm"
                                @click="handleAddItem(service)"
                            >
                                Tambah
                            </AppButton>
                            <AppButton
                                v-else
                                variant="danger"
                                size="sm"
                                @click="removeItem(service.id)"
                            >
                                Hapus
                            </AppButton>
                        </template>
                    </div>
                </div>
            </div>

            <AppPagination :links="services.links" class="mt-6" />

            <!-- ── Keranjang floating ──────────────────────────────────── -->
            <div
                v-if="totalItems > 0"
                class="fixed bottom-6 right-6 bg-white border shadow-lg rounded-xl p-4 w-72 z-50"
            >
                <p class="font-semibold mb-2">
                    Keranjang ({{ totalItems }} layanan)
                </p>
                <div
                    v-for="item in items"
                    :key="item.service.id"
                    class="text-sm flex justify-between mb-1"
                >
                    <span class="truncate mr-2">
                        {{ item.service.name }}
                        <span
                            v-if="item.service.type === 'sewa'"
                            class="text-gray-400"
                        >
                            × {{ item.days ?? 1 }} hari
                        </span>
                        <span v-else class="text-gray-400">
                            × {{ item.quantity }}
                        </span>
                    </span>
                    <span class="shrink-0">{{ formatSubtotal(item) }}</span>
                </div>
                <div
                    class="border-t mt-2 pt-2 font-semibold flex justify-between"
                >
                    <span>Total</span>
                    <span
                        >Rp
                        {{ Number(totalPrice).toLocaleString("id-ID") }}</span
                    >
                </div>
                <textarea
                    v-model="notes"
                    placeholder="Catatan (opsional)"
                    rows="2"
                    class="w-full mt-3 text-sm border rounded p-2 resize-none"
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
        </div>
    </AppLayout>
</template>
