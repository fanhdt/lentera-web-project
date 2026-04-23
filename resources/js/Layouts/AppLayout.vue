<!-- resources/js/Layouts/AppLayout.vue -->
<script setup>
import { computed, ref, onMounted, onUnmounted } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { useAuth } from "@/Composables/useAuth";
import AppAlert from "@/Components/Common/AppAlert.vue";
import { Images, ICONS } from "@/Utils/helper";

// ─── Auth & Page ─────────────────────────────────────────────────────────────
const { user, isSuperAdmin } = useAuth();
const page = usePage();
const flash = computed(() => page.props.flash);

// ─── Sidebar State ────────────────────────────────────────────────────────────
const isCollapsed = ref(false);
const isMobile = ref(false);
const mobileOpen = ref(false);

const MOBILE_BREAKPOINT = 1024;

function checkMobile() {
    isMobile.value = window.innerWidth < MOBILE_BREAKPOINT;
    if (!isMobile.value) mobileOpen.value = false;
}

onMounted(() => {
    checkMobile();
    window.addEventListener("resize", checkMobile);
    window.addEventListener("keydown", onKeydown);
});
onUnmounted(() => {
    window.removeEventListener("resize", checkMobile);
    window.removeEventListener("keydown", onKeydown);
});

function onKeydown(e) {
    if (e.key === "Escape") {
        if (mobileOpen.value) mobileOpen.value = false;
    }
}

function toggleSidebar() {
    if (isMobile.value) {
        mobileOpen.value = !mobileOpen.value;
    } else {
        isCollapsed.value = !isCollapsed.value;
    }
}

function closeMobile() {
    mobileOpen.value = false;
}

// Mobile: cegah Link navigate langsung, tutup sidebar dulu,
// tunggu animasi slide-out (300ms) selesai, baru navigate.
function handleNavClick(e, href) {
    if (!isMobile.value) return; // desktop: Link bekerja normal

    e.preventDefault();
    mobileOpen.value = false;

    setTimeout(() => {
        router.visit(href);
    }, 300); // harus sama dengan durasi transition sidebar
}

// ─── Navigation ──────────────────────────────────────────────────────────────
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

const navItems = computed(() => {
    if (isSuperAdmin.value) {
        return [
            {
                label: "Dashboard",
                href: route("super-admin.dashboard"),
                icon: ICONS.home,
            },
            {
                label: "Kelola Lab",
                href: route("super-admin.labs.index"),
                icon: ICONS.lab,
            },
            {
                label: "Pengguna",
                href: route("super-admin.users.index"),
                icon: ICONS.users,
            },
        ];
    }

    const items = [
        { label: "Dashboard", href: route("dashboard"), icon: ICONS.home },
        {
            label: "Booking Lab",
            href: route("bookings.index"),
            icon: ICONS.calendar,
        },
        {
            label: "Booking Saya",
            href: route("bookings.my"),
            icon: ICONS.check,
        },
        { label: "Pesanan Saya", href: route("orders.my"), icon: ICONS.order },
    ];

    const labId = user.value?.labs?.[0]?.id ?? null;
    if (user.value?.role === "lab_admin" && labId) {
        items.push(
            {
                label: "Kelola User",
                href: route("lab-admin.users.index", labId),
                icon: ICONS.users,
            },
            {
                label: "Kelola Booking",
                href: route("lab-admin.bookings.index", labId),
                icon: ICONS.clipboard,
            },
            {
                label: "Kelola Layanan",
                href: route("lab-admin.services.index", labId),
                icon: ICONS.cog,
            },
            {
                label: "Kelola Pesanan",
                href: route("lab-admin.orders.index", labId),
                icon: ICONS.inbox,
            },
        );
    }

    return items;
});

// ─── User helpers ─────────────────────────────────────────────────────────────
const userInitial = computed(
    () => user.value?.name?.charAt(0)?.toUpperCase() ?? "?",
);
const userRoleFmt = computed(() => user.value?.role?.replace(/_/g, " ") ?? "");

// ─── Sidebar width tokens ─────────────────────────────────────────────────────
const RAIL_W = 64;
const EXPANDED_W = 240;
</script>

