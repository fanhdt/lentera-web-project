<script setup>
import { computed, ref } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import { Link, router } from "@inertiajs/vue3";
import { useCart } from "@/Composables/useCart";

const props = defineProps({
    items: Array, // data dari controller
});

const { removeItem, updateQuantity, updateDays } = useCart();
const checkedItems = ref(
    props.items.reduce((acc, item) => {
        acc[item.service.id] = item.checked ?? true;
        return acc;
    }, {}),
);

function toggleCheck(id) {
    checkedItems.value[id] = !checkedItems.value[id];
    // Update checked di server (opsional)
    // router.patch(route('cart.update', id), { checked: checkedItems.value[id] });
}

function formatPrice(price) {
    return "Rp " + Number(price).toLocaleString("id-ID");
}

const totalChecked = computed(() => {
    return props.items
        .filter((item) => checkedItems.value[item.service.id])
        .reduce((sum, item) => {
            if (item.service.type === "sewa") {
                return (
                    sum +
                    (Number(item.service.price_per_day) || 0) *
                        item.quantity *
                        (item.days || 1)
                );
            }
            return sum + (Number(item.service.price) || 0) * item.quantity;
        }, 0);
});

function proceedCheckout() {
    const selectedIds = props.items
        .filter((item) => checkedItems.value[item.service.id])
        .map((item) => item.service.id);
    if (selectedIds.length === 0) {
        alert("Pilih minimal satu item");
        return;
    }
    router.post(route("cart.checkout"), { items: selectedIds });
}
</script>

<template>
    <AppLayout title="Keranjang">
        <div class="max-w-4xl mx-auto py-8 px-4">
            <h1 class="text-2xl font-bold mb-6">Keranjang Belanja</h1>

            <div v-if="items.length === 0" class="text-center py-12">
                <svg
                    class="w-16 h-16 mx-auto text-gray-300"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="1.5"
                        d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"
                    />
                </svg>
                <p class="text-gray-500 mt-4">Keranjang kosong</p>
                <Link
                    :href="route('bookings.index')"
                    class="text-amber-500 hover:underline mt-2 inline-block"
                >
                    Jelajahi Lab
                </Link>
            </div>

            <div v-else class="space-y-4">
                <div
                    v-for="item in items"
                    :key="item.service.id"
                    class="bg-white border rounded-xl p-4 flex items-center gap-4"
                >
                    <input
                        type="checkbox"
                        :checked="checkedItems[item.service.id]"
                        @change="toggleCheck(item.service.id)"
                        class="w-5 h-5 rounded border-gray-300"
                    />

                    <img
                        :src="
                            item.service.image_url_formatted ||
                            '/placeholder.png'
                        "
                        class="w-20 h-20 object-cover rounded-lg border"
                    />

                    <div class="flex-1">
                        <h3 class="font-semibold">{{ item.service.name }}</h3>
                        <p class="text-sm text-gray-500">
                            {{ item.service.type === "sewa" ? "Sewa" : "Jasa" }}
                        </p>
                        <p class="text-sm font-bold text-amber-600">
                            {{
                                item.service.type === "sewa"
                                    ? formatPrice(item.service.price_per_day) +
                                      " / hari"
                                    : formatPrice(item.service.price)
                            }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3">
                        <div
                            v-if="item.service.type === 'sewa'"
                            class="flex items-center gap-1"
                        >
                            <label class="text-sm">Hari</label>
                            <input
                                type="number"
                                min="1"
                                :value="item.days"
                                @input="
                                    updateDays(
                                        item.service.id,
                                        $event.target.value,
                                    )
                                "
                                class="w-16 border rounded px-2 py-1 text-sm"
                            />
                        </div>
                        <div v-else class="flex items-center gap-1">
                            <label class="text-sm">Qty</label>
                            <input
                                type="number"
                                min="1"
                                :value="item.quantity"
                                @input="
                                    updateQuantity(
                                        item.service.id,
                                        $event.target.value,
                                    )
                                "
                                class="w-16 border rounded px-2 py-1 text-sm"
                            />
                        </div>
                        <button
                            @click="removeItem(item.service.id)"
                            class="text-red-500 hover:text-red-700"
                        >
                            <svg
                                class="w-4 h-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <div
                    class="flex justify-between items-center mt-6 border-t pt-4"
                >
                    <div>
                        <span class="text-sm text-gray-500">Total</span>
                        <span class="text-xl font-bold text-amber-600 ml-2">{{
                            formatPrice(totalChecked)
                        }}</span>
                    </div>
                    <button
                        @click="proceedCheckout"
                        class="px-6 py-3 bg-amber-500 text-white font-bold rounded-lg hover:bg-amber-600 transition"
                    >
                        Checkout ({{
                            items.filter((i) => checkedItems[i.service.id])
                                .length
                        }}
                        item)
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
