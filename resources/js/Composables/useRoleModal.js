// resources/js/Composables/useRoleModal.js

import { reactive, ref } from "vue";
import { useForm } from "@inertiajs/vue3";

export function useRoleModal(labs) {
    const show = ref(false);
    const targetUser = ref(null);

    const form = useForm({
        role: "",
        lab_ids: [],
    });

    function open(user) {
        targetUser.value = user;
        form.role = user.role;
        form.lab_ids = user.labs.map((l) => l.id);
        show.value = true;
    }

    function close() {
        show.value = false;
        targetUser.value = null;
        form.reset();
    }

    function submit() {
        form.post(route("super-admin.labs.store"), {
            forceFormData: true, // 👈 Ini wajib ada agar gambar terkirim
        });
    }

    return { show, targetUser, form, open, close, submit };
}
