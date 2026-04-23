<script setup>
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import LabForm from "@/Components/Lab/LabForm.vue";
import { useLabForm } from "@/Composables/useLabForm";

const { form } = useLabForm();

function submit() {
    // forceFormData: true agar file logo ikut terkirim
    form.post(route("super-admin.labs.store"), {
        forceFormData: true,
    });
}
</script>

<template>
    <AppLayout>
        <template #header>
            <div class="flex items-center gap-2 text-sm text-gray-500">
                <Link
                    :href="route('super-admin.labs.index')"
                    class="hover:text-indigo-600"
                >
                    Kelola Lab
                </Link>
                <span>/</span>
                <span class="text-gray-800 font-medium">Tambah Lab</span>
            </div>
        </template>

        <div class="max-w-2xl">
            <div
                class="bg-white rounded-2xl border border-gray-100 p-6 shadow-sm"
            >
                <h2 class="text-lg font-semibold text-gray-800 mb-6">
                    Tambah Lab Baru
                </h2>
                <LabForm :form="form" @submit="submit" />
            </div>
        </div>
    </AppLayout>
</template>
