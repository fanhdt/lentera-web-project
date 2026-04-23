<!-- resources/js/Components/Common/AppSearch.vue -->
<!--
  Search bar dengan debounce bawaan.
  Kenapa debounce? Agar tidak flood request ke server
  setiap user ketik satu huruf.
-->
<script setup>
import { ref, watch } from "vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    modelValue: String,
    placeholder: {
        type: String,
        default: "Cari...",
    },
    routeName: {
        type: String,
        required: true,
    },
});

const emit = defineEmits(["update:modelValue"]);
const search = ref(props.modelValue ?? "");
let timeout = null;

watch(search, (val) => {
    clearTimeout(timeout);
    timeout = setTimeout(() => {
        router.get(
            route(props.routeName),
            { search: val },
            { preserveState: true, replace: true },
        );
    }, 400); // debounce 400ms
    emit("update:modelValue", val);
});
</script>

<template>
    <div class="relative">
        <span
            class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"
            >🔍</span
        >
        <input
            v-model="search"
            type="text"
            :placeholder="placeholder"
            class="pl-9 pr-4 py-2 text-sm border border-gray-200 rounded-lg w-full focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent hover:border-gray-300 transition"
        />
    </div>
</template>
