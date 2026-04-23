<!-- resources/js/Pages/Auth/ForgotPassword.vue -->
<script setup>
import { useForm, Link } from "@inertiajs/vue3";
import AuthLayout from "@/Layouts/AuthLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";

defineProps({
    status: { type: String, default: null },
});

const form = useForm({ email: "" });

function submit() {
    form.post(route("password.email"));
}
</script>

<template>
    <AuthLayout title="Lupa Password">
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-[#060606] mb-2">
                Forgot Password?
            </h2>
            <p class="text-sm text-gray-500 leading-relaxed">
                Enter your email and we'll send you a reset link.
            </p>
        </div>

        <!-- Success status -->
        <div
            v-if="status"
            class="mb-5 p-4 rounded-lg flex items-start gap-3 border"
            style="
                background-color: rgba(245, 169, 29, 0.08);
                border-color: rgba(245, 169, 29, 0.3);
            "
        >
            <svg
                class="w-5 h-5 mt-0.5 shrink-0"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
                style="color: #f5a91d"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                />
            </svg>
            <p class="text-sm text-[#060606]">{{ status }}</p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <AppInput
                v-model="form.email"
                label="Email Address"
                type="email"
                placeholder="nama@company.com"
                autocomplete="email"
                :error="form.errors.email"
            />
            <AppButton
                type="submit"
                :loading="form.processing"
                size="lg"
                class="w-full mt-1"
            >
                Send Reset Link
            </AppButton>
        </form>

        <p class="text-center text-sm text-gray-500 mt-6">
            Remember your password?
            <Link
                :href="route('login')"
                class="font-medium transition hover:opacity-70"
                style="color: #f5a91d"
            >
                Back to Login
            </Link>
        </p>
    </AuthLayout>
</template>
