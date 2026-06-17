<script setup>
import { ref, computed, onMounted } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useCart } from "@/Composables/useCart";

const { selectedItems, totalPriceSelected, clearCart } = useCart();

const form = useForm({
    notes: "",
    terms: false,
});

const items = ref([]);
const total = ref(0);

onMounted(() => {
    const stored = sessionStorage.getItem("cart_checkout");
    if (stored) {
        try {
            const parsed = JSON.parse(stored);
            items.value = parsed;
            total.value = totalPriceSelected.value; // atau hitung ulang
        } catch (e) {
            // fallback
        }
    }
});

function submitCheckout() {
    if (!form.terms) {
        alert("Anda harus menyetujui Syarat & Ketentuan");
        return;
    }

    if (items.value.length === 0) return;
    const lab_id = items.value[0].lab_service_id ? null : null; // perlu relasi

    router.post(
        route("labs.orders.store", { lab: lab_id }),
        {
            items: items.value,
            notes: form.notes,
        },
        {
            onSuccess: () => {
                clearCart();
                sessionStorage.removeItem("cart_checkout");
            },
        },
    );
}
</script>

<template>
    <AppLayout title="Checkout">
        <div class="max-w-2xl mx-auto py-8 px-4">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">Checkout</h1>

            <div
                class="bg-white rounded-xl border border-gray-100 p-4 space-y-4"
            >
                <div
                    v-for="item in items"
                    :key="item.lab_service_id"
                    class="flex items-center gap-4 border-b last:border-0 pb-3 last:pb-0"
                >
                    <span class="text-sm font-medium"
                        >{{ item.quantity }}x</span
                    >
                    <span class="text-sm text-gray-700">{{
                        item.service_name || "Service"
                    }}</span>
                    <span class="text-xs text-gray-400"
                        >({{ item.days || 1 }} hari)</span
                    >
                </div>
                <div class="flex justify-between font-semibold pt-2">
                    <span>Total</span>
                    <span class="text-amber-600">{{
                        "Rp " + Number(total).toLocaleString()
                    }}</span>
                </div>
            </div>

            <div class="mt-6 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"
                        >Catatan (opsional)</label
                    >
                    <textarea
                        v-model="form.notes"
                        rows="3"
                        class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-amber-400"
                        placeholder="Tambahkan catatan untuk lab..."
                    ></textarea>
                </div>

                <div class="flex items-start gap-2">
                    <input
                        type="checkbox"
                        v-model="form.terms"
                        id="terms"
                        class="mt-1 w-4 h-4 rounded border-gray-300 text-amber-500 focus:ring-amber-400"
                    />
                    <label for="terms" class="text-sm text-gray-600">
                        Saya menyetujui
                        <a href="#" class="text-amber-600 underline"
                            >Syarat & Ketentuan</a
                        >
                        yang berlaku.
                    </label>
                </div>

                <AppButton
                    variant="primary"
                    class="w-full"
                    :loading="form.processing"
                    @click="submitCheckout"
                >
                    Buat Pesanan
                </AppButton>
            </div>
        </div>
    </AppLayout>
</template>
