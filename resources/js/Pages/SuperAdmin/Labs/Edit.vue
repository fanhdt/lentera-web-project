// resources/js/Pages/SuperAdmin/Labs/Edit.vue
<script setup>
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import LabForm from "@/Components/Lab/LabForm.vue";
import { useLabForm } from "@/Composables/useLabForm";

const props = defineProps({
    lab: Object,
});

// Panggil form dengan data lab yang sudah ada
const { form } = useLabForm(props.lab);

function submit() {
    // 👇 TRIK INERTIA UNTUK UPLOAD FILE SAAT EDIT 👇
    form.transform((data) => ({
        ...data,
        _method: "put", // Menipu Laravel agar menganggap ini request PUT
    })).post(route("super-admin.labs.update", props.lab.id), {
        forceFormData: true, // Wajib agar file ikut terbawa
    });
}
</script>
