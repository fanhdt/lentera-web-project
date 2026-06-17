<script setup>
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import LabForm from "@/Components/Lab/LabForm.vue";
import { useLabForm } from "@/Composables/useLabForm";

const props = defineProps({
    lab: Object,
});

const { form } = useLabForm(props.lab);

function submit() {
    form.transform((data) => ({
        ...data,
        _method: "put",
    })).post(route("super-admin.labs.update", props.lab.id), {
        forceFormData: true,
    });
}
</script>

<template>
    <AppLayout>
        <template #header>
            <div class="flex items-center gap-2 text-sm text-gray-500">
                <Link :href="route('super-admin.labs.index')">
                    Kelola Lab
                </Link>
                <span>/</span>
                <span class="text-gray-800 font-medium">Edit Lab</span>
            </div>
        </template>

        <div class="max-w-2xl">
            <div class="bg-white rounded-2xl p-6">
                <h2 class="text-lg font-semibold mb-6">Edit Lab</h2>

                <LabForm
                    :form="form"
                    :isEdit="true"
                    :existingImage="lab.image"
                    @submit="submit"
                />
            </div>
        </div>
    </AppLayout>
</template>
 