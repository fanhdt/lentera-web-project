<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Link } from "@inertiajs/vue3";
import { useAuth } from "@/Composables/useAuth";
import { computed } from "vue";

// ── Props dari Inertia ────────────────────────────────────────────────────────
const props = defineProps({
    stats: {
        type: Object,
        default: () => ({
            totalBooking: 0,
            active: 0,
            pending: 0,
            completed: 0,
            incomeMonth: null,
            incomeGrowth: null,
            labCount: 0,
            memberCount: null,
        }),
    },
    recentActivity: { type: Array, default: () => [] },
    quickActions: { type: Array, default: () => [] },
    schedules: { type: Array, default: () => [] },
    chart: {
        type: Object,
        default: () => ({ labels: [], data: [], income: [] }),
    },
    progress: {
        type: Object,
        default: () => ({ completionPct: 0, activePct: 0, pendingPct: 0 }),
    },
    ctaLink: { type: String, default: "/booking" },
    ctaLabel: { type: String, default: "Booking Sekarang" },
    roleLabel: { type: String, default: "Pengguna" },
});

const { user } = useAuth();

// ── Helpers ───────────────────────────────────────────────────────────────────
const isLabAdmin = computed(() => user.value?.role === "lab_admin");
const isUser = computed(() => user.value?.role === "user");

const greeting = computed(() => {
    const h = new Date().getHours();
    if (h < 11) return "Selamat pagi";
    if (h < 15) return "Selamat siang";
    if (h < 19) return "Selamat sore";
    return "Selamat malam";
});

const fmt = (n) => {
    n = parseFloat(n) || 0;
    if (n >= 1_000_000) return `Rp ${(n / 1_000_000).toFixed(1)}jt`;
    if (n >= 1_000) return `Rp ${(n / 1_000).toFixed(0)}rb`;
    return `Rp ${Math.round(n)}`;
};

// ── Stat cards config per role ────────────────────────────────────────────────
const statCards = computed(() => {
    if (isLabAdmin.value) {
        return [
            {
                key: "totalBooking",
                label: "Total Booking",
                value: props.stats.totalBooking ?? 0,
                desc: "Semua data booking",
                color: "#F5A91D",
                bg: "rgba(245,169,29,.10)",
                icon: "calendar-stats",
            },
            {
                key: "active",
                label: "Booking Aktif",
                value: props.stats.active ?? 0,
                desc: "Sedang berlangsung",
                color: "#22c55e",
                bg: "rgba(34,197,94,.10)",
                icon: "bolt",
            },
            {
                key: "pending",
                label: "Order Pending",
                value: props.stats.pending ?? 0,
                desc: "Perlu tindakan",
                color: "#f59e0b",
                bg: "rgba(245,158,11,.10)",
                icon: "clock",
            },
            {
                key: "completed",
                label: "Order Selesai",
                value: props.stats.completed ?? 0,
                desc: "Bulan ini",
                color: "#6366f1",
                bg: "rgba(99,102,241,.10)",
                icon: "circle-check",
            },
        ];
    }

    // user biasa
    return [
        {
            key: "totalBooking",
            label: "Booking Saya",
            value: props.stats.totalBooking ?? 0,
            desc: "Total semua booking",
            color: "#F5A91D",
            bg: "rgba(245,169,29,.10)",
            icon: "calendar",
        },
        {
            key: "active",
            label: "Order Aktif",
            value: props.stats.active ?? 0,
            desc: "Sedang berjalan",
            color: "#22c55e",
            bg: "rgba(34,197,94,.10)",
            icon: "bolt",
        },
        {
            key: "pending",
            label: "Menunggu",
            value: props.stats.pending ?? 0,
            desc: "Perlu persetujuan",
            color: "#f59e0b",
            bg: "rgba(245,158,11,.10)",
            icon: "clock",
        },
        {
            key: "completed",
            label: "Selesai",
            value: props.stats.completed ?? 0,
            desc: "Berhasil diselesaikan",
            color: "#6366f1",
            bg: "rgba(99,102,241,.10)",
            icon: "circle-check",
        },
    ];
});

