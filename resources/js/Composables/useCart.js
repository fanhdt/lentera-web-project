import { ref, computed } from "vue";

// Singleton state — shared across all useCart() calls in the same session
const items = ref([]); // [{ service, quantity, days? }]

export function useCart() {
    const totalItems = computed(() =>
        items.value.reduce((sum, i) => sum + i.quantity, 0),
    );

    const totalPrice = computed(() =>
        items.value.reduce((sum, i) => {
            if (i.service.type === "sewa") {
                return (
                    sum +
                    (Number(i.service.price_per_day) || 0) *
                        (i.days ?? 1) *
                        i.quantity
                );
            }
            return sum + (Number(i.service.price) || 0) * i.quantity;
        }, 0),
    );

    // days hanya relevan untuk tipe sewa
    function addItem(service, days = 1, quantity = 1) {
        const existing = items.value.find((i) => i.service.id === service.id);
        if (existing) {
            if (service.type === "sewa") {
                // SET days (bukan tambah) — user mengatur ulang jumlah hari
                existing.days = days ?? 1;
            } else {
                existing.quantity += quantity;
            }
        } else {
            items.value.push({
                service,
                quantity,
                days: service.type === "sewa" ? (days ?? 1) : undefined,
            });
        }
    }

    function removeItem(serviceId) {
        items.value = items.value.filter((i) => i.service.id !== serviceId);
    }

    function updateQuantity(serviceId, quantity) {
        const item = items.value.find((i) => i.service.id === serviceId);
        if (!item) return;
        if (quantity <= 0) removeItem(serviceId);
        else item.quantity = quantity;
    }

    function updateDays(serviceId, days) {
        const item = items.value.find((i) => i.service.id === serviceId);
        if (!item) return;
        if (days <= 0) removeItem(serviceId);
        else item.days = days;
    }

    function clearCart() {
        items.value = [];
    }

    // Format ke payload yang diterima StoreServiceOrderRequest
    // Untuk sewa: sertakan 'days' agar ServiceOrderService bisa hitung harga
    function toOrderPayload(notes = "") {
        return {
            items: items.value.map((i) => ({
                lab_service_id: i.service.id,
                quantity: i.quantity,
                ...(i.service.type === "sewa" ? { days: i.days ?? 1 } : {}),
            })),
            notes,
        };
    }

    return {
        items,
        totalItems,
        totalPrice,
        addItem,
        removeItem,
        updateQuantity,
        updateDays,
        clearCart,
        toOrderPayload,
    };
}
