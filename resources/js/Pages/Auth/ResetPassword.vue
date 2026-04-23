<!-- resources/js/Pages/Auth/ResetPassword.vue -->
<script setup>
import { useForm, Link } from "@inertiajs/vue3";
import AuthLayout from "@/Layouts/AuthLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: "" },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: "",
    password_confirmation: "",
});

function submit() {
    form.post(route("password.update"), {
        onFinish: () => form.reset("password", "password_confirmation"),
    });
}
</script>

<template>
    <AuthLayout title="Reset Password">
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-[#060606] mb-2">
                Reset Password
            </h2>
            <p class="text-sm text-gray-500 leading-relaxed">
                Enter your new password below to regain access.
            </p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <AppInput
                v-model="form.email"
                label="Email Address"
                type="email"
                autocomplete="email"
                readonly
                :error="form.errors.email"
            />
            <AppInput
                v-model="form.password"
                label="New Password"
                type="password"
                placeholder="Min. 8 characters"
                autocomplete="new-password"
                :show-toggle="true"
                :error="form.errors.password"
            />
            <AppInput
                v-model="form.password_confirmation"
                label="Confirm New Password"
                type="password"
                placeholder="Repeat new password"
                autocomplete="new-password"
                :show-toggle="true"
                :error="form.errors.password_confirmation"
            />

            <AppButton
                type="submit"
                :loading="form.processing"
                size="lg"
                class="w-full mt-1"
            >
                Reset Password
            </AppButton>
        </form>

        <p class="text-center text-sm text-gray-500 mt-6">
            <Link
                :href="route('login')"
                class="font-medium transition hover:opacity-70"
                style="color: #f5a91d"
            >
                ← Back to Login
            </Link>
        </p>
    </AuthLayout>
</template>
