<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { useAuth } from "@/Composables/useAuth";
import { computed } from "vue";
import DashboardStatsCard from "@/Components/Lab/DashboardStatsCard.vue";
import AppCard from "@/Components/Common/AppCard.vue";

// ── Props dari Inertia (backend) ─────────────────────────────────────────────
const props = defineProps({
    stats: {
        type: Array,
        default: () => [],
    },
    recentActivity: {
        type: Array,
        default: () => [],
    },
    quickActions: {
        type: Array,
        default: () => [],
    },
    ctaLink: {
        type: String,
        default: "/booking",
    },
    ctaLabel: {
        type: String,
        default: "Booking Sekarang",
    },
});

// ── Auth (hanya untuk nama & role badge — tidak untuk logika data) ────────────
const { user } = useAuth();

const role = computed(() => user?.value?.role ?? "user");

const roleLabel = computed(() => {
    if (role.value === "super_admin") return "⚡ Super Admin";
    if (role.value === "lab_admin") return "🛠 Lab Admin";
    return "👤 Pengguna";
});

// ── Greeting berdasarkan waktu lokal ─────────────────────────────────────────
const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 12) return "Selamat pagi";
    if (h < 17) return "Selamat siang";
    return "Selamat malam";
});

// ── Warna dot aktivitas ───────────────────────────────────────────────────────
const activityColor = (type) =>
    ({
        success: "#22c55e",
        info: "#F5A91D",
        warn: "#ef4444",
    })[type] ?? "#9ca3af";
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="space-y-5 pb-8">
            <!-- ── Hero greeting banner ───────────────────────────────── -->
            <div
                class="relative rounded-2xl overflow-hidden px-6 py-7 md:px-8 md:py-8"
                style="background: #060606"
            >
                <!-- Amber glow -->
                <div
                    class="absolute -top-12 -right-12 w-64 h-64 rounded-full opacity-[0.18] blur-3xl pointer-events-none"
                    style="background: #f5a91d"
                ></div>
                <div
                    class="absolute bottom-0 left-1/3 w-48 h-28 rounded-full opacity-[0.08] blur-2xl pointer-events-none"
                    style="background: #f5a91d"
                ></div>
                <!-- Grid texture -->
                <div
                    class="absolute inset-0 opacity-[0.04] pointer-events-none"
                    style="
                        background-image:
                            linear-gradient(
                                rgba(245, 169, 29, 0.5) 1px,
                                transparent 1px
                            ),
                            linear-gradient(
                                90deg,
                                rgba(245, 169, 29, 0.5) 1px,
                                transparent 1px
                            );
                        background-size: 36px 36px;
                    "
                ></div>

                <div
                    class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4"
                >
                    <div>
                        <p
                            class="text-xs font-semibold tracking-widest uppercase mb-1.5"
                            style="color: #f5a91d; opacity: 0.75"
                        >
                            {{ greeting }}
                        </p>
                        <h1
                            class="text-2xl md:text-3xl font-bold text-white leading-tight"
                        >
                            {{ user?.name ?? "Pengguna" }} 👋
                        </h1>
                        <p
                            class="text-sm mt-2 flex items-center gap-2 flex-wrap"
                            style="color: rgba(255, 255, 255, 0.4)"
                        >
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                style="
                                    background: rgba(245, 169, 29, 0.15);
                                    color: #f5a91d;
                                    border: 1px solid rgba(245, 169, 29, 0.2);
                                "
                            >
                                {{ roleLabel }}
                            </span>
                            <span>Selamat datang di Lentera</span>
                        </p>
                    </div>

                    <a
                        :href="ctaLink"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold transition-all duration-200 hover:opacity-90 hover:scale-105 active:scale-95 shrink-0 self-start sm:self-auto"
                        style="background: #f5a91d; color: #060606"
                    >
                        <svg
                            class="w-4 h-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M12 4.5v15m7.5-7.5h-15"
                            />
                        </svg>
                        {{ ctaLabel }}
                    </a>
                </div>
            </div>

            <!-- ── Stats grid ─────────────────────────────────────────── -->
            <div
                :class="[
                    'grid gap-3 md:gap-4',
                    stats.length === 4
                        ? 'grid-cols-2 lg:grid-cols-4'
                        : 'grid-cols-2 lg:grid-cols-3',
                ]"
            >
                <DashboardStatsCard
                    v-for="stat in stats"
                    :key="stat.label"
                    :label="stat.label"
                    :value="stat.value"
                    :trend="stat.trend"
                    :icon="stat.icon"
                />
            </div>

            <!-- ── Main two-column ────────────────────────────────────── -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <!-- Quick actions -->
                <div class="lg:col-span-2">
                    <AppCard title="Aksi Cepat">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <a
                                v-for="action in quickActions"
                                :key="action.label"
                                :href="action.href"
                                class="group flex items-center gap-3 p-4 rounded-xl border transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm cursor-pointer"
                                style="border-color: #f0f0f0"
                            >
                                <div
                                    class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0 transition-transform duration-200 group-hover:scale-110"
                                    style="background: rgba(245, 169, 29, 0.08)"
                                >
                                    {{ action.emoji }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p
                                        class="text-sm font-semibold truncate"
                                        style="color: #060606"
                                    >
                                        {{ action.label }}
                                    </p>
                                    <p
                                        class="text-xs text-gray-400 mt-0.5 truncate"
                                    >
                                        {{ action.desc }}
                                    </p>
                                </div>
                                <svg
                                    class="w-4 h-4 text-gray-300 group-hover:text-amber-400 shrink-0 transition-colors duration-200"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M8.25 4.5l7.5 7.5-7.5 7.5"
                                    />
                                </svg>
                            </a>
                        </div>
                    </AppCard>
                </div>

                <!-- Activity feed -->
                <div class="lg:col-span-1">
                    <AppCard title="Aktivitas Terbaru">
                        <template #action>
                            <a
                                href="#"
                                class="text-xs font-semibold"
                                style="color: #f5a91d"
                            >
                                Lihat semua
                            </a>
                        </template>

                        <ul class="space-y-4">
                            <li
                                v-for="(item, i) in recentActivity"
                                :key="i"
                                class="flex items-start gap-3"
                            >
                                <div class="mt-1.5 shrink-0">
                                    <div
                                        class="w-2 h-2 rounded-full"
                                        :style="{
                                            background: activityColor(
                                                item.type,
                                            ),
                                        }"
                                    ></div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p
                                        class="text-xs leading-snug"
                                        style="color: #1f2937"
                                    >
                                        {{ item.text }}
                                    </p>
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        {{ item.time }}
                                    </p>
                                </div>
                            </li>
                        </ul>
                    </AppCard>
                </div>
            </div>

            <!-- ── Info tip strip ──────────────────────────────────────── -->
            <div
                class="rounded-2xl px-5 py-4 flex flex-col sm:flex-row items-start sm:items-center gap-4"
                style="
                    background: rgba(245, 169, 29, 0.06);
                    border: 1px solid rgba(245, 169, 29, 0.18);
                "
            >
                <div
                    class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                    style="background: rgba(245, 169, 29, 0.12)"
                >
                    <svg
                        class="w-5 h-5"
                        style="color: #f5a91d"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="1.75"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18"
                        />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold" style="color: #060606">
                        Tips Penggunaan Lentera
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                        Kamu bisa memesan layanan lab dan booking ruangan
                        langsung dari menu navigasi. Pembayaran aman melalui
                        Midtrans.
                    </p>
                </div>
                <a
                    href="/booking"
                    class="text-xs font-bold px-4 py-2 rounded-lg whitespace-nowrap transition-opacity hover:opacity-75 shrink-0"
                    style="background: rgba(245, 169, 29, 0.15); color: #b47d00"
                >
                    Mulai Eksplorasi →
                </a>
            </div>
        </div>
    </AppLayout>
</template>
