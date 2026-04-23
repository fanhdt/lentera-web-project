<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useUserForm } from "@/Composables/useUserForm";

const props = defineProps({
    lab: Object,
});

const { form } = useUserForm();

function submit() {
    form.post(route("lab-admin.users.store", props.lab.id));
}
</script>

<template>
    <AppLayout :title="`Invite User — ${lab.name}`">
        <div class="max-w-lg">
            <!-- Header -->
            <div class="mb-6">
                <h1 class="text-xl font-semibold text-gray-800">Invite User</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Tambahkan user ke
                    <span class="font-medium">{{ lab.name }}</span
                    >. Jika email belum terdaftar, akun baru akan otomatis
                    dibuat.
                </p>
            </div>

            <!-- Form -->
            <form class="space-y-5" @submit.prevent="submit">
                <AppInput
                    v-model="form.name"
                    label="Nama Lengkap"
                    placeholder="Contoh: Budi Santoso"
                    :error="form.errors.name"
                />

                <AppInput
                    v-model="form.email"
                    label="Email"
                    type="email"
                    placeholder="contoh@email.com"
                    :error="form.errors.email"
                />

                <!-- Role select -->
                <div class="flex flex-col gap-1">
                    <label class="text-sm font-medium text-gray-700"
                        >Role</label
                    >
                    <select
                        v-model="form.role"
                        class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        :class="{ 'border-red-400': form.errors.role }"
                    >
                        <option value="user">User</option>
                        <option value="lab_admin">Lab Admin</option>
                    </select>
                    <p v-if="form.errors.role" class="text-xs text-red-500">
                        {{ form.errors.role }}
                    </p>
                </div>

                <!-- Actions -->
                <div class="flex items-center gap-3 pt-2">
                    <AppButton
                        type="submit"
                        variant="primary"
                        :loading="form.processing"
                    >
                        Invite User
                    </AppButton>
                    <AppButton
                        variant="ghost"
                        :href="route('lab-admin.users.index', lab.id)"
                    >
                        Batal
                    </AppButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
