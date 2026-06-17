import { ref, computed } from "vue";
import axios from "axios";

// State global
const items = ref([]);

export function useCart() {
    const totalItems = computed(() =>
        items.value.reduce((sum, i) => sum + i.quantity, 0),
    );

    function addItem(service, quantity = 1, days = 1) {
        // Cek apakah sudah ada
        const existing = items.value.find((i) => i.service.id === service.id);
        if (existing) {
            existing.quantity += quantity;
            if (service.type === "sewa") existing.days = days;
        } else {
            items.value.push({
                service,
                quantity,
                days: service.type === "sewa" ? days : undefined,
                checked: true,
            });
        }

        // Kirim ke server
        axios
            .post(route("cart.add"), {
                service_id: service.id,
                quantity,
                days: service.type === "sewa" ? days : undefined,
            })
            .catch(console.error);
    }

    function removeItem(serviceId) {
        const index = items.value.findIndex((i) => i.service.id === serviceId);
        if (index > -1) items.value.splice(index, 1);
        axios.delete(route("cart.remove", serviceId)).catch(console.error);
    }

    function updateQuantity(serviceId, quantity) {
        const item = items.value.find((i) => i.service.id === serviceId);
        if (!item) return;
        if (quantity <= 0) {
            removeItem(serviceId);
            return;
        }
        item.quantity = quantity;
        axios
            .patch(route("cart.update", serviceId), { quantity })
            .catch(console.error);
    }

    function updateDays(serviceId, days) {
        const item = items.value.find((i) => i.service.id === serviceId);
        if (item && item.service.type === "sewa") {
            item.days = days;
            axios
                .patch(route("cart.update", serviceId), { days })
                .catch(console.error);
        }
    }

    function isInCart(serviceId) {
        return items.value.some((i) => i.service.id === serviceId);
    }

    function getCartItem(serviceId) {
        return items.value.find((i) => i.service.id === serviceId);
    }

    function toCartPayload() {
        return items.value.map((i) => ({
            lab_service_id: i.service.id,
            quantity: i.quantity,
            days: i.days,
        }));
    }

    // Export tambahan
    return {
        items,
        totalItems,
        addItem,
        removeItem,
        updateQuantity,
        updateDays,
        isInCart, // <-- tambah
        getCartItem, // <-- tambah
        toCartPayload, // <-- tambah
    };
}