<template>
    <div class="min-h-screen" style="background-color: #f5f5f3">
        <!-- ═══════════════════════════════════════════════════════════════════
             MOBILE BACKDROP
        ════════════════════════════════════════════════════════════════════ -->
        <Transition
            enter-active-class="transition-opacity duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="mobileOpen"
                class="fixed inset-0 z-30 lg:hidden"
                style="
                    background-color: rgba(6, 6, 6, 0.55);
                    backdrop-filter: blur(2px);
                "
                aria-hidden="true"
                @click="closeMobile"
            />
        </Transition>

        <!-- ═══════════════════════════════════════════════════════════════════
             SIDEBAR
        ════════════════════════════════════════════════════════════════════ -->
        <aside
            class="fixed inset-y-0 left-0 z-40 flex flex-col overflow-hidden"
            style="
                background-color: #060606;
                transition:
                    width 300ms cubic-bezier(0.4, 0, 0.2, 1),
                    transform 300ms cubic-bezier(0.4, 0, 0.2, 1);
            "
            :style="{
                width: isMobile
                    ? `${EXPANDED_W}px`
                    : isCollapsed
                      ? `${RAIL_W}px`
                      : `${EXPANDED_W}px`,
                transform:
                    isMobile && !mobileOpen
                        ? 'translateX(-100%)'
                        : 'translateX(0)',
            }"
            role="navigation"
            aria-label="Sidebar navigasi"
        >
            <!-- ── Header ── -->
            <div
                class="flex items-center shrink-0 px-3"
                style="
                    height: 56px;
                    border-bottom: 1px solid rgba(255, 255, 255, 0.07);
                    overflow: hidden;
                "
            >
                <div
                    class="flex items-center gap-2.5 flex-1 min-w-0 transition-all duration-300"
                >
                    <div
                        class="shrink-0 flex items-center justify-center"
                        :style="{
                            width: isCollapsed && !isMobile ? '40px' : '32px',
                            height: isCollapsed && !isMobile ? '40px' : '32px',
                            transition: 'all 300ms',
                        }"
                    >
                        <img
                            v-if="Images?.logo"
                            :src="Images.logo"
                            class="rounded-md object-contain w-full h-full"
                            alt="Lentera"
                        />
                        <span
                            v-else
                            class="w-full h-full rounded-lg flex items-center justify-center font-bold text-sm"
                            style="background-color: #f5a91d; color: #060606"
                            >L</span
                        >
                    </div>

                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        enter-from-class="opacity-0 -translate-x-2"
                        enter-to-class="opacity-100 translate-x-0"
                        leave-active-class="transition-all duration-150 ease-in"
                        leave-from-class="opacity-100 translate-x-0"
                        leave-to-class="opacity-0 -translate-x-2"
                    >
                        <span
                            v-if="!isCollapsed || isMobile"
                            class="font-bold text-white text-base tracking-tight truncate"
                            >Lentera</span
                        >
                    </Transition>
                </div>

                <!-- Close button (mobile only) -->
                <button
                    v-if="isMobile"
                    class="w-7 h-7 flex items-center justify-center rounded-lg transition-all shrink-0 ml-1"
                    style="color: rgba(255, 255, 255, 0.4)"
                    aria-label="Tutup sidebar"
                    @click="closeMobile"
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

            <!-- ── Nav items ── -->
            <nav
                class="flex-1 overflow-y-auto overflow-x-hidden py-2"
                :class="isCollapsed && !isMobile ? 'px-2' : 'px-3'"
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
                            :class="[
                                isCollapsed && !isMobile
                                    ? 'w-10 h-10 justify-center mx-auto'
                                    : 'gap-3 px-3 py-2.5',
                            ]"
                            :style="
                                isActive(item.href)
                                    ? 'background-color: #F5A91D; color: #060606;'
                                    : 'color: rgba(255,255,255,0.5);'
                            "
                            :class-fallback="
                                !isActive(item.href)
                                    ? 'hover:bg-white/6 hover:text-white'
                                    : ''
                            "
                            @click="(e) => handleNavClick(e, item.href)"
                        >
                            <svg
                                class="shrink-0"
                                style="
                                    width: 18px;
                                    height: 18px;
                                    min-width: 18px;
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
                                    v-if="!isCollapsed || isMobile"
                                    class="text-sm font-medium truncate flex-1"
                                    >{{ item.label }}</span
                                >
                            </Transition>

                            <span
                                v-if="
                                    isActive(item.href) &&
                                    (!isCollapsed || isMobile)
                                "
                                class="ml-auto w-1.5 h-1.5 rounded-full shrink-0"
                                style="background-color: #060606; opacity: 0.4"
                            />
                        </Link>

                        <!-- Tooltip (collapsed desktop only) -->
                        <Teleport to="body">
                            <div
                                v-if="isCollapsed && !isMobile"
                                class="pointer-events-none fixed z-50 px-2.5 py-1 rounded-lg text-xs font-medium whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity duration-150"
                                style="
                                    background-color: #1a1a1a;
                                    color: white;
                                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
                                    left: 76px;
                                "
                            >
                                {{ item.label }}
                                <span
                                    class="absolute right-full top-1/2 -translate-y-1/2 border-4 border-transparent"
                                    style="border-right-color: #1a1a1a"
                                />
                            </div>
                        </Teleport>
                    </div>
                </div>
            </nav>

            <!-- ── User + Logout ── -->
            <div
                class="shrink-0 py-3"
                :class="isCollapsed && !isMobile ? 'px-2' : 'px-3'"
                style="border-top: 1px solid rgba(255, 255, 255, 0.07)"
            >
                <Transition
                    enter-active-class="transition-all duration-200 ease-out"
                    enter-from-class="opacity-0"
                    enter-to-class="opacity-100"
                    leave-active-class="transition-all duration-100 ease-in"
                    leave-from-class="opacity-100"
                    leave-to-class="opacity-0"
                >
                    <div
                        v-if="!isCollapsed || isMobile"
                        class="flex items-center gap-3 px-3 py-2 rounded-xl mb-1"
                    >
                        <div
                            class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm shrink-0"
                            style="background-color: #f5a91d; color: #060606"
                        >
                            {{ userInitial }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-white truncate">
                                {{ user?.name }}
                            </p>
                            <p
                                class="text-xs capitalize truncate"
                                style="color: rgba(255, 255, 255, 0.35)"
                            >
                                {{ userRoleFmt }}
                            </p>
                        </div>
                    </div>
                </Transition>

                <div class="relative group">
                    <button
                        class="transition-all duration-150 outline-none focus-visible:ring-2 focus-visible:ring-red-400 flex items-center rounded-xl"
                        :class="[
                            isCollapsed && !isMobile
                                ? 'w-10 h-10 justify-center mx-auto'
                                : 'w-full gap-2.5 px-3 py-2.5 text-sm',
                        ]"
                        style="color: rgba(255, 255, 255, 0.4)"
                        aria-label="Keluar dari aplikasi"
                        @mouseenter="
                            (e) =>
                                (e.currentTarget.style.cssText +=
                                    '; background-color: rgba(239,68,68,0.12); color: rgb(248,113,113);')
                        "
                        @mouseleave="
                            (e) => {
                                e.currentTarget.style.backgroundColor = '';
                                e.currentTarget.style.color =
                                    'rgba(255,255,255,0.4)';
                            }
                        "
                        @click="logout"
                    >
                        <svg
                            class="w-4 h-4 shrink-0"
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
                            <span v-if="!isCollapsed || isMobile">Keluar</span>
                        </Transition>
                    </button>

                    <div
                        v-if="isCollapsed && !isMobile"
                        class="pointer-events-none absolute left-full top-1/2 -translate-y-1/2 ml-3 px-2.5 py-1 rounded-lg text-xs font-medium whitespace-nowrap opacity-0 group-hover:opacity-100 transition-opacity duration-150"
                        style="
                            background-color: #1a1a1a;
                            color: white;
                            z-index: 50;
                            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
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

        <!-- ═══════════════════════════════════════════════════════════════════
             MAIN CONTENT
        ════════════════════════════════════════════════════════════════════ -->
        <div
            class="flex flex-col min-h-screen"
            :style="{
                paddingLeft: isMobile
                    ? '0'
                    : isCollapsed
                      ? `${RAIL_W}px`
                      : `${EXPANDED_W}px`,
                transition: 'padding-left 300ms cubic-bezier(0.4, 0, 0.2, 1)',
            }"
        >
            <!-- ── Topbar ── -->
            <header
                class="sticky top-0 z-20 flex items-center gap-3 px-4 md:px-6"
                style="
                    height: 56px;
                    background-color: white;
                    border-bottom: 1px solid #ebebeb;
                    box-shadow: 0 1px 0 rgba(0, 0, 0, 0.04);
                "
            >
                <button
                    class="w-8 h-8 flex items-center justify-center rounded-lg transition-all duration-150 shrink-0 outline-none focus-visible:ring-2 focus-visible:ring-amber-400 hover:bg-gray-100 hover:text-gray-800"
                    style="color: #6b7280"
                    aria-label="Toggle sidebar"
                    @click="toggleSidebar"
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
                    style="background-color: #f5a91d; color: #060606"
                    :title="user?.name"
                >
                    {{ userInitial }}
                </div>
            </header>

            <!-- ── Flash alerts ── -->
            <div
                v-if="flash?.success || flash?.error"
                class="px-4 md:px-6 pt-4"
            >
                <AppAlert
                    type="success"
                    :message="flash?.success"
                    class="mb-2"
                />
                <AppAlert type="error" :message="flash?.error" class="mb-2" />
            </div>

            <!-- ── Page content ── -->
            <main class="flex-1 px-4 md:px-6 py-5 md:py-6">
                <slot />
            </main>
        </div>
    </div>
</template>
