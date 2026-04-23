<script setup>
import { ref, watch } from "vue";

const props = defineProps({
    modelValue: { type: String, default: "" },
    placeholder: { type: String, default: "Search..." },
    debounce: { type: Number, default: 300 },
});

const emit = defineEmits(["update:modelValue"]);

const inputVal = ref(props.modelValue);
let timer = null;

watch(
    () => props.modelValue,
    (v) => {
        if (v !== inputVal.value) inputVal.value = v;
    },
);

function onInput(e) {
    inputVal.value = e.target.value;
    clearTimeout(timer);
    timer = setTimeout(() => {
        emit("update:modelValue", inputVal.value);
    }, props.debounce);
}

function clear() {
    inputVal.value = "";
    emit("update:modelValue", "");
}
</script>

<template>
    <div class="relative">
        <!-- Search icon -->
        <div
            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
        >
            <svg
                class="w-4 h-4 text-gray-400"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                />
            </svg>
        </div>

        <input
            :value="inputVal"
            type="text"
            :placeholder="placeholder"
            class="block w-full rounded-lg border border-gray-200 bg-gray-50 py-2 pl-9 pr-8 text-sm text-gray-700 placeholder-gray-400 focus:border-indigo-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-100 transition-colors"
            @input="onInput"
        />

        <!-- Clear button -->
        <button
            v-if="inputVal"
            class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-gray-400 hover:text-gray-600"
            @click="clear"
            type="button"
        >
            <svg
                class="w-4 h-4"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M6 18L18 6M6 6l12 12"
                />
            </svg>
        </button>
    </div>
</template>
