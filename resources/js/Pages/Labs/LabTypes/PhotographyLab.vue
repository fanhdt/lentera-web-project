<script setup>
import { ref, computed } from "vue";
import { Link } from "@inertiajs/vue3";

const props = defineProps({
    lab: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
    bookings: { type: Array, default: () => [] },
    bookedSlots: { type: Array, default: () => [] },
    date: { type: String, default: "" },
    services: { type: Array, default: () => [] },
    portfolio: { type: Array, default: () => [] },
});

// ─── IMAGE HELPER ──────────────────────────────────────────────────────────────
/**
 */
const IMAGE_FALLBACK =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='200' viewBox='0 0 400 200'%3E%3Crect width='400' height='200' fill='%23F3F4F6'/%3E%3Cpath d='M160 120l40-50 30 36 20-24 40 38H160z' fill='%23D1D5DB'/%3E%3Ccircle cx='240' cy='85' r='16' fill='%23D1D5DB'/%3E%3C/svg%3E";

function imgSrc(service) {
    if (service.image_url_formatted) return service.image_url_formatted;
    if (service.image) return `/storage/${service.image}`;
    return IMAGE_FALLBACK;
}

// ─── LOGIKA GROUPING PORTFOLIO ─────────────────────────────────────────────────
const groupedPortfolio = computed(() => {
    const groups = {};
    props.portfolio.forEach((photo) => {
        const photogName = photo.photographer ? photo.photographer : "Koleksi Umum Studio";
        if (!groups[photogName]) groups[photogName] = { name: photogName, photos: [] };
        groups[photogName].photos.push(photo);
    });
    return Object.values(groups);
});

// ─── Portfolio Logic ────────────────────────────────────────────────────────────
const lightboxOpen = ref(false);
const lightboxPhoto = ref(null);
function openLightbox(photo) { lightboxPhoto.value = photo; lightboxOpen.value = true; }
function closeLightbox() { lightboxOpen.value = false; lightboxPhoto.value = null; }

function formatPrice(price) {
    if (price == null || price === 0) return "Gratis";
    return "Rp " + Number(price).toLocaleString("id-ID");
}

function scrollTo(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: "smooth", block: "start" });
}

// ─── Manager ───────────────────────────────────────────────────────────────────
const manager = computed(() => props.lab?.admins?.[0] ?? null);
const managerInitial = computed(() => manager.value?.name?.charAt(0)?.toUpperCase() ?? "L");

// ─── Calendar Logic ─────────────────────────────────────────────────────────────
const today = new Date();

function fmtDate(d) {
    return [d.getFullYear(), String(d.getMonth() + 1).padStart(2, "0"), String(d.getDate()).padStart(2, "0")].join("-");
}
function isSameDay(a, b) {
    return a && b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
}

const selectedDate = ref(props.date ? new Date(props.date + "T00:00:00") : null);
const calOrigin = ref(new Date(today.getFullYear(), today.getMonth(), 1));

const calYear = computed(() => calOrigin.value.getFullYear());
const calMonthIdx = computed(() => calOrigin.value.getMonth());

const MONTH_FULL = ["Januari","Februari","Maret","April","Mei","Juni","Juli","Agustus","September","Oktober","November","Desember"];
const MONTH_SHORT = ["Jan","Feb","Mar","Apr","Mei","Jun","Jul","Agu","Sep","Okt","Nov","Des"];
const DAY_NAMES = ["Min","Sen","Sel","Rab","Kam","Jum","Sab"];

const calCells = computed(() => {
    const first = new Date(calYear.value, calMonthIdx.value, 1);
    const last = new Date(calYear.value, calMonthIdx.value + 1, 0);
    const cells = Array(first.getDay()).fill(null);
    for (let d = 1; d <= last.getDate(); d++) cells.push(new Date(calYear.value, calMonthIdx.value, d));
    return cells;
});

function prevMonth() { calOrigin.value = new Date(calYear.value, calMonthIdx.value - 1, 1); }
function nextMonth() { calOrigin.value = new Date(calYear.value, calMonthIdx.value + 1, 1); }

function hasBooking(d) {
    if (!d) return false;
    const ds = fmtDate(d);
    return props.bookings.some((b) => b.date === ds);
}

function selectDay(d) {
    if (!d) return;
    if (selectedDate.value && isSameDay(d, selectedDate.value)) selectedDate.value = null;
    else selectedDate.value = d;
}

