<!-- resources/js/Components/Common/AppButton.vue -->
<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({
    variant: {
        type: String,
        default: "primary",
        validator: (v) =>
            ["primary", "secondary", "danger", "ghost"].includes(v),
    },
    size: {
        type: String,
        default: "md",
        validator: (v) => ["sm", "md", "lg"].includes(v),
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    href: {
        type: String,
        default: null,
    },
});

const variants = {
    primary:
        "text-[#060606] hover:opacity-90 active:opacity-80 focus:ring-[#F5A91D]",
    secondary:
        "bg-white text-[#060606] border border-gray-300 hover:bg-gray-50 focus:ring-gray-300",
    danger: "bg-red-600 text-white hover:bg-red-700 focus:ring-red-500",
    ghost: "hover:bg-[#F5A91D]/10 focus:ring-[#F5A91D]",
};

// primary pakai inline style karena Tailwind arbitrary background tidak selalu di-purge
const primaryBg = "#F5A91D";

const sizes = {
    sm: "px-3 py-1.5 text-xs",
    md: "px-4 py-2.5 text-sm",
    lg: "px-4 py-3 text-sm",
};
</script>

<template>
    <!-- Inertia Link (navigasi) -->
    <Link
        v-if="href"
        :href="href"
        :class="[
            'inline-flex items-center justify-center gap-2 font-semibold rounded-lg',
            'transition focus:outline-none focus:ring-2 focus:ring-offset-1',
            variants[variant],
            sizes[size],
        ]"
        :style="variant === 'primary' ? `background-color: ${primaryBg};` : ''"
    >
        <slot />
    </Link>

    <!-- Button biasa -->
    <button
        v-else
        type="button"
        v-bind="$attrs"
        :disabled="disabled || loading"
        :class="[
            'inline-flex items-center justify-center gap-2 font-semibold rounded-lg',
            'transition focus:outline-none focus:ring-2 focus:ring-offset-1',
            'disabled:opacity-60 disabled:cursor-not-allowed',
            variants[variant],
            sizes[size],
        ]"
        :style="variant === 'primary' ? `background-color: ${primaryBg};` : ''"
    >
        <svg
            v-if="loading"
            class="animate-spin w-4 h-4"
            xmlns="http://www.w3.org/2000/svg"
            fill="none"
            viewBox="0 0 24 24"
        >
            <circle
                class="opacity-25"
                cx="12"
                cy="12"
                r="10"
                stroke="currentColor"
                stroke-width="4"
            />
            <path
                class="opacity-75"
                fill="currentColor"
                d="M4 12a8 8 0 018-8v8z"
            />
        </svg>
        <slot />
    </button>
</template>