// ── Badge helper ──────────────────────────────────────────────────────────────
const BADGE = {
    pending: { bg: "rgba(245,158,11,.12)", color: "#d97706", label: "Pending" },
    success: { bg: "rgba(34,197,94,.12)", color: "#16a34a", label: "Selesai" },
    cancel: { bg: "rgba(239,68,68,.12)", color: "#dc2626", label: "Batal" },
    active: { bg: "rgba(245,169,29,.12)", color: "#b47d00", label: "Aktif" },
    approved: {
        bg: "rgba(34,197,94,.12)",
        color: "#16a34a",
        label: "Disetujui",
    },
    rejected: { bg: "rgba(239,68,68,.12)", color: "#dc2626", label: "Ditolak" },
    info: { bg: "rgba(245,169,29,.12)", color: "#b47d00", label: "Info" },
    warn: { bg: "rgba(239,68,68,.12)", color: "#dc2626", label: "Peringatan" },
};
const badge = (s) =>
    BADGE[s] ?? {
        bg: "rgba(156,163,175,.12)",
        color: "#6b7280",
        label: s ?? "—",
    };

// ── Schedule dot color ────────────────────────────────────────────────────────
const schedDot = (s) => {
    if (s === "approved") return "#22c55e";
    if (s === "pending") return "#f59e0b";
    return "#9ca3af";
};

// ── Progress circle (r=40) ────────────────────────────────────────────────────
const CIRC = 2 * Math.PI * 40;
const dashOffset = (pct) => CIRC * (1 - Math.min(pct, 100) / 100);

// ── ApexCharts — area chart ───────────────────────────────────────────────────
const chartOptions = computed(() => ({
    chart: {
        type: "line",
        toolbar: { show: false },
        background: "transparent",
        fontFamily: "inherit",
        animations: { enabled: true, speed: 600 },
    },
    stroke: {
        curve: "smooth",
        width: [2.5, 2],
        dashArray: [0, 5],
    },
    colors: ["#F5A91D", isLabAdmin.value ? "#378ADD" : "#6366f1"],
    fill: {
        type: "gradient",
        gradient: {
            type: "vertical",
            shadeIntensity: 1,
            opacityFrom: 0.22,
            opacityTo: 0,
        },
    },
    markers: {
        size: 4,
        strokeWidth: 2,
        strokeColors: "#fff",
        hover: { size: 6 },
    },
    xaxis: {
        categories: props.chart?.labels ?? [],
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: "#9ca3af", fontSize: "11px" } },
    },
    yaxis: [
        {
            labels: {
                style: { colors: "#9ca3af", fontSize: "10px" },
                formatter: (v) => Math.round(v),
            },
        },
        {
            opposite: true,
            labels: {
                style: { colors: "#9ca3af", fontSize: "10px" },
                formatter: (v) =>
                    isLabAdmin.value
                        ? `${(v / 1_000_000).toFixed(1)}jt`
                        : Math.round(v),
            },
        },
    ],
    grid: {
        borderColor: "rgba(0,0,0,.05)",
        strokeDashArray: 4,
        padding: { left: 0, right: 0 },
    },
    tooltip: {
        theme: "dark",
        shared: true,
        intersect: false,
        y: [
            { formatter: (v) => `${v} booking` },
            {
                formatter: (v) => (isLabAdmin.value ? fmt(v) : `${v} order`),
            },
        ],
    },
    legend: { show: false },
}));

const chartSeries = computed(() => [
    {
        name: "Booking",
        data: props.chart?.data ?? [],
        type: "area",
    },
    {
        name: isLabAdmin.value ? "Pemasukan" : "Order",
        data: props.chart?.income ?? [],
        type: "line",
    },
]);

// ── Progress items untuk bar ──────────────────────────────────────────────────
const progressBars = computed(() => [
    {
        label: "Tingkat Penyelesaian",
        value: props.progress.completionPct ?? 0,
        color: "#22c55e",
    },
    {
        label: "Sedang Berjalan",
        value: props.progress.activePct ?? 0,
        color: "#F5A91D",
    },
    {
        label: "Menunggu Proses",
        value: props.progress.pendingPct ?? 0,
        color: "#f59e0b",
    },
]);

