<script setup>
/**
 * DefaultLab.vue — Pages/Labs/LabTypes/DefaultLab.vue
 *
 * Tampilan standar untuk semua lab non-spesifik.
 * Terintegrasi langsung dengan:
 *  - Kalender mini + schedule timeline (dari data bookings)
 *  - Form booking (redirect ke bookings.create dengan tanggal)
 *  - Daftar layanan
 *  - Tombol manage untuk admin (canManage)
 */
import { ref, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AppButton from "@/Components/Common/AppButton.vue";

const props = defineProps({
    lab: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
    bookings: { type: Array, default: () => [] },
    bookedSlots: { type: Array, default: () => [] },
    labItems: { type: Array, default: () => [] },
    date: { type: String, default: "" },
    services: { type: Array, default: () => [] },
    portfolio: { type: Array, default: () => [] },
    equipment: { type: Array, default: () => [] },
    photographers: { type: Array, default: () => [] },
});

// ─── Calendar ─────────────────────────────────────────────────────────────────
const today = new Date();

function fmtDate(d) {
    return [
        d.getFullYear(),
        String(d.getMonth() + 1).padStart(2, "0"),
        String(d.getDate()).padStart(2, "0"),
    ].join("-");
}

function isSameDay(a, b) {
    return (
        a &&
        b &&
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate()
    );
}

const selectedDate = ref(
    props.date ? new Date(props.date + "T00:00:00") : null,
);
const calOrigin = ref(new Date(today.getFullYear(), today.getMonth(), 1));

const calYear = computed(() => calOrigin.value.getFullYear());
const calMonthIdx = computed(() => calOrigin.value.getMonth());

const MONTH_FULL = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
];
const MONTH_SHORT = [
    "Jan",
    "Feb",
    "Mar",
    "Apr",
    "Mei",
    "Jun",
    "Jul",
    "Agu",
    "Sep",
    "Okt",
    "Nov",
    "Des",
];
const DAY_NAMES = ["Min", "Sen", "Sel", "Rab", "Kam", "Jum", "Sab"];

const calCells = computed(() => {
    const first = new Date(calYear.value, calMonthIdx.value, 1);
    const last = new Date(calYear.value, calMonthIdx.value + 1, 0);
    const cells = Array(first.getDay()).fill(null);
    for (let d = 1; d <= last.getDate(); d++)
        cells.push(new Date(calYear.value, calMonthIdx.value, d));
    return cells;
});

function prevMonth() {
    calOrigin.value = new Date(calYear.value, calMonthIdx.value - 1, 1);
}
function nextMonth() {
    calOrigin.value = new Date(calYear.value, calMonthIdx.value + 1, 1);
}

function hasBooking(d) {
    if (!d) return false;
    const ds = fmtDate(d);
    return props.bookings.some((b) => b.date === ds);
}

function selectDay(d) {
    if (!d) return;
    if (selectedDate.value && isSameDay(d, selectedDate.value)) {
        selectedDate.value = null;
    } else {
        selectedDate.value = d;
    }
}

// ─── Schedule ─────────────────────────────────────────────────────────────────
const typeStyle = {
    free: {
        bg: "rgba(245,169,29,0.10)",
        border: "#F5A91D",
        text: "#92400e",
        label: "Kuliah",
    },
    paid: {
        bg: "rgba(99,102,241,0.09)",
        border: "#6366f1",
        text: "#3730a3",
        label: "Non-Kuliah",
    },
};
function getStyle(type) {
    return typeStyle[type] ?? typeStyle.paid;
}

const filteredBookings = computed(() => {
    if (!selectedDate.value) return props.bookings;
    const ds = fmtDate(selectedDate.value);
    return props.bookings.filter((b) => b.date === ds);
});

