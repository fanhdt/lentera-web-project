<!-- resources/js/Pages/SuperAdmin/Dashboard.vue -->
<script setup>
import AppLayout from "@/Layouts/AppLayout.vue";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";

const props = defineProps({
    stats:         { type: Object, default: () => ({}) },
    trend:         { type: Object, default: () => ({ labels: [], booking: [], income: [] }) },
    popularLabs:   { type: Array,  default: () => [] },
    incomePerLab:  { type: Array,  default: () => [] },
    paymentStatus: { type: Object, default: () => ({ paid: 0, pending: 0, expired: 0 }) },
});

// ── Helpers ───────────────────────────────────────────────────────
const fmt = (n) => {
    n = parseFloat(n) || 0;
    if (n >= 1_000_000) return `Rp ${(n / 1_000_000).toFixed(1)}jt`;
    if (n >= 1_000)     return `Rp ${(n / 1_000).toFixed(0)}rb`;
    return `Rp ${n}`;
};

const incomeGrowth = computed(() => {
    const curr = props.stats.income_month ?? 0;
    const prev = props.stats.income_prev  ?? 0;
    if (!prev) return null;
    return Math.round(((curr - prev) / prev) * 100);
});

const BAR_COLORS = ["#F5A91D","#378ADD","#1D9E75","#7F77DD","#D85A30","#888780"];

const maxPopular = computed(() =>
    Math.max(...props.popularLabs.map(l => l.count), 1)
);

// ── ApexCharts — Line tren ────────────────────────────────────────
const trendOptions = computed(() => ({
    chart: { type: "line", toolbar: { show: false }, background: "transparent", fontFamily: "inherit" },
    stroke: { curve: "smooth", width: [2.5, 2], dashArray: [0, 5] },
    colors: ["#F5A91D", "#378ADD"],
    fill: {
        type: "gradient",
        gradient: { type: "vertical", opacityFrom: 0.22, opacityTo: 0 },
    },
    markers: { size: 3, strokeWidth: 2, strokeColors: "#fff" },
    xaxis: {
        categories: props.trend.labels,
        axisBorder: { show: false },
        axisTicks: { show: false },
        labels: { style: { colors: "#9ca3af", fontSize: "11px" } },
    },
    yaxis: [
        { labels: { style: { colors: "#9ca3af", fontSize: "10px" } } },
        { opposite: true, labels: {
            style: { colors: "#9ca3af", fontSize: "10px" },
            formatter: (v) => `${v}jt`,
        }},
    ],
    grid:    { borderColor: "rgba(0,0,0,.05)", strokeDashArray: 4 },
    tooltip: { theme: "dark", shared: true, intersect: false },
    legend:  { show: false },
}));

const trendSeries = computed(() => [
    { name: "Booking", data: props.trend.booking ?? [], type: "area" },
    {
        name: "Pemasukan",
        data: (props.trend.income ?? []).map(v => parseFloat((v / 1_000_000).toFixed(2))),
        type: "line",
    },
]);

// ── ApexCharts — Donut payment ────────────────────────────────────
const donutOptions = computed(() => ({
    chart: { type: "donut", background: "transparent" },
    labels: ["Paid", "Pending", "Expired"],
    colors: ["#22c55e", "#f59e0b", "#d1d5db"],
    plotOptions: { pie: { donut: {
        size: "70%",
        labels: {
            show: true,
            total: {
                show: true, label: "Total",
                formatter: (w) =>
                    w.globals.seriesTotals.reduce((a, b) => a + b, 0),
            },
        },
    }}},
    dataLabels: { enabled: false },
    legend:     { show: false },
    stroke:     { width: 0 },
    tooltip:    { theme: "dark" },
}));

const donutSeries = computed(() => [
    props.paymentStatus.paid,
    props.paymentStatus.pending,
    props.paymentStatus.expired,
]);
</script>