// ── Quick action icon map ─────────────────────────────────────────────────────
const QA_ICON = {
    "calendar-plus": "M12 4.5v15m7.5-7.5h-15",
    calendar:
        "M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5",
    clipboard:
        "M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25zM6.75 12h.008v.008H6.75V12z",
    users: "M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z",
    search: "M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z",
    package:
        "M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z",
    bookmark:
        "M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z",
    "calendar-stats":
        "M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5m18 7.5v-7.5M12 12h.008v.008H12V12zm0 3h.008v.008H12V15zm-3-3h.008v.008H9V12zm0 3h.008v.008H9V15zm6-3h.008v.008H15V12zm0 3h.008v.008H15V15z",
};
</script>

<template>
    <AppLayout title="Dashboard">
        <div class="space-y-5 pb-8">
            <!-- HERO BANNER -->
            <div
                class="relative rounded-2xl overflow-hidden px-6 py-7 md:px-8 md:py-8"
                style="background: #060606"
            >
                <!-- Decorative blobs -->
                <div
                    class="absolute pointer-events-none blur-3xl rounded-full"
                    style="
                        width: 260px;
                        height: 260px;
                        background: #f5a91d;
                        opacity: 0.07;
                        top: -80px;
                        right: -60px;
                    "
                />
                <div
                    class="absolute pointer-events-none blur-2xl rounded-full"
                    style="
                        width: 160px;
                        height: 160px;
                        background: #f5a91d;
                        opacity: 0.04;
                        bottom: -50px;
                        left: -30px;
                    "
                />
                <div
                    class="absolute inset-0 pointer-events-none"
                    style="
                        background-image:
                            linear-gradient(
                                rgba(245, 169, 29, 0.04) 1px,
                                transparent 1px
                            ),
                            linear-gradient(
                                90deg,
                                rgba(245, 169, 29, 0.04) 1px,
                                transparent 1px
                            );
                        background-size: 40px 40px;
                        opacity: 0.6;
                    "
                />

                <div
                    class="relative z-10 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-5"
                >
                    <div>
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full mb-3"
                            style="
                                background: rgba(245, 169, 29, 0.15);
                                color: #f5a91d;
                                border: 0.5px solid rgba(245, 169, 29, 0.25);
                            "
                        >
                            <svg
                                class="w-3 h-3"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"
                                />
                            </svg>
                            {{ roleLabel }}
                        </span>

                        <h1
                            class="text-2xl md:text-3xl font-bold text-white leading-tight"
                        >
                            {{ greeting }}, {{ user?.name ?? "Pengguna" }} 👋
                        </h1>
                        <p
                            class="text-sm mt-2"
                            style="color: rgba(255, 255, 255, 0.4)"
                        >
                            <template v-if="isLabAdmin">
                                Pantau dan kelola semua aktivitas lab dari sini.
                            </template>
                            <template v-else>
                                Temukan, pesan, dan pantau penggunaan lab
                                favoritmu.
                            </template>
                        </p>
                    </div>

                    <!-- Hero CTA buttons -->
                    <div
                        class="flex items-center gap-2 shrink-0 flex-wrap self-start"
                    >
                        <template v-if="isLabAdmin">
                            <Link
                                :href="
                                    route('lab-admin.bookings.index', {
                                        lab: user?.labs?.[0]?.id,
                                        status: 'pending',
                                    })
                                "
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition-all hover:opacity-90"
                                style="
                                    background: rgba(255, 255, 255, 0.08);
                                    color: rgba(255, 255, 255, 0.75);
                                    border: 0.5px solid
                                        rgba(255, 255, 255, 0.12);
                                "
                            >
                                Cek Pending
                                <span
                                    v-if="stats.pending > 0"
                                    class="w-5 h-5 rounded-full text-xs flex items-center justify-center font-bold"
                                    style="background: #ef4444; color: #fff"
                                >
                                    {{
                                        stats.pending > 9 ? "9+" : stats.pending
                                    }}
                                </span>
                            </Link>
                            <Link
                                :href="ctaLink"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition-all hover:opacity-90"
                                style="background: #f5a91d; color: #060606"
                            >
                                {{ ctaLabel }}
                            </Link>
                        </template>
                        <template v-else>
                            <Link
                                :href="route('bookings.index')"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition-all hover:opacity-90"
                                style="
                                    background: rgba(255, 255, 255, 0.08);
                                    color: rgba(255, 255, 255, 0.75);
                                    border: 0.5px solid
                                        rgba(255, 255, 255, 0.12);
                                "
                            >
                                Jelajahi Lab
                            </Link>
                            <Link
                                :href="ctaLink"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold transition-all hover:opacity-90"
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
                            </Link>
                        </template>
                    </div>
                </div>

                <!-- Lab Admin: income strip inside hero -->
                <div
                    v-if="isLabAdmin && stats.incomeMonth !== null"
                    class="relative z-10 mt-5 flex flex-wrap items-center gap-3"
                >
                    <div
                        class="inline-flex items-center gap-3 px-4 py-2.5 rounded-xl"
                        style="
                            background: rgba(255, 255, 255, 0.06);
                            border: 0.5px solid rgba(255, 255, 255, 0.1);
                        "
                    >
                        <div>
                            <p
                                class="text-xs"
                                style="color: rgba(255, 255, 255, 0.4)"
                            >
                                Pemasukan Bulan Ini
                            </p>
                            <p class="text-lg font-bold text-white mt-0.5">
                                {{ fmt(stats.incomeMonth) }}
                            </p>
                        </div>
                        <span
                            v-if="stats.incomeGrowth !== null"
                            class="text-xs font-bold px-2 py-1 rounded-lg"
                            :style="{
                                background:
                                    stats.incomeGrowth >= 0
                                        ? 'rgba(34,197,94,.15)'
                                        : 'rgba(239,68,68,.15)',
                                color:
                                    stats.incomeGrowth >= 0
                                        ? '#22c55e'
                                        : '#ef4444',
                            }"
                        >
                            {{ stats.incomeGrowth >= 0 ? "↑" : "↓" }}
                            {{ Math.abs(stats.incomeGrowth) }}%
                        </span>
                    </div>
                    <div
                        class="inline-flex items-center gap-3 px-4 py-2.5 rounded-xl"
                        style="
                            background: rgba(255, 255, 255, 0.06);
                            border: 0.5px solid rgba(255, 255, 255, 0.1);
                        "
                    >
                        <div>
                            <p
                                class="text-xs"
                                style="color: rgba(255, 255, 255, 0.4)"
                            >
                                Lab Dikelola
                            </p>
                            <p class="text-lg font-bold text-white mt-0.5">
                                {{ stats.labCount }}
                            </p>
                        </div>
                    </div>
                    <div
                        class="inline-flex items-center gap-3 px-4 py-2.5 rounded-xl"
                        style="
                            background: rgba(255, 255, 255, 0.06);
                            border: 0.5px solid rgba(255, 255, 255, 0.1);
                        "
                    >
                        <div>
                            <p
                                class="text-xs"
                                style="color: rgba(255, 255, 255, 0.4)"
                            >
                                Total Anggota
                            </p>
                            <p class="text-lg font-bold text-white mt-0.5">
                                {{ stats.memberCount ?? "—" }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- STAT CARDS -->
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 md:gap-4">
                <div
                    v-for="card in statCards"
                    :key="card.key"
                    class="group relative rounded-2xl p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md cursor-default"
                    style="background: white; border: 0.5px solid #f0f0f0"
                >
                    <div class="flex items-start justify-between mb-4">
                        <div
                            class="w-11 h-11 rounded-xl flex items-center justify-center transition-transform duration-200 group-hover:scale-110"
                            :style="{ background: card.bg }"
                        >
                            <svg
                                class="w-5 h-5"
                                :style="{ color: card.color }"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    :d="
                                        QA_ICON[card.icon] ??
                                        QA_ICON['calendar']
                                    "
                                />
                            </svg>
                        </div>
                        <span
                            class="text-xs font-medium px-2 py-0.5 rounded-full"
                            :style="{ background: card.bg, color: card.color }"
                        >
                            {{ card.desc }}
                        </span>
                    </div>
                    <p class="text-3xl font-bold mb-1" style="color: #060606">
                        {{ card.value.toLocaleString("id-ID") }}
                    </p>
                    <p class="text-sm text-gray-500">{{ card.label }}</p>
                    <div
                        class="absolute bottom-0 left-0 right-0 h-0.5 rounded-b-2xl opacity-0 group-hover:opacity-100 transition-opacity duration-200"
                        :style="{ background: card.color }"
                    />
                </div>
            </div>

            <!-- CHART + JADWAL -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div
                    class="lg:col-span-2 rounded-2xl p-5 md:p-6"
                    style="background: white; border: 0.5px solid #f0f0f0"
                >
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2
                                class="text-sm font-bold"
                                style="color: #060606"
                            >
                                Grafik Aktivitas Booking
                            </h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ chart?.labels?.[0] }} —
                                {{ chart?.labels?.at(-1) }}
                            </p>
                        </div>
                        <div
                            class="flex items-center gap-4 text-xs text-gray-500"
                        >
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="w-7 h-0.5 rounded inline-block"
                                    style="background: #f5a91d"
                                />
                                Booking
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="w-7 border-t-2 border-dashed inline-block"
                                    :style="{
                                        borderColor: isLabAdmin
                                            ? '#378ADD'
                                            : '#6366f1',
                                    }"
                                />
                                {{ isLabAdmin ? "Pemasukan" : "Order" }}
                            </span>
                        </div>
                    </div>

                    <apexchart
                        v-if="chart?.labels?.length"
                        height="220"
                        :options="chartOptions"
                        :series="chartSeries"
                    />

                    <div
                        v-else
                        class="flex flex-col items-center justify-center"
                        style="height: 220px"
                    >
                        <div
                            class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3"
                            style="background: rgba(245, 169, 29, 0.06)"
                        >
                            <svg
                                class="w-7 h-7"
                                style="color: #f5a91d; opacity: 0.4"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"
                                />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-400">
                            Belum ada data grafik
                        </p>
                        <p class="text-xs text-gray-300 mt-0.5">
                            Data muncul setelah ada booking
                        </p>
                    </div>
                </div>

                <!-- Jadwal Terdekat -->
                <div
                    class="rounded-2xl p-5"
                    style="background: white; border: 0.5px solid #f0f0f0"
                >
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2
                                class="text-sm font-bold"
                                style="color: #060606"
                            >
                                Jadwal Terdekat
                            </h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Booking upcoming
                            </p>
                        </div>
                        <div
                            class="w-8 h-8 rounded-xl flex items-center justify-center"
                            style="background: rgba(245, 169, 29, 0.1)"
                        >
                            <svg
                                class="w-4 h-4"
                                style="color: #f5a91d"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                        </div>
                    </div>

                    <div v-if="schedules?.length" class="space-y-1">
                        <div
                            v-for="(s, i) in schedules"
                            :key="i"
                            class="flex items-start gap-3 p-2.5 rounded-xl transition-colors hover:bg-gray-50"
                        >
                            <div
                                class="w-2 h-2 rounded-full mt-1.5 shrink-0"
                                :style="{ background: schedDot(s.status) }"
                            />
                            <div class="flex-1 min-w-0">
                                <p
                                    class="text-xs font-semibold truncate"
                                    style="color: #060606"
                                >
                                    {{ s.title }}
                                </p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ s.date }} · {{ s.time }}
                                </p>
                                <p
                                    v-if="s.lab"
                                    class="text-xs text-gray-300 mt-0.5 truncate"
                                >
                                    {{ s.lab }}
                                </p>
                            </div>
                            <span
                                class="text-xs font-semibold px-2 py-0.5 rounded-full shrink-0 mt-0.5"
                                :style="{
                                    background: badge(s.status).bg,
                                    color: badge(s.status).color,
                                }"
                            >
                                {{ badge(s.status).label }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-else
                        class="flex flex-col items-center py-8 text-center"
                    >
                        <div
                            class="w-12 h-12 rounded-2xl flex items-center justify-center mb-3"
                            style="background: rgba(245, 169, 29, 0.08)"
                        >
                            <svg
                                class="w-6 h-6"
                                style="color: #f5a91d; opacity: 0.5"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5"
                                />
                            </svg>
                        </div>
                        <p class="text-xs font-semibold text-gray-400">
                            Tidak ada jadwal
                        </p>
                        <p class="text-xs text-gray-300 mt-0.5">
                            Belum ada booking terjadwal
                        </p>
                    </div>
                </div>
            </div>

            <!-- AKTIVITAS TERBARU + PROGRESS -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                <div
                    class="lg:col-span-2 rounded-2xl p-5"
                    style="background: white; border: 0.5px solid #f0f0f0"
                >
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2
                                class="text-sm font-bold"
                                style="color: #060606"
                            >
                                Aktivitas Terbaru
                            </h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                Booking & order terkini
                            </p>
                        </div>
                        <Link
                            :href="
                                isLabAdmin ? '/admin/booking' : '/my-bookings'
                            "
                            class="text-xs font-semibold transition-opacity hover:opacity-75"
                            style="color: #f5a91d"
                        >
                            Lihat semua
                        </Link>
                    </div>

                    <div v-if="recentActivity?.length" class="space-y-1">
                        <div
                            v-for="(item, i) in recentActivity"
                            :key="i"
                            class="flex items-center gap-3 p-3 rounded-xl transition-colors hover:bg-gray-50 group"
                        >
                            <div
                                class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                                :style="{ background: badge(item.status).bg }"
                            >
                                <svg
                                    class="w-4 h-4"
                                    :style="{ color: badge(item.status).color }"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        v-if="
                                            ['success', 'approved'].includes(
                                                item.status,
                                            )
                                        "
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M4.5 12.75l6 6 9-13.5"
                                    />
                                    <path
                                        v-else-if="
                                            [
                                                'cancel',
                                                'rejected',
                                                'warn',
                                            ].includes(item.status)
                                        "
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                    <path
                                        v-else-if="item.status === 'active'"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"
                                    />
                                    <path
                                        v-else
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p
                                    class="text-xs font-medium truncate"
                                    style="color: #1f2937"
                                >
                                    {{ item.text }}
                                </p>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    {{ item.time }}
                                </p>
                            </div>
                            <span
                                class="text-xs font-semibold px-2.5 py-1 rounded-full shrink-0"
                                :style="{
                                    background: badge(item.status).bg,
                                    color: badge(item.status).color,
                                }"
                            >
                                {{ badge(item.status).label }}
                            </span>
                        </div>
                    </div>

                    <div
                        v-else
                        class="flex flex-col items-center py-10 text-center"
                    >
                        <div
                            class="w-14 h-14 rounded-2xl flex items-center justify-center mb-3"
                            style="background: rgba(245, 169, 29, 0.06)"
                        >
                            <svg
                                class="w-7 h-7"
                                style="color: #f5a91d; opacity: 0.4"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z"
                                />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-gray-400">
                            Belum ada aktivitas
                        </p>
                        <p class="text-xs text-gray-300 mt-1">
                            Aktivitas booking & order muncul di sini
                        </p>
                    </div>
                </div>

                <!-- Progress -->
                <div
                    class="rounded-2xl p-5"
                    style="background: white; border: 0.5px solid #f0f0f0"
                >
                    <div class="mb-5">
                        <h2 class="text-sm font-bold" style="color: #060606">
                            Ringkasan Progress
                        </h2>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Persentase dari total
                        </p>
                    </div>
                    <div class="flex justify-center mb-6">
                        <div class="relative w-28 h-28">
                            <svg
                                class="w-full h-full -rotate-90"
                                viewBox="0 0 100 100"
                            >
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="40"
                                    fill="none"
                                    stroke="#f3f4f6"
                                    stroke-width="8"
                                />
                                <circle
                                    cx="50"
                                    cy="50"
                                    r="40"
                                    fill="none"
                                    stroke="#F5A91D"
                                    stroke-width="8"
                                    stroke-linecap="round"
                                    :stroke-dasharray="CIRC"
                                    :stroke-dashoffset="
                                        dashOffset(progress.completionPct ?? 0)
                                    "
                                    style="
                                        transition: stroke-dashoffset 1.2s
                                            cubic-bezier(0.4, 0, 0.2, 1);
                                    "
                                />
                            </svg>
                            <div
                                class="absolute inset-0 flex flex-col items-center justify-center"
                            >
                                <span
                                    class="text-2xl font-bold"
                                    style="color: #060606"
                                    >{{ progress.completionPct ?? 0 }}%</span
                                >
                                <span class="text-xs text-gray-400"
                                    >selesai</span
                                >
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div v-for="item in progressBars" :key="item.label">
                            <div
                                class="flex items-center justify-between mb-1.5"
                            >
                                <span
                                    class="text-xs font-medium text-gray-600"
                                    >{{ item.label }}</span
                                >
                                <span
                                    class="text-xs font-bold"
                                    :style="{ color: item.color }"
                                    >{{ item.value }}%</span
                                >
                            </div>
                            <div
                                class="h-2 rounded-full overflow-hidden"
                                style="background: #f3f4f6"
                            >
                                <div
                                    class="h-full rounded-full transition-all duration-700"
                                    :style="{
                                        width: item.value + '%',
                                        background: item.color,
                                    }"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- QUICK ACTIONS -->
            <div>
                <h2 class="text-sm font-bold mb-3" style="color: #060606">
                    Aksi Cepat
                </h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <Link
                        v-for="action in quickActions"
                        :key="action.href"
                        :href="action.href"
                        class="group flex flex-col gap-3 p-4 rounded-2xl transition-all duration-200 hover:-translate-y-0.5 hover:shadow-sm"
                        style="background: white; border: 0.5px solid #f0f0f0"
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center transition-transform duration-200 group-hover:scale-110"
                            style="background: rgba(245, 169, 29, 0.1)"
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
                                    :d="
                                        QA_ICON[action.icon] ??
                                        QA_ICON['calendar']
                                    "
                                />
                            </svg>
                        </div>
                        <div>
                            <p
                                class="text-sm font-semibold"
                                style="color: #060606"
                            >
                                {{ action.label }}
                            </p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ action.desc }}
                            </p>
                        </div>
                    </Link>
                </div>
            </div>

            <!-- QUICK ACTION STRIP (Lab Admin only) -->
            <div
                v-if="isLabAdmin"
                class="rounded-2xl px-5 py-4 flex flex-col sm:flex-row items-start sm:items-center gap-4"
                style="
                    background: rgba(245, 169, 29, 0.06);
                    border: 0.5px solid rgba(245, 169, 29, 0.18);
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
                            d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"
                        />
                    </svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold" style="color: #060606">
                        Aksi Cepat Admin
                    </p>
                    <p class="text-xs text-gray-500 mt-0.5 leading-relaxed">
                        Kelola booking, konfirmasi pembayaran, dan pantau
                        penggunaan lab.
                    </p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <Link
                        href="/admin/booking?status=pending"
                        class="text-xs font-bold px-4 py-2 rounded-lg whitespace-nowrap transition-opacity hover:opacity-80"
                        style="
                            background: rgba(245, 169, 29, 0.15);
                            color: #92400e;
                        "
                    >
                        Pending
                        <span
                            v-if="stats.pending > 0"
                            class="ml-1 inline-flex items-center justify-center w-4 h-4 rounded-full text-white text-xs"
                            style="background: #ef4444; font-size: 10px"
                        >
                            {{ stats.pending > 9 ? "9+" : stats.pending }}
                        </span>
                    </Link>
                    <Link
                        href="/admin/users"
                        class="text-xs font-bold px-4 py-2 rounded-lg whitespace-nowrap transition-opacity hover:opacity-80"
                        style="
                            background: rgba(245, 169, 29, 0.15);
                            color: #92400e;
                        "
                    >
                        Kelola User
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