const groupedBookings = computed(() => {
    const map = new Map();
    const sorted = [...filteredBookings.value].sort((a, b) => {
        if (a.date !== b.date) return a.date.localeCompare(b.date);
        return a.start_time.localeCompare(b.start_time);
    });
    for (const b of sorted) {
        if (!map.has(b.date)) map.set(b.date, []);
        map.get(b.date).push(b);
    }
    return Array.from(map.entries()).map(([date, items]) => {
        const d = new Date(date + "T00:00:00");
        return {
            date,
            label: d.toLocaleDateString("id-ID", {
                weekday: "long",
                day: "numeric",
                month: "long",
            }),
            shortDay: d.getDate(),
            shortMonth: MONTH_SHORT[d.getMonth()],
            items,
        };
    });
});

const PREVIEW_COUNT = 4;
const expanded = ref(false);

const visibleGroups = computed(() => {
    if (expanded.value || selectedDate.value) return groupedBookings.value;
    let count = 0;
    const result = [];
    for (const g of groupedBookings.value) {
        if (count >= PREVIEW_COUNT) break;
        const slice = g.items.slice(0, PREVIEW_COUNT - count);
        result.push({ ...g, items: slice });
        count += slice.length;
    }
    return result;
});

const totalBookings = computed(() => filteredBookings.value.length);
const hiddenCount = computed(() => totalBookings.value - PREVIEW_COUNT);

const todayStr = fmtDate(today);
const summaryBookings = computed(() =>
    selectedDate.value
        ? filteredBookings.value
        : props.bookings.filter((b) => b.date === todayStr),
);

// ─── Services filter ──────────────────────────────────────────────────────────
const serviceSearch = ref("");
const filteredServices = computed(() =>
    props.services.filter((s) => {
        if (!serviceSearch.value) return true;
        const q = serviceSearch.value.toLowerCase();
        return (
            s.name.toLowerCase().includes(q) ||
            (s.description ?? "").toLowerCase().includes(q)
        );
    }),
);

function formatPrice(price) {
    if (price == null) return "Gratis";
    if (price === 0) return "Gratis";
    return "Rp " + Number(price).toLocaleString("id-ID");
}

// ─── Manager ──────────────────────────────────────────────────────────────────
const manager = computed(() => props.lab?.admins?.[0] ?? null);
const managerInitial = computed(
    () => manager.value?.name?.charAt(0)?.toUpperCase() ?? "L",
);
</script>

