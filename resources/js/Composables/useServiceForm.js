// composables/useServiceForm.js
import { computed, ref, watch } from "vue";
import { useForm } from "@inertiajs/vue3";

/**
 * Composable for Lab Service form logic (Create & Edit).
 * @param {Object} initial - Initial form values (pass service props for edit mode)
 */
export function useServiceForm(initial = {}) {
    // ─── Form State ──────────────────────────────────────────────────────────
    const form = useForm({
        name: initial.name ?? "",
        description: initial.description ?? "",
        type: initial.type ?? "",
        price: initial.price ?? "",
        price_per_day: initial.price_per_day ?? "",
        stock: initial.stock ?? "",
        external_link: initial.external_link ?? "",
        image: null,
        is_active: initial.is_active ?? true,
    });

    // ─── Image Preview ────────────────────────────────────────────────────────
    const imagePreview = ref(initial.image_url ?? null);

    function handleImageChange(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        form.image = file;
        imagePreview.value = URL.createObjectURL(file);
    }

    function clearImage() {
        form.image = null;
        imagePreview.value = null;
    }

    // ─── Derived / Computed ──────────────────────────────────────────────────
    const isRental = computed(() => form.type === "sewa");
    const isService = computed(() => form.type === "jasa");
    const isExternal = computed(() => !!form.external_link?.trim());

    // Reset type-specific fields when type switches to prevent stale data
    watch(
        () => form.type,
        (newType, oldType) => {
            if (newType === "sewa") {
                form.external_link = "";
            }
            if (newType === "jasa") {
                form.price_per_day = "";
                form.stock = "";
            }
        },
    );

    // ─── Helpers ─────────────────────────────────────────────────────────────
    function formatPrice(value) {
        if (!value && value !== 0) return "Custom";
        return "Rp " + Number(value).toLocaleString("id-ID");
    }

    function priceLabel(service) {
        if (service.type === "sewa") {
            return formatPrice(service.price_per_day) + " / hari";
        }
        return service.price ? formatPrice(service.price) : "Custom";
    }

    return {
        form,
        imagePreview,
        isRental,
        isService,
        isExternal,
        handleImageChange,
        clearImage,
        formatPrice,
        priceLabel,
    };
}
