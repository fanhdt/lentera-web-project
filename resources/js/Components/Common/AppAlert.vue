<!-- resources/js/Components/Common/AppAlert.vue -->
<script setup>
defineProps({
    type: {
        type: String,
        default: "info",
        validator: (v) => ["success", "error", "warning", "info"].includes(v),
    },
    message: String,
});

const styles = {
    success: "bg-green-50 border-green-300 text-green-800",
    error: "bg-red-50 border-red-300 text-red-800",
    warning: "bg-yellow-50 border-yellow-300 text-yellow-800",
    info: "bg-blue-50 border-blue-300 text-blue-800",
};

const icons = {
    success: "✓",
    error: "✕",
    warning: "⚠",
    info: "ℹ",
};
</script>

<template>
    <div
        v-if="message"
        :class="[
            'flex items-start gap-3 p-4 rounded-lg border text-sm',
            styles[type],
        ]"
    >
        <span class="font-bold shrink-0">{{ icons[type] }}</span>
        <span>{{ message }}</span>
    </div>
</template>
