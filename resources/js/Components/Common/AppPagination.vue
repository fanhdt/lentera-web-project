<!-- resources/js/Components/Common/AppPagination.vue -->
<script setup>
import { Link } from "@inertiajs/vue3";

// `links` adalah format pagination dari Laravel:
// [{ url, label, active }]
defineProps({
    links: {
        type: Array,
        required: true,
    },
    meta: {
        type: Object, // { from, to, total }
        required: true,
    },
});
</script>

<template>
    <div class="flex items-center justify-between px-1 py-3">
        <p class="text-sm text-gray-500">
            Menampilkan
            <span class="font-medium">{{ meta.from }}–{{ meta.to }}</span>
            dari
            <span class="font-medium">{{ meta.total }}</span>
            data
        </p>

        <div class="flex gap-1">
            <template v-for="link in links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    :class="[
                        'px-3 py-1.5 text-sm rounded-lg border transition',
                        link.active
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'border-gray-200 text-gray-600 hover:bg-gray-50',
                    ]"
                    v-html="link.label"
                />
                <span
                    v-else
                    class="px-3 py-1.5 text-sm text-gray-300 cursor-not-allowed"
                    v-html="link.label"
                />
            </template>
        </div>
    </div>
</template>
