// resources/js/Composables/useAuth.js

// Kenapa composable? Agar tidak import usePage() berulang
// di setiap komponen yang butuh data user.

import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

export function useAuth() {
    const page = usePage();

    const user = computed(() => page.props.auth?.user ?? null);
    const isLoggedIn = computed(() => !!user.value);
    const isSuperAdmin = computed(() => user.value?.role === "super_admin");
    const isLabAdmin = computed(() => user.value?.role === "lab_admin");

    return {
        user,
        isLoggedIn,
        isSuperAdmin,
        isLabAdmin,
    };
}
