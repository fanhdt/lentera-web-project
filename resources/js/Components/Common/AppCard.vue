<!-- resources/js/Components/Common/AppCard.vue -->
<script setup>
defineProps({
    title: { type: String, default: "" },
    padding: { type: String, default: "normal" }, // normal | none
});
</script>

<template>
    <div
        class="bg-white rounded-2xl overflow-hidden"
        style="
            box-shadow:
                0 1px 3px rgba(0, 0, 0, 0.06),
                0 1px 2px rgba(0, 0, 0, 0.04);
        "
    >
        <!-- Header -->
        <div
            v-if="title || $slots.action"
            class="flex items-center justify-between px-5 py-4"
            style="border-bottom: 1px solid #f3f4f6"
        >
            <h3 class="text-sm font-semibold" style="color: #060606">
                {{ title }}
            </h3>
            <slot name="action" />
        </div>

        <!-- Body -->
        <div :class="padding === 'none' ? '' : 'px-5 py-4'">
            <slot />
        </div>
    </div>
</template>