const typeStyle = {
    free: { bg: "rgba(245,169,29,0.10)", border: "#F5A91D", text: "#92400e", label: "Kuliah" },
    paid: { bg: "rgba(99,102,241,0.09)", border: "#6366f1", text: "#3730a3", label: "Non-Kuliah" },
};
function getStyle(type) { return typeStyle[type] ?? typeStyle.paid; }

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
            date, label: d.toLocaleDateString("id-ID", { weekday: "long", day: "numeric", month: "long" }),
            shortDay: d.getDate(), shortMonth: MONTH_SHORT[d.getMonth()], items,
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
    selectedDate.value ? filteredBookings.value : props.bookings.filter((b) => b.date === todayStr),
);

const serviceSearch = ref("");
const filteredServices = computed(() =>
    props.services.filter((s) => {
        if (!serviceSearch.value) return true;
        const q = serviceSearch.value.toLowerCase();
        return s.name.toLowerCase().includes(q) || (s.description ?? "").toLowerCase().includes(q);
    }),
);
</script>

<template>
    <div class="space-y-10">
        <!-- ══ 1. HERO SECTION ════════════════════════════════════════════════ -->
        <div class="relative bg-white rounded-[2rem] p-6 lg:p-10 shadow-sm border border-gray-100 overflow-hidden">
            <div class="absolute -top-32 -left-32 w-96 h-96 bg-purple-200/40 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-amber-100/50 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
                <div class="space-y-6">
                    <div class="inline-block px-4 py-1.5 rounded-full border border-gray-200 bg-white/50 backdrop-blur-sm text-xs font-medium text-gray-500">
                        ✨ Fasilitas Akademik & Studio Komersil
                    </div>
                    <h1 class="text-4xl lg:text-5xl font-extrabold text-gray-900 leading-[1.1] tracking-tight">
                        {{ lab.name }}<br />
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-gray-900 to-gray-500">Create. Capture. Remember.</span>
                    </h1>
                    <p class="text-gray-500 leading-relaxed max-w-md">
                        {{ lab.description ?? "Studio foto profesional yang cocok untuk keperluan wisuda, keluarga, pas foto, personal branding, sampai tugas riset multimedia." }}
                    </p>
                    <div class="flex flex-wrap gap-3 pt-4">
                        <Link :href="route('labs.services.index', lab.id)" class="px-6 py-3 bg-gray-900 text-white rounded-xl text-sm font-semibold hover:bg-black transition shadow-md">
                            Lihat Paket Studio &rarr;
                        </Link>
                        <button @click="scrollTo('portfolio')" class="px-6 py-3 bg-white border border-gray-200 text-gray-700 rounded-xl text-sm font-semibold hover:bg-gray-50 transition">
                            Lihat Portfolio
                        </button>
                    </div>
                </div>

                <div class="relative">
                    <div class="aspect-[4/3] rounded-[2rem] overflow-hidden shadow-lg relative group">
                        <img
                            src="https://images.unsplash.com/photo-1600607686527-6fb886090705?q=80&w=1000&auto=format&fit=crop"
                            alt="Studio"
                            class="w-full h-full object-cover transition duration-700 group-hover:scale-105"
                        />
                        <div class="absolute bottom-6 left-6 px-4 py-2 bg-white/80 backdrop-blur-md border border-white/40 rounded-xl shadow-sm">
                            <p class="text-[10px] text-gray-500 font-medium">Studio Terverifikasi</p>
                            <p class="text-xs font-bold text-gray-900">We Serve You Better</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ══ 2. PORTFOLIO SECTION ═══════════════════════════════════════════ -->
        <section id="portfolio" v-if="portfolio.length > 0" class="pt-6">
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900">Portofolio Karya</h2>
                <p class="text-xs text-gray-500 mt-1">Galeri hasil foto dari tim studio kami.</p>
            </div>

            <div class="space-y-12">
                <div v-for="group in groupedPortfolio" :key="group.name" class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-100 shadow-sm">
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-12 h-12 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-lg font-bold text-gray-600">
                            {{ group.name.charAt(0).toUpperCase() }}
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">{{ group.name }}</h3>
                            <p class="text-xs font-medium text-gray-500">Fotografer</p>
                        </div>
                        <div class="ml-auto">
                            <span class="bg-gray-50 text-gray-600 text-xs px-3 py-1 rounded-full font-bold border border-gray-100">{{ group.photos.length }} Karya</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                        <button
                            v-for="photo in group.photos"
                            :key="photo.id"
                            class="aspect-square rounded-2xl overflow-hidden group relative bg-gray-100 border border-gray-100"
                            @click="openLightbox(photo)"
                        >
                            <img
                                v-if="photo.image_url_formatted"
                                :src="photo.image_url_formatted"
                                :alt="photo.title"
                                class="w-full h-full object-cover transition duration-500 group-hover:scale-110"
                            />
                            <div v-if="photo.category" class="absolute top-2 left-2 px-2 py-1 bg-black/50 backdrop-blur-sm text-white text-[9px] rounded-md opacity-0 group-hover:opacity-100 transition">
                                {{ photo.category }}
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══ 3. LAYANAN / PAKET SECTION ════════════════════════════════════ -->
        <section id="layanan" class="pt-6 border-t border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Pilihan Paket & Layanan</h2>
                    <p class="text-xs text-gray-500 mt-1">Temukan paket fotografi yang sesuai dengan kebutuhanmu.</p>
                </div>
                <Link :href="route('labs.services.index', lab.id)" class="text-xs font-semibold text-[#F5A91D] hover:underline">
                    Lihat Semua Katalog &rarr;
                </Link>
            </div>

            <div v-if="services.length === 0" class="bg-gray-50 rounded-2xl p-8 text-center border border-gray-200 border-dashed">
                <p class="text-sm text-gray-400">Belum ada paket layanan komersil yang ditambahkan.</p>
            </div>

            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="s in services.slice(0, 3)"
                    :key="s.id"
                    class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition overflow-hidden"
                >
                    <!-- BUG FIX: gunakan imgSrc(s) bukan s.image_url -->
                    <div class="relative w-full aspect-[16/9] bg-gray-100 overflow-hidden">
                        <img
                            :src="imgSrc(s)"
                            :alt="s.name"
                            class="w-full h-full object-cover transition duration-500 hover:scale-105"
                            @error="$event.target.src = IMAGE_FALLBACK"
                        />
                        <span
                            class="absolute top-2 left-2 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wide"
                            :class="s.type === 'sewa' ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700'"
                        >
                            {{ s.type === "sewa" ? "Sewa" : "Jasa" }}
                        </span>
                    </div>

                    <div class="p-5">
                        <h3 class="text-base font-bold text-gray-900 mb-1 truncate">{{ s.name }}</h3>
                        <p class="text-xs text-gray-500 line-clamp-2 h-8">{{ s.description ?? "Layanan studio profesional." }}</p>

                        <div class="mt-4 mb-4 pb-4 border-b border-gray-50 flex items-baseline gap-1">
                            <span class="text-xl font-black text-[#F5A91D]">{{ formatPrice(s.price ?? s.price_per_day) }}</span>
                            <span v-if="s.type === 'sewa'" class="text-[10px] text-gray-400 font-medium">/hari</span>
                        </div>

                        <Link
                            :href="route('labs.services.index', lab.id)"
                            class="block w-full text-center py-2.5 rounded-xl text-xs font-bold bg-gray-50 text-gray-700 hover:bg-gray-100 transition"
                        >
                            Lihat Detail di Katalog
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══ 4. BOOKING & JADWAL ════════════════════════════════════════════ -->
        <section id="jadwal" class="pt-6 border-t border-gray-100">
            <div class="mb-6">
                <h2 class="text-xl font-bold text-gray-900">Jadwal & Reservasi Ruangan</h2>
                <p class="text-xs text-gray-500 mt-1">Cek jadwal pemakaian studio dan ajukan peminjaman lab.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,1.1fr)] gap-4">
                <!-- COL 1: Info + Booking Actions -->
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl p-4 border border-gray-100 space-y-3">
                        <div class="flex items-center gap-3">
                            <div class="w-12 h-12 rounded-xl flex items-center justify-center font-bold text-lg shrink-0" style="background:linear-gradient(135deg,rgba(245,169,29,.25) 0%,rgba(245,169,29,.08) 100%);color:#92400e;">
                                {{ managerInitial }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-[11px] text-gray-400 leading-none mb-0.5">Pengelola</p>
                                <p class="text-sm font-semibold truncate text-gray-900">{{ manager?.name ?? "Admin Lab" }}</p>
                                <p class="text-[11px] text-gray-400">Lab Manager</p>
                            </div>
                        </div>
                        <div class="h-px bg-gray-50"></div>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2 text-xs text-gray-500">
                                <div class="w-6 h-6 rounded-md flex items-center justify-center shrink-0 bg-amber-50">
                                    <svg class="w-3 h-3 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                08:00 – 17:00
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <div class="w-6 h-6 rounded-md flex items-center justify-center shrink-0 bg-green-50">
                                    <svg class="w-3 h-3 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </div>
                                <span class="text-green-600 font-medium">Aktif & Tersedia</span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-4 border border-gray-100 space-y-2.5">
                        <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide">Buat Booking</p>

                        <Link :href="route('bookings.create', { lab: lab.id, type: 'free' })"
                            class="flex items-center gap-2.5 w-full p-3 rounded-lg border border-transparent transition-all duration-150 group hover:border-amber-200"
                            style="background-color:rgba(245,169,29,0.07)">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0" style="background-color:rgba(245,169,29,0.18)">
                                <svg style="width:16px;height:16px;color:#92400e" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-gray-900">Booking Kuliah</p>
                                <p class="text-[11px] text-gray-400">Akademik · Gratis</p>
                            </div>
                            <svg class="w-3.5 h-3.5 text-gray-300 group-hover:text-amber-400 transition shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </Link>

                        <Link :href="route('labs.services.index', lab.id)"
                            class="flex items-center gap-2.5 w-full px-3 py-2.5 rounded-lg font-semibold text-xs transition-all duration-150 hover:opacity-90"
                            style="background-color:#f5a91d;color:#060606">
                            <svg style="width:16px;height:16px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                            Katalog Layanan Lab
                            <svg class="w-3.5 h-3.5 ml-auto shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </Link>

                        <template v-if="canManage">
                            <div class="pt-1 border-t border-gray-50">
                                <p class="text-[11px] font-semibold text-gray-400 uppercase tracking-wide mb-2 mt-2">Kelola Lab</p>
                                <Link :href="route('lab-admin.portfolios.index', { lab: lab.id })"
                                    class="flex items-center gap-2.5 w-full px-3 py-2 rounded-lg text-xs font-medium text-gray-600 hover:bg-gray-50 transition">
                                    <svg class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    Kelola Portofolio
                                </Link>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- COL 2: Schedule Timeline -->
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl p-5 border border-gray-100">
                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <h2 class="text-sm font-semibold text-gray-900">Schedule Timeline</h2>
                                <p class="text-[11px] text-gray-400 mt-0.5">
                                    <template v-if="selectedDate">
                                        {{ selectedDate.toLocaleDateString("id-ID", { weekday: "long", day: "numeric", month: "long", year: "numeric" }) }}
                                        <button class="ml-1 underline hover:text-gray-600 transition" @click="selectedDate = null">Lihat semua</button>
                                    </template>
                                    <template v-else>Semua booking aktif</template>
                                </p>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold"
                                :style="totalBookings > 0 ? 'background-color:rgba(245,169,29,0.12);color:#92400e;' : 'background-color:#f3f4f6;color:#9ca3af;'">
                                {{ totalBookings }} jadwal
                            </span>
                        </div>

                        <div v-if="groupedBookings.length === 0" class="py-14 flex flex-col items-center gap-3">
                            <p class="text-xs text-gray-400">Tidak ada jadwal</p>
                        </div>

                        <div v-else class="space-y-6">
                            <div v-for="group in visibleGroups" :key="group.date">
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="flex flex-col items-center justify-center w-10 h-10 rounded-lg shrink-0 bg-amber-50 text-amber-700">
                                        <span class="text-sm font-bold leading-none">{{ group.shortDay }}</span>
                                        <span class="text-[9px] font-semibold uppercase leading-none mt-0.5 text-amber-500">{{ group.shortMonth }}</span>
                                    </div>
                                    <div>
                                        <p class="text-xs font-semibold capitalize text-gray-900">{{ group.label }}</p>
                                        <p class="text-[11px] text-gray-400">{{ group.items.length }} kegiatan</p>
                                    </div>
                                    <div class="flex-1 h-px bg-gray-100 ml-1"></div>
                                </div>
                                <div class="space-y-2" style="margin-left:52px">
                                    <div v-for="b in group.items" :key="b.id"
                                        class="flex items-start gap-3 p-3 rounded-lg cursor-pointer hover:shadow-sm hover:scale-[1.01] transition-all duration-150"
                                        :style="`background-color:${getStyle(b.type).bg};border-left:2.5px solid ${getStyle(b.type).border};`">
                                        <div class="shrink-0 text-right" style="min-width:48px">
                                            <p class="text-[11px] font-semibold leading-none tabular-nums" :style="`color:${getStyle(b.type).text};`">{{ b.start_time?.substring(0, 5) }}</p>
                                            <p class="text-[10px] text-gray-400 mt-0.5 tabular-nums">{{ b.end_time?.substring(0, 5) }}</p>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-xs font-semibold truncate text-gray-900">{{ b.purpose ?? "Kegiatan Lab" }}</p>
                                            <span v-if="b.user?.name" class="text-[11px] text-gray-500 truncate">{{ b.user.name }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-if="!selectedDate && hiddenCount > 0" class="mt-5 pt-4 border-t border-gray-50 flex justify-center">
                            <button class="flex items-center gap-1.5 text-xs font-medium text-gray-400 hover:text-gray-700 transition" @click="expanded = !expanded">
                                {{ expanded ? "Sembunyikan" : `Lihat semua jadwal (${hiddenCount} lainnya)` }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- COL 3: Mini Calendar -->
                <div class="space-y-4">
                    <div class="bg-white rounded-2xl p-4 border border-gray-100">
                        <div class="flex items-center justify-between mb-3">
                            <span class="text-xs font-semibold text-gray-900">{{ MONTH_FULL[calMonthIdx] }} {{ calYear }}</span>
                            <div class="flex gap-0.5">
                                <button class="w-6 h-6 flex items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 transition" @click="prevMonth">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <button class="w-6 h-6 flex items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 transition" @click="nextMonth">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="grid grid-cols-7 mb-1">
                            <div v-for="d in DAY_NAMES" :key="d" class="text-center text-[10px] font-medium text-gray-300 py-0.5">{{ d }}</div>
                        </div>
                        <div class="grid grid-cols-7 gap-y-0.5">
                            <div v-for="(cell, i) in calCells" :key="i" class="flex items-center justify-center">
                                <button v-if="cell"
                                    class="relative w-7 h-7 rounded-full text-[11px] transition-all duration-150 flex items-center justify-center"
                                    :class="[selectedDate && isSameDay(cell, selectedDate) ? 'text-gray-900 font-bold bg-[#F5A91D]' : isSameDay(cell, today) ? 'text-[#F5A91D] font-semibold' : 'text-gray-500 hover:bg-gray-100']"
                                    @click="selectDay(cell)">
                                    {{ cell.getDate() }}
                                    <span v-if="hasBooking(cell) && !(selectedDate && isSameDay(cell, selectedDate))"
                                        class="absolute bottom-0.5 left-1/2 -translate-x-1/2 w-1 h-1 rounded-full bg-[#F5A91D]"></span>
                                </button>
                                <div v-else></div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl p-4 border border-gray-100">
                        <h3 class="text-xs font-semibold mb-3 text-gray-900">{{ selectedDate ? "Jadwal Terpilih" : "Hari Ini" }}</h3>
                        <div v-if="summaryBookings.length === 0" class="text-center py-4">
                            <p class="text-[11px] text-gray-400">Tidak ada jadwal</p>
                        </div>
                        <ul v-else class="space-y-2">
                            <li v-for="b in summaryBookings.slice(0, 5)" :key="b.id" class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full shrink-0" :style="`background-color:${getStyle(b.type).border};`"></span>
                                <span class="text-[11px] text-gray-600 truncate flex-1">{{ b.purpose ?? "Kegiatan" }}</span>
                                <span class="text-[11px] text-gray-400 shrink-0 tabular-nums">{{ b.start_time?.substring(0, 5) }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══ LIGHTBOX ════════════════════════════════════════════════════════ -->
        <Teleport to="body">
            <Transition name="fade">
                <div v-if="lightboxOpen && lightboxPhoto"
                    class="fixed inset-0 z-50 flex items-center justify-center px-4 bg-gray-900/95 backdrop-blur-sm"
                    @click.self="closeLightbox">
                    <button class="absolute top-4 right-4 w-12 h-12 flex items-center justify-center rounded-full bg-white/10 text-white hover:bg-white/20 transition" @click="closeLightbox">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <div class="flex flex-col items-center gap-4 max-w-5xl w-full">
                        <img v-if="lightboxPhoto.image_url_formatted" :src="lightboxPhoto.image_url_formatted"
                            class="max-h-[85vh] w-auto rounded-xl shadow-2xl object-contain bg-black"/>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>