<script setup>
import { computed, ref, onMounted, onUnmounted } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { useAuth } from "@/Composables/useAuth";
import AppAlert from "@/Components/Common/AppAlert.vue";
import { Images, ICONS } from "@/Utils/helper";
import { getNavItems } from "@/Config/navigation";
import { useCart } from "@/Composables/useCart";

const { user, isSuperAdmin } = useAuth();
const page = usePage();
const { items, totalItems } = useCart();
const flash = computed(() => page.props.flash);

// ─── Sidebar State ────────────────────────────────────────────────────────────
const isCollapsed = ref(false);
const isMobile = ref(false);
const isSidebarOpen = ref(false);

const MOBILE_BREAKPOINT = 1024;
const SIDEBAR_DURATION = 280;

function checkMobile() {
    isMobile.value = window.innerWidth < MOBILE_BREAKPOINT;
    if (!isMobile.value) isSidebarOpen.value = false;
}

onMounted(() => {
    const serverCart = page.props.cart ?? {};
    checkMobile();
    window.addEventListener("resize", checkMobile);
    window.addEventListener("keydown", handleKeydown);
});
onUnmounted(() => {
    window.removeEventListener("resize", checkMobile);
    window.removeEventListener("keydown", handleKeydown);
});

function handleKeydown(e) {
    if (e.key === "Escape" && isSidebarOpen.value) isSidebarOpen.value = false;
}

function toggleSidebar(e) {
    e?.stopPropagation();
    if (isMobile.value) {
        isSidebarOpen.value = !isSidebarOpen.value;
    } else {
        isCollapsed.value = !isCollapsed.value;
    }
}

function closeOverlay() {
    isSidebarOpen.value = false;
}

// Mobile: sidebar tetap terbuka saat navigasi
// Desktop rail: navigasi langsung tanpa membuka sidebar
function handleNavClick(e) {
    e?.stopPropagation();
    // tidak mengubah state sidebar sama sekali
}

function logout() {
    router.post(route("logout"));
}

function isActive(href) {
    if (!href || href === "#") return false;
    try {
        return page.url.startsWith(new URL(href).pathname);
    } catch {
        return page.url.startsWith(href);
    }
}

// route di-pass sebagai parameter karena navItems.js bukan Vue component
const navItems = computed(() =>
    getNavItems({ user: user.value, isSuperAdmin: isSuperAdmin.value, route }),
);

const userInitial = computed(
    () => user.value?.name?.charAt(0)?.toUpperCase() ?? "?",
);
const userRoleFmt = computed(() => user.value?.role?.replace(/_/g, " ") ?? "");

// ─── Layout dimensions ────────────────────────────────────────────────────────
const RAIL_W = 64;
const EXPANDED_W = 240;

const isRail = computed(() => isCollapsed.value && !isMobile.value);
const sidebarWidth = computed(
    () =>
        `${isMobile.value ? EXPANDED_W : isCollapsed.value ? RAIL_W : EXPANDED_W}px`,
);
const sidebarTransform = computed(() =>
    isMobile.value && !isSidebarOpen.value
        ? "translateX(-100%)"
        : "translateX(0)",
);
const contentPadding = computed(() =>
    isMobile.value ? "0" : `${isCollapsed.value ? RAIL_W : EXPANDED_W}px`,
);
</script>

