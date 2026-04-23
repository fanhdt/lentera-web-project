// resources/js/Composables/useLabForm.js
//
// Kenapa composable? Create dan Edit pakai form yang sama.
// Daripada duplikat, kita extract ke composable yang bisa
// dipakai di kedua halaman.

import { useForm } from "@inertiajs/vue3";

export function useLabForm(initial = {}) {
    const form = useForm({
        name: initial.name ?? "",
        code: initial.code ?? "",
        description: initial.description ?? "",
        email: initial.email ?? "",
        phone: initial.phone ?? "",
        address: initial.address ?? "",

        // 👇 KUNCI UTAMANYA DI SINI: Jangan pernah gunakan initial.image
        // Biarkan selalu null di awal agar tidak mengirim string ke backend
        image: null,
    });

    function handleImageChange(event) {
        const file = event.target.files?.[0];
        if (file) {
            form.image = file;
        }
    }

    return { form, handleImageChange };
}
