// resources/js/Composables/useUserForm.js

import { useForm } from "@inertiajs/vue3";

export function useUserForm() {
    const form = useForm({
        name: "",
        email: "",
        role: "user",
    });

    return { form };
}