<template>
    <AppLayout title="Dashboard Super Admin">
        <template #header>
            <h1 class="text-sm font-semibold text-gray-700">Dashboard</h1>
        </template>

        <div class="space-y-5 pb-8">

            <!-- ── Hero Banner ─────────────────────────────────────── -->
            <div class="relative rounded-2xl overflow-hidden px-6 py-7 md:px-8 md:py-8" style="background:#060606">
                <div class="absolute -top-12 -right-12 w-64 h-64 rounded-full pointer-events-none blur-3xl"
                    style="background:#f5a91d;opacity:.08"/>
                <div class="absolute -bottom-8 -left-8 w-40 h-40 rounded-full pointer-events-none blur-2xl"
                    style="background:#f5a91d;opacity:.04"/>

                <div class="relative z-10 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div>
                        <p class="text-xs tracking-widest uppercase mb-2" style="color:#f5a91d;opacity:.8">
                            Super Admin · Lentera Lab
                        </p>
                        <h1 class="text-2xl md:text-3xl font-bold text-white leading-tight">
                            Selamat datang 👋
                        </h1>
                        <p class="text-sm mt-2" style="color:rgba(255,255,255,.4)">
                            Ringkasan seluruh laboratorium &amp; analitik sistem
                        </p>
                    </div>
                    <div class="flex gap-2 shrink-0 flex-wrap self-start">
                        <Link :href="route('super-admin.users.index')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold"
                            style="background:rgba(255,255,255,.08);color:rgba(255,255,255,.7);border:0.5px solid rgba(255,255,255,.12)">
                            Kelola User
                        </Link>
                        <Link :href="route('super-admin.labs.index')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold hover:opacity-90"
                            style="background:#f5a91d;color:#060606">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                            </svg>
                            Tambah Lab
                        </Link>
                    </div>
                </div>

                <!-- Mini stat strip -->
                <div class="relative z-10 grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5">
                    <div v-for="m in [
                        { label:'Total Lab',          val: stats.total_labs,  sub: `${stats.active_labs} aktif`,    sc:'#f5a91d' },
                        { label:'Total Pengguna',     val: stats.total_users, sub: 'terdaftar',                     sc:'rgba(255,255,255,.35)' },
                        { label:'Pemasukan Bulan Ini',val: fmt(stats.income_month ?? 0),
                          sub: incomeGrowth !== null
                            ? `${incomeGrowth >= 0 ? '↑' : '↓'} ${Math.abs(incomeGrowth)}% vs bln lalu`
                            : 'belum ada data bulan lalu',
                          sc: incomeGrowth === null ? 'rgba(255,255,255,.35)' : incomeGrowth >= 0 ? '#22c55e' : '#ef4444' },
                        { label:'Booking Bulan Ini',  val: stats.booking_month, sub:'total booking', sc:'rgba(255,255,255,.35)' },
                    ]" :key="m.label"
                        class="rounded-xl px-4 py-3"
                        style="background:rgba(255,255,255,.06);border:0.5px solid rgba(255,255,255,.08)">
                        <p class="text-xs mb-1" style="color:rgba(255,255,255,.4)">{{ m.label }}</p>
                        <p class="text-xl font-bold text-white">{{ m.val }}</p>
                        <p class="text-xs mt-1" :style="{ color: m.sc }">{{ m.sub }}</p>
                    </div>
                </div>
            </div>

            <!-- ── Tren Chart + Donut ───────────────────────────────── -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

                <!-- Line chart -->
                <div class="lg:col-span-2 rounded-2xl p-5 md:p-6" style="background:white;border:0.5px solid #f0f0f0">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2 class="text-sm font-bold" style="color:#060606">Tren Booking &amp; Pemasukan</h2>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ trend.labels?.[0] }} — {{ trend.labels?.at(-1) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-4 text-xs text-gray-500">
                            <span class="flex items-center gap-1.5">
                                <span class="w-8 h-0.5 rounded inline-block" style="background:#F5A91D"/>
                                Booking
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="w-8 border-t-2 border-dashed inline-block" style="border-color:#378ADD"/>
                                Pemasukan
                            </span>
                        </div>
                    </div>
                    <apexchart v-if="trend.labels?.length"
                        height="220" :options="trendOptions" :series="trendSeries"/>
                    <div v-else class="flex flex-col items-center justify-center h-48">
                        <p class="text-sm text-gray-400 font-semibold">Belum ada data grafik</p>
                        <p class="text-xs text-gray-300 mt-1">Data muncul setelah ada booking</p>
                    </div>
                </div>

                <!-- Donut -->
                <div class="rounded-2xl p-5" style="background:white;border:0.5px solid #f0f0f0">
                    <h2 class="text-sm font-bold mb-1" style="color:#060606">Status Pembayaran</h2>
                    <p class="text-xs text-gray-400 mb-4">Keseluruhan transaksi</p>
                    <div class="flex flex-col items-center gap-4">
                        <apexchart type="donut" width="170"
                            :options="donutOptions" :series="donutSeries"/>
                        <div class="flex flex-col gap-2 w-full text-xs">
                            <div v-for="(item, i) in [
                                { c:'#22c55e', l:'Paid',    v: paymentStatus.paid,    bg:'rgba(34,197,94,.08)' },
                                { c:'#f59e0b', l:'Pending', v: paymentStatus.pending, bg:'rgba(245,158,11,.08)' },
                                { c:'#9ca3af', l:'Expired', v: paymentStatus.expired, bg:'rgba(156,163,175,.08)' },
                            ]" :key="i"
                                class="flex items-center justify-between px-3 py-2 rounded-lg"
                                :style="{ background: item.bg }">
                                <span class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" :style="{ background: item.c }"/>
                                    <span :style="{ color: item.c, fontWeight: 500 }">{{ item.l }}</span>
                                </span>
                                <strong>{{ item.v.toLocaleString('id-ID') }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Lab Terpopuler + Pemasukan per Lab ─────────────── -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">

                <!-- Lab terpopuler -->
                <div class="rounded-2xl p-5" style="background:white;border:0.5px solid #f0f0f0">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2 class="text-sm font-bold" style="color:#060606">Lab Terpopuler</h2>
                            <p class="text-xs text-gray-400 mt-0.5">Berdasarkan total booking</p>
                        </div>
                        <span class="text-xs text-gray-400">booking</span>
                    </div>
                    <div v-if="popularLabs.length" class="space-y-3.5">
                        <div v-for="(lab, i) in popularLabs" :key="i" class="flex items-center gap-3 text-xs">
                            <span class="w-5 h-5 rounded-md flex items-center justify-center text-white font-bold text-xs flex-shrink-0"
                                :style="{ background: BAR_COLORS[i] }">
                                {{ i + 1 }}
                            </span>
                            <span class="w-28 text-gray-600 truncate text-xs">{{ lab.name }}</span>
                            <div class="flex-1 h-2 rounded-full overflow-hidden" style="background:#f3f4f6">
                                <div class="h-full rounded-full transition-all duration-700"
                                    :style="{ width: (lab.count / maxPopular * 100) + '%', background: BAR_COLORS[i] }"/>
                            </div>
                            <span class="w-8 text-right text-gray-500 font-semibold">{{ lab.count }}</span>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-400 text-center py-8">Belum ada data booking</p>
                </div>

                <!-- Pemasukan per lab -->
                <div class="rounded-2xl p-5" style="background:white;border:0.5px solid #f0f0f0">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2 class="text-sm font-bold" style="color:#060606">Pemasukan per Lab</h2>
                            <p class="text-xs text-gray-400 mt-0.5">Bulan ini · hanya yang ada transaksi</p>
                        </div>
                    </div>
                    <div v-if="incomePerLab.length" class="space-y-1">
                        <div v-for="(lab, i) in incomePerLab" :key="i"
                            class="flex items-center gap-3 p-2.5 rounded-xl transition-colors hover:bg-gray-50 cursor-default">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-bold flex-shrink-0"
                                :style="{ background: BAR_COLORS[i] + '1a', color: BAR_COLORS[i] }">
                                {{ lab.name.substring(0, 2).toUpperCase() }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold truncate" style="color:#060606">{{ lab.name }}</p>
                                <p class="text-xs text-gray-400 mt-0.5">{{ lab.count }} order selesai</p>
                            </div>
                            <div class="text-right flex-shrink-0">
                                <p class="text-xs font-bold" style="color:#060606">{{ fmt(lab.total) }}</p>
                                <p v-if="lab.trend !== null" class="text-xs mt-0.5 font-semibold"
                                    :class="lab.trend >= 0 ? 'text-green-600' : 'text-red-500'">
                                    {{ lab.trend >= 0 ? '↑' : '↓' }} {{ Math.abs(lab.trend) }}%
                                </p>
                                <p v-else class="text-xs mt-0.5 text-gray-300">—</p>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-sm text-gray-400 text-center py-8">
                        Belum ada pemasukan bulan ini
                    </p>
                </div>
            </div>

            <!-- ── Quick actions ──────────────────────────────────── -->
            <div class="rounded-2xl px-5 py-4 flex flex-col sm:flex-row items-start sm:items-center gap-4"
                style="background:rgba(245,169,29,.06);border:0.5px solid rgba(245,169,29,.18)">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                    style="background:rgba(245,169,29,.12)">
                    <svg class="w-5 h-5" style="color:#f5a91d" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/>
                    </svg>
                </div>
                <div class="flex-1">
                    <p class="text-sm font-semibold" style="color:#060606">Aksi Cepat</p>
                    <p class="text-xs text-gray-500 mt-0.5">Pantau dan kelola seluruh sistem dari satu tempat</p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    <Link :href="route('super-admin.labs.index')"
                        class="text-xs font-bold px-4 py-2 rounded-lg hover:opacity-80 transition-opacity"
                        style="background:rgba(245,169,29,.15);color:#92400E">
                        Kelola Lab
                    </Link>
                    <Link :href="route('super-admin.users.index')"
                        class="text-xs font-bold px-4 py-2 rounded-lg hover:opacity-80 transition-opacity"
                        style="background:rgba(245,169,29,.15);color:#92400E">
                        Kelola User
                    </Link>
                </div>
            </div>

        </div>
    </AppLayout>
</template>