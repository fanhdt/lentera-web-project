<script setup>
import { ref, computed } from "vue";
import { usePage, router, Link } from "@inertiajs/vue3";

// Menerima props dari AppLayout
defineProps({
    sidebarCollapsed: { type: Boolean, default: false },
});

// Emits untuk memberi tahu AppLayout kalau tombol hamburger diklik
const emit = defineEmits(["toggle-mobile-sidebar"]);

const page = usePage();
const user = computed(() => page.props.auth?.user);

const profileOpen = ref(false);

function logout() {
    router.post(route("logout"));
}
</script>

<template>
    <header
        class="sticky top-0 z-20 h-16 flex items-center justify-between bg-white/95 backdrop-blur border-b border-gray-100 px-4 sm:px-6 transition-all duration-300"
    >
        <div class="flex items-center gap-4">
            <button
                class="lg:hidden p-2 -ml-2 rounded-md text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                @click="emit('toggle-mobile-sidebar')"
                aria-label="Toggle menu"
            >
                <svg
                    class="w-6 h-6"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M4 6h16M4 12h16M4 18h16"
                    />
                </svg>
            </button>

            <div
                class="text-lg sm:text-xl font-semibold text-gray-800 truncate"
            >
                <slot name="title" />
            </div>
        </div>

        <div class="flex items-center gap-3">
            <div class="relative">
                <button
                    class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-50 transition-colors focus:outline-none"
                    @click="profileOpen = !profileOpen"
                >
                    <div
                        class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-sm font-bold text-indigo-700"
                    >
                        {{ user?.name?.charAt(0)?.toUpperCase() ?? "U" }}
                    </div>

                    <span
                        class="hidden md:block text-sm font-medium text-gray-700 max-w-[120px] truncate"
                    >
                        {{ user?.name ?? "User" }}
                    </span>

                    <svg
                        class="hidden md:block w-4 h-4 text-gray-400 transition-transform duration-200"
                        :class="profileOpen ? 'rotate-180' : ''"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M19 9l-7 7-7-7"
                        />
                    </svg>
                </button>

                <div
                    v-if="profileOpen"
                    @click="profileOpen = false"
                    class="fixed inset-0 z-40"
                ></div>

                <Transition name="dropdown">
                    <div
                        v-if="profileOpen"
                        class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-gray-100 py-1 z-50"
                    >
                        <div class="px-4 py-3 border-b border-gray-50 mb-1">
                            <p
                                class="text-sm font-medium text-gray-800 truncate"
                            >
                                {{ user?.name }}
                            </p>
                            <p class="text-xs text-gray-500 truncate">
                                {{ user?.email }}
                            </p>
                        </div>

                        <Link
                            href="#"
                            class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-indigo-600 transition-colors"
                            @click="profileOpen = false"
                        >
                            <svg
                                class="w-4 h-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                />
                            </svg>
                            My Profile
                        </Link>

                        <button
                            class="w-full flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors"
                            @click="logout"
                        >
                            <svg
                                class="w-4 h-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                                />
                            </svg>
                            Logout
                        </button>
                    </div>
                </Transition>
            </div>
        </div>
    </header>
</template>

<style scoped>
/* Animasi masuk dan keluar untuk dropdown */
.dropdown-enter-active {
    transition:
        opacity 0.15s ease-out,
        transform 0.15s ease-out;
}
.dropdown-leave-active {
    transition:
        opacity 0.1s ease-in,
        transform 0.1s ease-in;
}
.dropdown-enter-from,
.dropdown-leave-to {
    opacity: 0;
    transform: translateY(-10px) scale(0.95);
}
</style>
