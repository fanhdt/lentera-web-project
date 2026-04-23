<script setup>
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";

const page = usePage();
const flash = computed(() => page.props.flash);
</script>

<template>
    <div>
        <div
            v-if="flash.success"
            class="mb-4 p-4 bg-green-100 border border-green-300 text-green-800 rounded-lg"
        >
            {{ flash.success }}
        </div>

        <div
            v-if="flash.error"
            class="mb-4 p-4 bg-red-100 border border-red-300 text-red-800 rounded-lg"
        >
            {{ flash.error }}
        </div>
    </div>
</template>