<template>
    <div class="min-h-screen" style="background: #f5f5f3">
        <!-- ── Mobile Overlay ─────────────────────────────────────────── -->
        <Transition
            enter-active-class="transition-opacity duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isMobile && isSidebarOpen"
                class="fixed inset-0 z-30 lg:hidden"
                style="
                    background: rgba(6, 6, 6, 0.55);
                    backdrop-filter: blur(2px);
                "
                aria-hidden="true"
                @click="closeOverlay"
            />
        </Transition>

        <!-- ── Sidebar ────────────────────────────────────────────────── -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex flex-col overflow-hidden"
            :style="{
                width: sidebarWidth,
                transform: sidebarTransform,
                background: '#060606',
                borderRight: '1px solid rgba(255,255,255,.06)',
                transition: `width ${SIDEBAR_DURATION}ms cubic-bezier(.4,0,.2,1), transform ${SIDEBAR_DURATION}ms cubic-bezier(.4,0,.2,1)`,
            }"
            role="navigation"
            aria-label="Sidebar navigasi"
        >
            <!-- Header -->
            <div
                class="flex items-center shrink-0 px-3 gap-2"
                style="
                    height: 56px;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
                    overflow: hidden;
                "
            >
                <Link
                    :href="route('home')"
                    class="flex items-center gap-2.5 flex-1 min-w-0"
                    @click.stop
                >
                    <!-- Ikon logo Lentera (selalu tampil) -->
                    <div
                        class="shrink-0 rounded-lg overflow-hidden flex items-center justify-center transition-all duration-300"
                        :style="{
                            width: isRail ? '36px' : '28px',
                            height: isRail ? '36px' : '28px',
                        }"
                    >
                        <img
                            v-if="Images?.logo"
                            :src="Images.logo"
                            class="w-full h-full object-contain"
                            alt="Lentera"
                        />
                        <span
                            v-else
                            class="w-full h-full flex items-center justify-center font-bold text-sm"
                            style="background: #f5a91d; color: #060606"
                            >L</span
                        >
                    </div>
                    <!-- Logo UPI sebagai pengganti teks (hanya muncul jika tidak collapsed) -->
                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        enter-from-class="opacity-0 -translate-x-1"
                        enter-to-class="opacity-100 translate-x-0"
                        leave-active-class="transition-all duration-100 ease-in"
                        leave-from-class="opacity-100"
                        leave-to-class="opacity-0"
                    >
                        <div
                            v-if="!isRail && Images?.upi"
                            class="flex items-center"
                        >
                            <img
                                :src="Images.upi"
                                class="h-32 w-auto object-contain"
                                alt="UPI"
                            />
                        </div>
                    </Transition>
                </Link>

                <!-- Mobile close -->
                <button
                    v-if="isMobile"
                    class="w-7 h-7 flex items-center justify-center rounded-lg transition-colors shrink-0 hover:bg-white/10"
                    style="color: rgba(255, 255, 255, 0.35)"
                    aria-label="Tutup sidebar"
                    @click.stop="isSidebarOpen = false"
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        v-html="ICONS.x"
                    />
                </button>
            </div>

            <!-- Nav -->
            <nav
                class="flex-1 overflow-y-auto overflow-x-hidden py-2"
                :class="isRail ? 'px-1.5' : 'px-2'"
                aria-label="Menu navigasi"
            >
                <div class="flex flex-col gap-0.5">
                    <div
                        v-for="item in navItems"
                        :key="item.label"
                        class="relative group"
                    >
                        <Link
                            :href="item.href"
                            :aria-label="item.label"
                            class="flex items-center rounded-xl transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                            :class="
                                isRail
                                    ? 'w-10 h-10 justify-center mx-auto'
                                    : 'gap-3 px-3 py-2.5'
                            "
                            :style="
                                isActive(item.href)
                                    ? 'background:#F5A91D;color:#060606;box-shadow:0 2px 8px rgba(245,169,29,.2)'
                                    : 'color:rgba(255,255,255,.45)'
                            "
                            @click.stop="handleNavClick"
                            @mouseenter="
                                (e) => {
                                    if (!isActive(item.href)) {
                                        e.currentTarget.style.background =
                                            'rgba(255,255,255,.06)';
                                        e.currentTarget.style.color =
                                            'rgba(255,255,255,.85)';
                                    }
                                }
                            "
                            @mouseleave="
                                (e) => {
                                    if (!isActive(item.href)) {
                                        e.currentTarget.style.background = '';
                                        e.currentTarget.style.color =
                                            'rgba(255,255,255,.45)';
                                    }
                                }
                            "
                        >
                            <svg
                                class="shrink-0"
                                style="
                                    width: 17px;
                                    height: 17px;
                                    min-width: 17px;
                                "
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                v-html="item.icon"
                            />
                            <Transition
                                enter-active-class="transition-all duration-200 ease-out delay-75"
                                enter-from-class="opacity-0"
                                enter-to-class="opacity-100"
                                leave-active-class="transition-all duration-100 ease-in"
                                leave-from-class="opacity-100"
                                leave-to-class="opacity-0"
                            >
                                <span
                                    v-if="!isRail"
                                    class="text-[13px] font-medium truncate flex-1"
                                >
                                    {{ item.label }}
                                </span>
                            </Transition>
                            <span
                                v-if="isActive(item.href) && !isRail"
                                class="ml-auto w-1.5 h-1.5 rounded-full shrink-0"
                                style="background: #060606; opacity: 0.4"
                            />
                        </Link>

                        <!-- Rail tooltip — posisi mengikuti elemen via CSS -->
                        <div
                            v-if="isRail"
                            class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 px-2.5 py-1 rounded-lg text-xs font-medium whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity duration-150 delay-75 z-50"
                            style="
                                background: #1a1a1a;
                                color: rgba(255, 255, 255, 0.9);
                                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
                            "
                        >
                            {{ item.label }}
                            <span
                                class="absolute right-full top-1/2 -translate-y-1/2 border-4 border-transparent"
                                style="border-right-color: #1a1a1a"
                            />
                        </div>
                    </div>
                </div>
            </nav>

            <!-- User + Logout -->
            <div
                class="shrink-0 py-2"
                :class="isRail ? 'px-1.5' : 'px-2'"
                style="border-top: 1px solid rgba(255, 255, 255, 0.06)"
            >
                <!-- User info -->
                <Transition
                    enter-active-class="transition-all duration-200 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-all duration-100 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="!isRail"
                        class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl mb-1"
                        style="background: rgba(255, 255, 255, 0.04)"
                    >
                        <div
                            class="w-7 h-7 rounded-full flex items-center justify-center font-bold text-xs shrink-0"
                            style="background: #f5a91d; color: #060606"
                        >
                            {{ userInitial }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p
                                class="text-[13px] font-semibold text-white truncate leading-tight"
                            >
                                {{ user?.name }}
                            </p>
                            <p
                                class="text-[11px] capitalize truncate mt-0.5"
                                style="color: rgba(255, 255, 255, 0.3)"
                            >
                                {{ userRoleFmt }}
                            </p>
                        </div>
                    </div>
                </Transition>

                <!-- Logout -->
                <div class="relative group">
                    <button
                        class="transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-red-400 flex items-center rounded-xl"
                        :class="
                            isRail
                                ? 'w-10 h-10 justify-center mx-auto'
                                : 'w-full gap-2.5 px-3 py-2.5'
                        "
                        style="color: rgba(255, 255, 255, 0.35)"
                        aria-label="Keluar dari aplikasi"
                        @mouseenter="
                            (e) => {
                                e.currentTarget.style.background =
                                    'rgba(239,68,68,.1)';
                                e.currentTarget.style.color =
                                    'rgb(252,165,165)';
                            }
                        "
                        @mouseleave="
                            (e) => {
                                e.currentTarget.style.background = '';
                                e.currentTarget.style.color =
                                    'rgba(255,255,255,.35)';
                            }
                        "
                        @click="logout"
                    >
                        <svg
                            class="shrink-0"
                            style="width: 16px; height: 16px"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                            v-html="ICONS.logout"
                        />
                        <Transition
                            enter-active-class="transition-all duration-200 ease-out delay-75"
                            enter-from-class="opacity-0"
                            enter-to-class="opacity-100"
                            leave-active-class="transition-all duration-100 ease-in"
                            leave-from-class="opacity-100"
                            leave-to-class="opacity-0"
                        >
                            <span v-if="!isRail" class="text-[13px] font-medium"
                                >Keluar</span
                            >
                        </Transition>
                    </button>

                    <!-- Rail tooltip logout -->
                    <div
                        v-if="isRail"
                        class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 px-2.5 py-1 rounded-lg text-xs font-medium whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity duration-150 delay-75 z-50"
                        style="
                            background: #1a1a1a;
                            color: rgba(255, 255, 255, 0.9);
                            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.35);
                        "
                    >
                        Keluar
                        <span
                            class="absolute right-full top-1/2 -translate-y-1/2 border-4 border-transparent"
                            style="border-right-color: #1a1a1a"
                        />
                    </div>
                </div>
            </div>
        </aside>

        <!-- ── Main Content ───────────────────────────────────────────── -->
        <div
            class="flex flex-col min-h-screen"
            :style="{
                paddingLeft: contentPadding,
                transition: `padding-left ${SIDEBAR_DURATION}ms cubic-bezier(.4,0,.2,1)`,
            }"
        >
            <!-- Topbar -->
            <header
                class="sticky top-0 z-20 flex items-center gap-3 px-4 md:px-5"
                style="
                    height: 56px;
                    background: rgba(255, 255, 255, 0.97);
                    backdrop-filter: blur(8px);
                    border-bottom: 1px solid #ebebeb;
                "
            >
                <button
                    class="w-8 h-8 flex items-center justify-center rounded-lg transition-colors shrink-0 outline-none focus-visible:ring-2 focus-visible:ring-amber-400"
                    style="color: #9ca3af"
                    aria-label="Toggle sidebar"
                    @click.stop="toggleSidebar"
                    @mouseenter="
                        (e) => {
                            e.currentTarget.style.background = '#f3f4f6';
                            e.currentTarget.style.color = '#374151';
                        }
                    "
                    @mouseleave="
                        (e) => {
                            e.currentTarget.style.background = '';
                            e.currentTarget.style.color = '#9ca3af';
                        }
                    "
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                        v-html="ICONS.menu"
                    />
                </button>

                <div class="flex-1 min-w-0">
                    <slot name="header" />
                </div>

                <div
                    class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm shrink-0 cursor-default select-none"
                    style="background: #f5a91d; color: #060606"
                    :title="user?.name"
                >
                    {{ userInitial }}
                </div>
            </header>

            <!-- Flash -->
            <div
                v-if="flash?.success || flash?.error"
                class="px-4 md:px-6 pt-4 space-y-2"
            >
                <AppAlert type="success" :message="flash?.success" />
                <AppAlert type="error" :message="flash?.error" />
            </div>

            <!-- Page content -->
            <main class="flex-1 px-4 md:px-6 py-5 md:py-6">
                <slot />
            </main>
        </div>
    </div>
</template>
