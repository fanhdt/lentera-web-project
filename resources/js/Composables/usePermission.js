import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

export function usePermission() {
    const page = usePage();

    const permissions = computed(() => page.props.auth?.permissions ?? []);

    function can(permission) {
        return permissions.value.includes(permission);
    }

    function canAny(perms = []) {
        return perms.some((p) => permissions.value.includes(p));
    }

    return { permissions, can, canAny };
}
