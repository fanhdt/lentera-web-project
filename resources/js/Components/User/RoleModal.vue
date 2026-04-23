<!-- resources/js/Components/User/RoleModal.vue -->
<script setup>
import AppButton from "../Common/AppButton.vue";

AppButton;

const props = defineProps({
    show: Boolean,
    user: Object,
    labs: Array,
    form: Object,
});

const emit = defineEmits(["close", "submit"]);
</script>

<template>
    <Teleport to="body">
        <Transition name="fade">
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                style="background: rgba(0, 0, 0, 0.4)"
                @click.self="$emit('close')"
            >
                <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
                    <!-- Header -->
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">
                                Edit Role
                            </h2>
                            <p class="text-sm text-gray-400 mt-0.5">
                                {{ user?.name }}
                            </p>
                        </div>
                        <button
                            class="text-gray-400 hover:text-gray-600 text-xl leading-none"
                            @click="$emit('close')"
                        >
                            ✕
                        </button>
                    </div>

                    <!-- Form -->
                    <div class="space-y-4">
                        <!-- Pilih Role -->
                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-gray-700"
                                >Role</label
                            >
                            <div class="flex gap-3">
                                <!-- Card pilihan role -->
                                <label
                                    v-for="option in [
                                        {
                                            value: 'user',
                                            label: 'User',
                                            desc: 'Dapat booking & order',
                                            icon: '👤',
                                        },
                                        {
                                            value: 'lab_admin',
                                            label: 'Lab Admin',
                                            desc: 'Kelola lab yang di-assign',
                                            icon: '🏢',
                                        },
                                    ]"
                                    :key="option.value"
                                    :class="[
                                        'flex-1 flex flex-col gap-1 p-3 rounded-xl border-2 cursor-pointer transition',
                                        form.role === option.value
                                            ? 'border-indigo-500 bg-indigo-50'
                                            : 'border-gray-200 hover:border-gray-300',
                                    ]"
                                >
                                    <input
                                        v-model="form.role"
                                        type="radio"
                                        :value="option.value"
                                        class="hidden"
                                    />
                                    <span class="text-xl">{{
                                        option.icon
                                    }}</span>
                                    <span
                                        class="text-sm font-medium text-gray-800"
                                        >{{ option.label }}</span
                                    >
                                    <span class="text-xs text-gray-400">{{
                                        option.desc
                                    }}</span>
                                </label>
                            </div>
                            <p
                                v-if="form.errors.role"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.role }}
                            </p>
                        </div>

                        <!-- Pilih Lab (hanya muncul kalau role = lab_admin) -->
                        <Transition name="slide">
                            <div
                                v-if="form.role === 'lab_admin'"
                                class="flex flex-col gap-1.5"
                            >
                                <label
                                    class="text-sm font-medium text-gray-700"
                                >
                                    Assign ke Lab
                                    <span class="text-gray-400 font-normal"
                                        >(bisa lebih dari satu)</span
                                    >
                                </label>

                                <div
                                    class="border border-gray-200 rounded-xl divide-y divide-gray-100 max-h-48 overflow-y-auto"
                                >
                                    <label
                                        v-for="lab in labs"
                                        :key="lab.id"
                                        class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer transition"
                                    >
                                        <input
                                            v-model="form.lab_ids"
                                            type="checkbox"
                                            :value="lab.id"
                                            class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                        />
                                        <span class="text-sm text-gray-700">{{
                                            lab.name
                                        }}</span>
                                    </label>

                                    <div
                                        v-if="!labs?.length"
                                        class="px-4 py-3 text-sm text-gray-400 text-center"
                                    >
                                        Belum ada lab aktif.
                                    </div>
                                </div>

                                <p
                                    v-if="form.errors.lab_ids"
                                    class="text-xs text-red-500"
                                >
                                    {{ form.errors.lab_ids }}
                                </p>
                            </div>
                        </Transition>
                    </div>

                    <!-- Actions -->
                    <div
                        class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100"
                    >
                        <AppButton variant="secondary" @click="$emit('close')">
                            Batal
                        </AppButton>
                        <AppButton
                            :loading="form.processing"
                            @click="$emit('submit')"
                        >
                            Simpan
                        </AppButton>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-enter-active,
.slide-leave-active {
    transition: all 0.2s ease;
}
.slide-enter-from,
.slide-leave-to {
    opacity: 0;
    transform: translateY(-6px);
}
</style>
