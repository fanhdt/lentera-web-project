// resources/js/Composables/useFlash.js
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

export function useFlash() {
    const page = usePage();

    const flash = computed(() => page.props.flash || {});

    const success = computed(() => flash.value.success || null);
    const error = computed(() => flash.value.error || null);
    const warning = computed(() => flash.value.warning || null);
    const info = computed(() => flash.value.info || null);

    return {
        flash,
        success,
        error,
        warning,
        info,
    };
}
