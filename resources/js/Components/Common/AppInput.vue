<!-- resources/js/Components/Common/AppInput.vue -->
<script setup>
import { ref } from "vue";

defineProps({
    label: String,
    error: String,
    modelValue: [String, Number],
    showToggle: {
        type: Boolean,
        default: false,
    },
});

defineEmits(["update:modelValue"]);

const showPassword = ref(false);
</script>

<template>
    <div class="flex flex-col gap-1">
        <label v-if="label" class="text-sm font-medium text-[#060606]">
            {{ label }}
        </label>

        <div class="relative">
            <input
                v-bind="$attrs"
                :type="showToggle && showPassword ? 'text' : $attrs.type"
                :value="modelValue"
                :class="[
                    'w-full px-4 py-2.5 rounded-lg border text-sm transition text-[#060606]',
                    'focus:outline-none focus:ring-2 focus:border-transparent',
                    showToggle ? 'pr-10' : '',
                    error
                        ? 'border-red-400 bg-red-50'
                        : 'border-gray-300 bg-white hover:border-[#F5A91D]/60',
                ]"
                :style="!error ? '--tw-ring-color: #F5A91D;' : ''"
                style="--tw-ring-color: #f5a91d"
                @input="$emit('update:modelValue', $event.target.value)"
            />

            <!-- Password toggle -->
            <button
                v-if="showToggle"
                type="button"
                tabindex="-1"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#F5A91D] transition"
                @click="showPassword = !showPassword"
            >
                <svg
                    v-if="!showPassword"
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-4 h-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                    />
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                    />
                </svg>
                <svg
                    v-else
                    xmlns="http://www.w3.org/2000/svg"
                    class="w-4 h-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"
                    />
                </svg>
            </button>
        </div>

        <p v-if="error" class="text-xs text-red-500">{{ error }}</p>
    </div>
</template>
