<!-- resources/js/Components/Common/AppBadge.vue -->
<script setup>
defineProps({
    variant: {
        type: String,
        default: "gray",
        validator: (v) =>
            [
                "green",
                "red",
                "yellow",
                "blue",
                "gray",
                "success",
                "danger",
                "info",
                "default",
            ].includes(v),
    },
});

const styles = {
    green: "bg-green-100 text-green-700",
    red: "bg-red-100 text-red-700",
    yellow: "bg-yellow-100 text-yellow-700",
    blue: "bg-blue-100 text-blue-700",
    gray: "bg-gray-100 text-gray-600",
    // tambahkan ini ↓
    success: "bg-green-100 text-green-700",
    danger: "bg-red-100 text-red-700",
    info: "bg-blue-100 text-blue-700",
    default: "bg-gray-100 text-gray-600",
};
</script>

<template>
    <span
        :class="[
            'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium',
            styles[variant],
        ]"
    >
        <slot />
    </span>
</template>