<template>
    <div class="space-y-4">
        <!-- ══ HEADER ══════════════════════════════════════════════════════════ -->
        <div
            class="bg-white rounded-2xl px-5 py-4 flex items-center gap-4 border border-gray-100"
        >
            <div
                class="w-11 h-11 rounded-xl flex items-center justify-center font-bold text-base shrink-0"
                style="
                    background-color: rgba(245, 169, 29, 0.15);
                    color: #92400e;
                "
            >
                {{ managerInitial }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1
                        class="text-base font-bold truncate"
                        style="color: #060606"
                    >
                        {{ lab.name }}
                    </h1>
                    <span
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold"
                        style="
                            background-color: rgba(245, 169, 29, 0.15);
                            color: #92400e;
                        "
                    >
                        <svg
                            class="w-3 h-3"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        Terverifikasi
                    </span>
                </div>
                <p class="text-xs text-gray-400 truncate mt-0.5">
                    {{
                        lab.description ??
                        "Laboratorium riset & layanan teknologi."
                    }}
                </p>
            </div>
            <div class="hidden sm:flex items-center gap-4 shrink-0 text-center">
                <div>
                    <p class="text-sm font-bold" style="color: #060606">
                        {{ bookings.length }}
                    </p>
                    <p class="text-[11px] text-gray-400">Booking</p>
                </div>
                <div class="w-px h-7 bg-gray-100"></div>
                <div>
                    <p class="text-sm font-bold" style="color: #060606">
                        {{ services.length }}
                    </p>
                    <p class="text-[11px] text-gray-400">Layanan</p>
                </div>
            </div>
        </div>

        <!-- ══ MAIN GRID ═══════════════════════════════════════════════════════ -->
        <div
            class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,1.1fr)] gap-4"
        >
            <!-- ── COL 1: Info + Booking Actions ──────────────────────────────── -->
            <div class="space-y-4">
                <!-- Lab info card -->
                <div
                    class="bg-white rounded-2xl p-4 border border-gray-100 space-y-3"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="w-12 h-12 rounded-xl flex items-center justify-center font-bold text-lg shrink-0"
                            style="
                                background: linear-gradient(
                                    135deg,
                                    rgba(245, 169, 29, 0.25) 0%,
                                    rgba(245, 169, 29, 0.08) 100%
                                );
                                color: #92400e;
                            "
                        >
                            {{ managerInitial }}
                        </div>
                        <div class="min-w-0">
                            <p
                                class="text-[11px] text-gray-400 leading-none mb-0.5"
                            >
                                Pengelola
                            </p>
                            <p
                                class="text-sm font-semibold truncate"
                                style="color: #060606"
                            >
                                {{ manager?.name ?? "Admin Lab" }}
                            </p>
                            <p class="text-[11px] text-gray-400">Lab Manager</p>
                        </div>
                    </div>

                    <div class="h-px bg-gray-50"></div>

                    <div>
                        <p class="text-sm font-semibold" style="color: #060606">
                            {{ lab.name }}
                        </p>
                        <p
                            class="text-xs text-gray-500 mt-1 leading-relaxed line-clamp-4"
                        >
                            {{
                                lab.description ??
                                "Laboratorium ini menyediakan fasilitas riset, praktikum, dan layanan teknologi terpadu."
                            }}
                        </p>
                    </div>

                    <div class="h-px bg-gray-50"></div>

                    <div class="space-y-2">
                        <div
                            v-if="lab.location"
                            class="flex items-center gap-2 text-xs text-gray-500"
                        >
                            <div
                                class="w-6 h-6 rounded-md flex items-center justify-center shrink-0"
                                style="
                                    background-color: rgba(245, 169, 29, 0.1);
                                "
                            >
                                <svg
                                    class="w-3 h-3"
                                    style="color: #f5a91d"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                    />
                                </svg>
                            </div>
                            <span class="truncate">{{ lab.location }}</span>
                        </div>
                        <div
                            class="flex items-center gap-2 text-xs text-gray-500"
                        >
                            <div
                                class="w-6 h-6 rounded-md flex items-center justify-center shrink-0"
                                style="
                                    background-color: rgba(245, 169, 29, 0.1);
                                "
                            >
                                <svg
                                    class="w-3 h-3"
                                    style="color: #f5a91d"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            08:00 – 17:00
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <div
                                class="w-6 h-6 rounded-md flex items-center justify-center shrink-0"
                                style="background-color: rgba(22, 163, 74, 0.1)"
                            >
                                <svg
                                    class="w-3 h-3"
                                    style="color: #16a34a"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            <span style="color: #16a34a" class="font-medium"
                                >Aktif & Tersedia</span
                            >
                        </div>
                    </div>
                </div>

                <!-- Booking action card -->
                <div
                    class="bg-white rounded-2xl p-4 border border-gray-100 space-y-2.5"
                >
                    <p
                        class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide"
                    >
                        Buat Booking
                    </p>

                    <Link
                        :href="
                            route('bookings.create', {
                                lab: lab.id,
                                type: 'free',
                            })
                        "
                        class="flex items-center gap-2.5 w-full p-3 rounded-lg border border-transparent transition-all duration-150 group hover:border-amber-200"
                        style="background-color: rgba(245, 169, 29, 0.07)"
                    >
                        <div
                            class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                            style="background-color: rgba(245, 169, 29, 0.18)"
                        >
                            <svg
                                style="
                                    width: 16px;
                                    height: 16px;
                                    color: #92400e;
                                "
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 14l9-5-9-5-9 5 9 5z"
                                />
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"
                                />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-xs font-semibold"
                                style="color: #060606"
                            >
                                Booking Kuliah
                            </p>
                            <p class="text-[11px] text-gray-400">
                                Akademik · Gratis
                            </p>
                        </div>
                        <svg
                            class="w-3.5 h-3.5 text-gray-300 group-hover:text-amber-400 transition shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 5l7 7-7 7"
                            />
                        </svg>
                    </Link>

                    <Link
                        :href="
                            route('bookings.create', {
                                lab: lab.id,
                                type: 'paid',
                            })
                        "
                        class="flex items-center gap-2.5 w-full p-3 rounded-lg border border-transparent transition-all duration-150 group hover:border-indigo-200"
                        style="background-color: rgba(99, 102, 241, 0.06)"
                    >
                        <div
                            class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                            style="background-color: rgba(99, 102, 241, 0.14)"
                        >
                            <svg
                                style="
                                    width: 16px;
                                    height: 16px;
                                    color: #4338ca;
                                "
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"
                                />
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-xs font-semibold"
                                style="color: #060606"
                            >
                                Kegiatan Lain
                            </p>
                            <p class="text-[11px] text-gray-400">
                                UKM / Riset · Berbayar
                            </p>
                        </div>
                        <svg
                            class="w-3.5 h-3.5 text-gray-300 group-hover:text-indigo-400 transition shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 5l7 7-7 7"
                            />
                        </svg>
                    </Link>

                    <Link
                        v-if="services.length > 0"
                        :href="route('labs.services.index', lab.id)"
                        class="flex items-center gap-2.5 w-full px-3 py-2.5 rounded-lg font-semibold text-xs transition-all duration-150 hover:opacity-90"
                        style="background-color: #f5a91d; color: #060606"
                    >
                        <svg
                            style="width: 16px; height: 16px"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.75"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                            />
                        </svg>
                        Katalog Layanan
                        <svg
                            class="w-3.5 h-3.5 ml-auto shrink-0"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2.5"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M9 5l7 7-7 7"
                            />
                        </svg>
                    </Link>

                    <!-- Admin actions -->
                    <template v-if="canManage">
                        <div class="pt-1 border-t border-gray-50">
                            <p
                                class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mb-2"
                            >
                                Kelola Lab
                            </p>
                            <Link
                                :href="route('lab-admin.labs.edit', lab.id)"
                                class="flex items-center gap-2.5 w-full px-3 py-2 rounded-lg text-xs font-medium text-gray-600 hover:bg-gray-50 transition"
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
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                                Edit Info Lab
                            </Link>
                            <Link
                                :href="
                                    route('lab-admin.bookings.index', {
                                        lab: lab.id,
                                    })
                                "
                                class="flex items-center gap-2.5 w-full px-3 py-2 rounded-lg text-xs font-medium text-gray-600 hover:bg-gray-50 transition"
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
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                    />
                                </svg>
                                Kelola Booking
                            </Link>
                        </div>
                    </template>
                </div>
            </div>

            <!-- ── COL 2: Schedule Timeline ───────────────────────────────────── -->
            <div class="space-y-4">
                <div class="bg-white rounded-2xl p-5 border border-gray-100">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h2
                                class="text-sm font-semibold"
                                style="color: #060606"
                            >
                                Schedule Timeline
                            </h2>
                            <p class="text-[11px] text-gray-400 mt-0.5">
                                <template v-if="selectedDate">
                                    {{
                                        selectedDate.toLocaleDateString(
                                            "id-ID",
                                            {
                                                weekday: "long",
                                                day: "numeric",
                                                month: "long",
                                                year: "numeric",
                                            },
                                        )
                                    }}
                                    <button
                                        class="ml-1 underline hover:text-gray-600 transition"
                                        @click="selectedDate = null"
                                    >
                                        Lihat semua
                                    </button>
                                </template>
                                <template v-else>Semua booking aktif</template>
                            </p>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-full text-[11px] font-semibold"
                            :style="
                                totalBookings > 0
                                    ? 'background-color:rgba(245,169,29,0.12);color:#92400e;'
                                    : 'background-color:#f3f4f6;color:#9ca3af;'
                            "
                        >
                            {{ totalBookings }} jadwal
                        </span>
                    </div>

                    <!-- Empty state -->
                    <div
                        v-if="groupedBookings.length === 0"
                        class="py-14 flex flex-col items-center gap-3"
                    >
                        <div
                            class="w-12 h-12 rounded-2xl flex items-center justify-center"
                            style="background-color: rgba(245, 169, 29, 0.08)"
                        >
                            <svg
                                class="w-6 h-6"
                                style="color: #f5a91d"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.5"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                />
                            </svg>
                        </div>
                        <p class="text-xs text-gray-300">Tidak ada jadwal</p>
                    </div>

                    <!-- Grouped list -->
                    <div v-else class="space-y-6">
                        <div v-for="group in visibleGroups" :key="group.date">
                            <div class="flex items-center gap-3 mb-3">
                                <div
                                    class="flex flex-col items-center justify-center w-10 h-10 rounded-lg shrink-0"
                                    style="
                                        background-color: rgba(
                                            245,
                                            169,
                                            29,
                                            0.12
                                        );
                                    "
                                >
                                    <span
                                        class="text-sm font-bold leading-none"
                                        style="color: #92400e"
                                        >{{ group.shortDay }}</span
                                    >
                                    <span
                                        class="text-[9px] font-semibold uppercase leading-none mt-0.5"
                                        style="color: #f5a91d"
                                        >{{ group.shortMonth }}</span
                                    >
                                </div>
                                <div>
                                    <p
                                        class="text-xs font-semibold capitalize"
                                        style="color: #060606"
                                    >
                                        {{ group.label }}
                                    </p>
                                    <p class="text-[11px] text-gray-400">
                                        {{ group.items.length }} kegiatan
                                    </p>
                                </div>
                                <div class="flex-1 h-px bg-gray-100 ml-1"></div>
                            </div>

                            <div class="space-y-2" style="margin-left: 52px">
                                <div
                                    v-for="b in group.items"
                                    :key="b.id"
                                    class="flex items-start gap-3 p-3 rounded-lg cursor-pointer hover:shadow-sm hover:scale-[1.01] transition-all duration-150"
                                    :style="`background-color: ${getStyle(b.type).bg}; border-left: 2.5px solid ${getStyle(b.type).border};`"
                                >
                                    <div
                                        class="shrink-0 text-right"
                                        style="min-width: 48px"
                                    >
                                        <p
                                            class="text-[11px] font-semibold leading-none tabular-nums"
                                            :style="`color: ${getStyle(b.type).text};`"
                                        >
                                            {{ b.start_time?.substring(0, 5) }}
                                        </p>
                                        <p
                                            class="text-[10px] text-gray-400 mt-0.5 tabular-nums"
                                        >
                                            {{ b.end_time?.substring(0, 5) }}
                                        </p>
                                    </div>
                                    <div
                                        class="flex flex-col items-center mt-1 shrink-0"
                                    >
                                        <div
                                            class="w-1.5 h-1.5 rounded-full"
                                            :style="`background-color: ${getStyle(b.type).border};`"
                                        ></div>
                                        <div
                                            class="w-px mt-0.5"
                                            :style="`background-color: ${getStyle(b.type).border}44; min-height: 18px;`"
                                        ></div>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p
                                            class="text-xs font-semibold truncate"
                                            style="color: #060606"
                                        >
                                            {{ b.purpose ?? "Kegiatan Lab" }}
                                        </p>
                                        <div
                                            class="flex items-center gap-2 mt-1 flex-wrap"
                                        >
                                            <span
                                                v-if="b.user?.name"
                                                class="text-[11px] text-gray-500 truncate"
                                                >{{ b.user.name }}</span
                                            >
                                            <span
                                                class="inline-block text-[10px] px-1.5 py-0.5 rounded font-medium"
                                                :style="`background-color: ${getStyle(b.type).border}18; color: ${getStyle(b.type).text};`"
                                            >
                                                {{ getStyle(b.type).label }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Expand / collapse -->
                    <div
                        v-if="!selectedDate && hiddenCount > 0"
                        class="mt-5 pt-4 border-t border-gray-50 flex justify-center"
                    >
                        <button
                            class="flex items-center gap-1.5 text-xs font-medium text-gray-400 hover:text-gray-700 transition-colors duration-150"
                            @click="expanded = !expanded"
                        >
                            <template v-if="!expanded">
                                Lihat semua jadwal ({{ hiddenCount }} lainnya)
                                <svg
                                    class="w-3.5 h-3.5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M19 9l-7 7-7-7"
                                    />
                                </svg>
                            </template>
                            <template v-else>
                                Sembunyikan
                                <svg
                                    class="w-3.5 h-3.5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M5 15l7-7 7 7"
                                    />
                                </svg>
                            </template>
                        </button>
                    </div>
                </div>

                <!-- Services section -->
                <div
                    v-if="services.length > 0"
                    class="bg-white rounded-2xl p-5 border border-gray-100"
                >
                    <div class="flex items-center justify-between mb-4">
                        <h2
                            class="text-sm font-semibold"
                            style="color: #060606"
                        >
                            Layanan Lab
                        </h2>
                        <span class="text-[11px] text-gray-400"
                            >{{ services.length }} layanan</span
                        >
                    </div>
                    <div class="mb-3">
                        <input
                            v-model="serviceSearch"
                            type="text"
                            placeholder="Cari layanan..."
                            class="w-full px-3 py-2 rounded-xl border border-gray-200 text-xs focus:outline-none focus:border-[#F5A91D] transition"
                        />
                    </div>
                    <div class="space-y-2">
                        <div
                            v-for="s in filteredServices"
                            :key="s.id"
                            class="flex items-center gap-3 p-3 rounded-xl border border-gray-50 hover:border-gray-200 transition-all"
                        >
                            <div
                                class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
                                style="
                                    background-color: rgba(245, 169, 29, 0.1);
                                "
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
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                    />
                                </svg>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p
                                    class="text-xs font-semibold truncate"
                                    style="color: #060606"
                                >
                                    {{ s.name }}
                                </p>
                                <p class="text-[11px] text-gray-400 truncate">
                                    {{ s.description ?? "—" }}
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p
                                    class="text-xs font-semibold"
                                    style="color: #060606"
                                >
                                    {{ formatPrice(s.price) }}
                                </p>
                                <p
                                    v-if="s.unit"
                                    class="text-[11px] text-gray-400"
                                >
                                    / {{ s.unit }}
                                </p>
                            </div>
                            <span
                                class="w-2 h-2 rounded-full shrink-0"
                                :style="
                                    s.is_active
                                        ? 'background-color:#22c55e;'
                                        : 'background-color:#d1d5db;'
                                "
                            ></span>
                        </div>
                        <div
                            v-if="filteredServices.length === 0"
                            class="py-6 text-center"
                        >
                            <p class="text-xs text-gray-400">
                                Tidak ada layanan ditemukan
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── COL 3: Mini Calendar + Summary ────────────────────────────── -->
            <div class="space-y-4">
                <!-- Mini calendar -->
                <div class="bg-white rounded-2xl p-4 border border-gray-100">
                    <div class="flex items-center justify-between mb-3">
                        <span
                            class="text-xs font-semibold"
                            style="color: #060606"
                        >
                            {{ MONTH_FULL[calMonthIdx] }} {{ calYear }}
                        </span>
                        <div class="flex gap-0.5">
                            <button
                                class="w-6 h-6 flex items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 transition"
                                @click="prevMonth"
                            >
                                <svg
                                    class="w-3 h-3"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 19l-7-7 7-7"
                                    />
                                </svg>
                            </button>
                            <button
                                class="w-6 h-6 flex items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 transition"
                                @click="nextMonth"
                            >
                                <svg
                                    class="w-3 h-3"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9 5l7 7-7 7"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-7 mb-1">
                        <div
                            v-for="d in DAY_NAMES"
                            :key="d"
                            class="text-center text-[10px] font-medium text-gray-300 py-0.5"
                        >
                            {{ d }}
                        </div>
                    </div>

                    <div class="grid grid-cols-7 gap-y-0.5">
                        <div
                            v-for="(cell, i) in calCells"
                            :key="i"
                            class="flex items-center justify-center"
                        >
                            <button
                                v-if="cell"
                                class="relative w-7 h-7 rounded-full text-[11px] transition-all duration-150 flex items-center justify-center"
                                :class="[
                                    selectedDate &&
                                    isSameDay(cell, selectedDate)
                                        ? 'text-[#060606] font-bold'
                                        : isSameDay(cell, today)
                                          ? 'text-[#F5A91D] font-semibold'
                                          : 'text-gray-500 hover:bg-gray-100',
                                ]"
                                :style="
                                    selectedDate &&
                                    isSameDay(cell, selectedDate)
                                        ? 'background-color: #F5A91D;'
                                        : ''
                                "
                                @click="selectDay(cell)"
                            >
                                {{ cell.getDate() }}
                                <span
                                    v-if="
                                        hasBooking(cell) &&
                                        !(
                                            selectedDate &&
                                            isSameDay(cell, selectedDate)
                                        )
                                    "
                                    class="absolute bottom-0.5 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full"
                                    style="background-color: #f5a91d"
                                ></span>
                            </button>
                            <div v-else></div>
                        </div>
                    </div>

                    <div
                        class="flex items-center gap-3 mt-3 pt-3 border-t border-gray-50"
                    >
                        <div
                            class="flex items-center gap-1.5 text-[11px] text-gray-400"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full"
                                style="background-color: #f5a91d"
                            ></span>
                            Ada jadwal
                        </div>
                        <div
                            class="flex items-center gap-1.5 text-[11px] text-gray-400"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full bg-gray-200"
                            ></span>
                            Kosong
                        </div>
                        <button
                            v-if="selectedDate"
                            class="ml-auto text-[11px] text-gray-400 hover:text-gray-600 underline transition"
                            @click="selectedDate = null"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <!-- Quick summary -->
                <div class="bg-white rounded-2xl p-4 border border-gray-100">
                    <h3
                        class="text-xs font-semibold mb-3"
                        style="color: #060606"
                    >
                        {{ selectedDate ? "Jadwal Terpilih" : "Hari Ini" }}
                    </h3>

                    <div
                        v-if="summaryBookings.length === 0"
                        class="text-center py-4"
                    >
                        <p class="text-[11px] text-gray-400">
                            Tidak ada jadwal
                        </p>
                    </div>

                    <ul v-else class="space-y-2">
                        <li
                            v-for="b in summaryBookings.slice(0, 5)"
                            :key="b.id"
                            class="flex items-center gap-2"
                        >
                            <span
                                class="w-1.5 h-1.5 rounded-full shrink-0"
                                :style="`background-color: ${getStyle(b.type).border};`"
                            ></span>
                            <span
                                class="text-[11px] text-gray-600 truncate flex-1"
                                >{{ b.purpose ?? "Kegiatan" }}</span
                            >
                            <span
                                class="text-[11px] text-gray-400 shrink-0 tabular-nums"
                                >{{ b.start_time?.substring(0, 5) }}</span
                            >
                        </li>
                    </ul>
                    <p
                        v-if="summaryBookings.length > 5"
                        class="text-[11px] text-gray-400 mt-2"
                    >
                        +{{ summaryBookings.length - 5 }} lainnya
                    </p>
                </div>

                <!-- Booking type legend -->
                <div
                    class="bg-white rounded-2xl p-4 border border-gray-100 space-y-2"
                >
                    <p
                        class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mb-1"
                    >
                        Tipe Booking
                    </p>
                    <div
                        v-for="(s, k) in typeStyle"
                        :key="k"
                        class="flex items-center gap-2.5 p-2.5 rounded-lg"
                        :style="`background-color: ${s.bg};`"
                    >
                        <span
                            class="w-2.5 h-2.5 rounded-sm shrink-0"
                            :style="`background-color: ${s.border};`"
                        ></span>
                        <span
                            class="text-xs font-medium"
                            :style="`color: ${s.text};`"
                            >{{ s.label }}</span
                        >
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
