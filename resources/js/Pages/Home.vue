<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import { CreditCard, Mail, MessageCircle, Cloud } from "@lucide/vue";
import { Images } from "../Utils/helper";

// ─── Auth state ───────────────────────────────────────────────────────────────
const page = usePage();
const authUser = computed(() => page.props.auth?.user ?? null);
const userInitial = computed(
    () => authUser.value?.name?.charAt(0)?.toUpperCase() ?? "?",
);
function logout() {
    router.post(route("logout"));
}

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps({
    // Data stats sekarang mengambil dari DB, default diset 0
    stats: {
        type: Object,
        default: () => ({
            labs: 0,
            services: 0,
            bookings: 0,
            users: 0,
        }),
    },
    featuredServices: {
        type: Array,
        default: () => [],
    },
});

// ─── Navbar ───────────────────────────────────────────────────────────────────
const scrolled = ref(false);
const mobileOpen = ref(false);
const userMenuOpen = ref(false);
const handleScroll = () => {
    scrolled.value = window.scrollY > 24;
};

// ─── Animated counters ────────────────────────────────────────────────────────
const counters = ref({ labs: 0, services: 0, bookings: 0, users: 0 });
function runCounters() {
    // Menggunakan data dari props (database)
    const targets = {
        labs: props.stats.labs || 0,
        services: props.stats.services || 0,
        bookings: props.stats.bookings || 0,
        users: props.stats.users || 0,
    };
    const DURATION = 1600;
    const t0 = performance.now();
    const tick = (now) => {
        const p = Math.min((now - t0) / DURATION, 1);
        const ease = 1 - Math.pow(1 - p, 3);
        Object.keys(targets).forEach((k) => {
            counters.value[k] = Math.round(targets[k] * ease);
        });
        if (p < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}

// ─── FAQ accordion ────────────────────────────────────────────────────────────
const openFaq = ref(null);
const toggleFaq = (i) => {
    openFaq.value = openFaq.value === i ? null : i;
};

// ─── Observers ────────────────────────────────────────────────────────────────
function initObservers() {
    const io = new IntersectionObserver(
        (entries) =>
            entries.forEach((e) => {
                if (e.isIntersecting) {
                    e.target.classList.add("in-view");
                    io.unobserve(e.target);
                }
            }),
        { threshold: 0.06 },
    );
    document.querySelectorAll("[data-reveal]").forEach((el) => io.observe(el));

    const statsEl = document.getElementById("metrics");
    if (statsEl) {
        const statsIO = new IntersectionObserver(
            (entries) => {
                if (entries[0].isIntersecting) {
                    runCounters();
                    statsIO.disconnect();
                }
            },
            { threshold: 0.3 },
        );
        statsIO.observe(statsEl);
    }
}

onMounted(() => {
    window.addEventListener("scroll", handleScroll, { passive: true });
    initObservers();
});
onUnmounted(() => window.removeEventListener("scroll", handleScroll));

// ─── Dynamic Services Helpers ─────────────────────────────────────────────────
const services = computed(() => props.featuredServices);

const IMAGE_FALLBACK =
    "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='400' height='200' viewBox='0 0 400 200'%3E%3Crect width='400' height='200' fill='%23F3F4F6'/%3E%3Cpath d='M160 120l40-50 30 36 20-24 40 38H160z' fill='%23D1D5DB'/%3E%3Ccircle cx='240' cy='85' r='16' fill='%23D1D5DB'/%3E%3C/svg%3E";

function imgSrc(service) {
    return service.image_url ?? service.image ?? IMAGE_FALLBACK;
}

function fmtPrice(service) {
    if (service.type === "sewa") {
        return service.price_per_day
            ? "Rp " + Number(service.price_per_day).toLocaleString("id-ID")
            : "Hubungi kami";
    }
    return service.price
        ? "Rp " + Number(service.price).toLocaleString("id-ID")
        : "Custom";
}

// ─── Static Data (Diset untuk UPI Multimedia) ─────────────────────────────────
const navLinks = [
    { label: "Fitur", href: "#features" },
    { label: "Layanan", href: "#services" },
    { label: "Cara Kerja", href: "#how" },
    { label: "FAQ", href: "#faq" },
];

const trustLogos = [
    "Universitas Pendidikan Indonesia",
    "Pendidikan Multimedia",
    "Lab Komputer",
    "Lab Fotografi",
    "Lab Audio",
];

const differentiators = [
    {
        icon: `<path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>`,
        title: "Booking Instan",
        desc: "Tidak perlu cari admin lab ke sana kemari. Pilih jadwal, alat, konfirmasi, selesai — semua online.",
    },
    {
        icon: `<path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>`,
        title: "Ketersediaan Real-time",
        desc: "Cek langsung ketersediaan PC labkom, kamera di lab foto, atau ruangan lab audio tanpa takut bentrok.",
    },
    {
        icon: `<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>`,
        title: "Akses Spesifik Civitas",
        desc: "Hak akses terbagi rapi antara admin lab, dosen, mahasiswa, dan pihak eksternal yang ingin menyewa fasilitas.",
    },
];

const features = [
    {
        title: "Katalog Alat & Ruangan",
        desc: "Mulai dari PC spek editing, kamera DSLR, lighting, hingga studio rekaman audio tersedia lengkap.",
        tag: "Fasilitas",
    },
    {
        title: "Manajemen Jadwal Cerdas",
        desc: "Sistem otomatis mencegah bentrok jadwal antara kelas kuliah dan peminjaman proyek pribadi mahasiswa.",
        tag: "Jadwal",
    },
    {
        title: "Notifikasi Peminjaman",
        desc: "Dapatkan update status persetujuan peminjaman alat langsung ke akun Lentera-mu.",
        tag: "Notifikasi",
    },
    {
        title: "Komersialisasi & Jasa",
        desc: "Mendukung pembayaran untuk jasa cetak, sewa studio eksternal, atau alat yang disewakan umum.",
        tag: "Pembayaran",
    },
    {
        title: "Riwayat & Laporan Tugas",
        desc: "Lacak riwayat peminjaman untuk keperluan bebas lab atau laporan akhir semester.",
        tag: "Laporan",
    },
    {
        title: "Kemudahan Verifikasi",
        desc: "Proses serah terima alat foto atau kunci ruangan jadi lebih terekam dan aman.",
        tag: "Keamanan",
    },
];

const integrations = [
    { name: "Midtrans", icon: CreditCard, desc: "Pembayaran" },
    { name: "Email", icon: Mail, desc: "Pemberitahuan" },
    { name: "WhatsApp", icon: MessageCircle, desc: "Notifikasi" },
    { name: "Drive", icon: Cloud, desc: "Arsip Foto" },
];

const testimonials = [
    {
        quote: "Pinjem kamera sama lighting buat tugas akhir sekarang enak banget, tinggal klik-klik aja di web, nggak perlu nyamperin adminnya dulu buat nanya jadwal kosong.",
        name: "Mahasiswa Multimedia",
        role: "Angkatan 2022",
        initial: "M",
        color: "#f5a91d",
    },
    {
        quote: "Sistem komersialisasi untuk jasa lab fotografi dan audio menjadi jauh lebih rapi dan transparan laporan keuangannya.",
        name: "Pengelola Lab",
        role: "Prodi Pendidikan Multimedia",
        initial: "P",
        color: "#3b82f6",
    },
    {
        quote: "Bagus buat ngecek jadwal Lab Komputer sebelum ngadain praktikum pengganti, mencegah tabrakan jadwal antar angkatan.",
        name: "Dosen Pengampu",
        role: "Mata Kuliah Praktikum",
        initial: "D",
        color: "#10b981",
    },
];

const faqs = [
    {
        q: "Siapa saja yang bisa mendaftar di Lentera?",
        a: "Saat ini Lentera difokuskan untuk civitas akademika Prodi Pendidikan Multimedia UPI (Mahasiswa & Dosen), serta pihak eksternal yang ingin menggunakan jasa komersial lab kami.",
    },
    {
        q: "Lab apa saja yang dikelola di sistem ini?",
        a: "Ada 3 laboratorium utama: Lab Komputer (labkom), Lab Fotografi (lab foto), dan Lab Audio.",
    },
    {
        q: "Apakah pinjam alat untuk tugas kuliah dikenakan biaya?",
        a: "Peminjaman alat untuk keperluan tugas resmi perkuliahan Prodi Pendidikan Multimedia umumnya gratis dengan persetujuan dosen/admin. Biaya berlaku untuk sewa pribadi di luar akademik atau pihak eksternal.",
    },
    {
        q: "Metode pembayaran apa yang tersedia untuk sewa komersial?",
        a: "Kami mendukung transfer bank, e-wallet (GoPay, OVO, Dana), dan QRIS melalui integrasi Midtrans.",
    },
    {
        q: "Bagaimana jika terjadi kerusakan pada alat yang disewa?",
        a: "Setiap pengguna wajib menyetujui S&K peminjaman. Kerusakan alat yang tercatat saat pengembalian akan menjadi tanggung jawab penyewa sesuai prosedur Prodi Pendidikan Multimedia.",
    },
];

const steps = [
    {
        num: "01",
        title: "Daftar Akun",
        desc: "Buat akun Lentera-mu. Pastikan menggunakan identitas asli jika kamu mahasiswa UPI.",
    },
    {
        num: "02",
        title: "Pilih Alat/Lab",
        desc: "Pilih labkom, lab foto, atau lab audio, lalu tentukan jadwal yang kosong.",
    },
    {
        num: "03",
        title: "Pakai & Kembalikan",
        desc: "Tunggu konfirmasi admin, gunakan fasilitas, dan kembalikan tepat waktu.",
    },
];
</script>

<template>
    <div
        class="min-h-screen bg-white text-gray-900 font-sans"
        @click="userMenuOpen = false"
    >
        <!-- ══════════════════ NAVBAR ══════════════════ -->
        <header
            class="fixed inset-x-0 top-0 z-50 h-16 transition-all duration-300"
            :class="
                scrolled
                    ? 'bg-white/96 backdrop-blur-lg border-b border-gray-100 shadow-sm'
                    : 'bg-white'
            "
        >
            <div class="px-6 lg:px-12 h-full">
                <div
                    class="max-w-6xl mx-auto h-full flex items-center justify-between"
                >
                    <!-- Logo -->
                    <a href="/" class="flex items-center gap-2.5 shrink-0">
                        <div
                            class="w-8 h-8 rounded-lg flex items-center justify-center"
                        >
                            <img :src="Images.logo" alt="" />
                        </div>
                        <div
                            class="w-32 h-32 rounded-lg flex items-center justify-center"
                        >
                            <img :src="Images.upi" alt="" />
                        </div>
                    </a>

                    <!-- Desktop nav -->
                    <nav class="hidden md:flex items-center gap-0.5">
                        <a
                            v-for="item in navLinks"
                            :key="item.label"
                            :href="item.href"
                            class="text-[13.5px] font-medium text-gray-500 hover:text-gray-900 px-4 py-2 rounded-lg hover:bg-gray-50 transition-all"
                        >
                            {{ item.label }}
                        </a>
                    </nav>

                    <!-- Auth area -->
                    <div class="hidden md:flex items-center gap-2">
                        <template v-if="!authUser">
                            <Link
                                :href="route('login')"
                                class="text-[13.5px] font-semibold text-gray-600 hover:text-gray-900 px-4 py-2 rounded-lg hover:bg-gray-50 transition-all"
                            >
                                Masuk
                            </Link>
                            <Link
                                :href="route('register')"
                                class="text-[13.5px] font-bold text-white px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-600 transition-all shadow-sm shadow-amber-200"
                            >
                                Daftar Gratis
                            </Link>
                        </template>
                        <template v-else>
                            <div class="relative" @click.stop>
                                <button
                                    @click="userMenuOpen = !userMenuOpen"
                                    class="flex items-center gap-2 px-3 py-1.5 rounded-xl hover:bg-gray-50 border border-transparent hover:border-gray-100 transition-all"
                                >
                                    <div
                                        class="w-7 h-7 rounded-full bg-amber-500 flex items-center justify-center text-xs font-bold text-white"
                                    >
                                        {{ userInitial }}
                                    </div>
                                    <span
                                        class="text-[13px] font-semibold text-gray-700 max-w-[120px] truncate"
                                        >{{ authUser.name }}</span
                                    >
                                    <svg
                                        class="w-3.5 h-3.5 text-gray-400 transition-transform"
                                        :class="
                                            userMenuOpen ? 'rotate-180' : ''
                                        "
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
                                </button>
                                <Transition
                                    enter-active-class="transition-all duration-200 ease-out"
                                    enter-from-class="opacity-0 translate-y-1 scale-95"
                                    enter-to-class="opacity-100 translate-y-0 scale-100"
                                    leave-active-class="transition-all duration-150 ease-in"
                                    leave-from-class="opacity-100 translate-y-0 scale-100"
                                    leave-to-class="opacity-0 translate-y-1 scale-95"
                                >
                                    <div
                                        v-if="userMenuOpen"
                                        class="absolute right-0 top-full mt-2 w-44 bg-white rounded-xl border border-gray-100 shadow-xl py-1.5"
                                    >
                                        <Link
                                            :href="route('dashboard')"
                                            class="flex items-center gap-2.5 px-3.5 py-2.5 text-[13px] text-gray-700 hover:bg-gray-50 transition-colors"
                                        >
                                            <svg
                                                class="w-4 h-4 text-gray-400"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="1.75"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                                                />
                                            </svg>
                                            Dashboard
                                        </Link>
                                        <div
                                            class="h-px bg-gray-100 mx-3 my-1"
                                        />
                                        <button
                                            @click="logout"
                                            class="w-full flex items-center gap-2.5 px-3.5 py-2.5 text-[13px] text-red-500 hover:bg-red-50 transition-colors"
                                        >
                                            <svg
                                                class="w-4 h-4"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                stroke-width="1.75"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                                                />
                                            </svg>
                                            Keluar
                                        </button>
                                    </div>
                                </Transition>
                            </div>
                        </template>
                    </div>

                    <!-- Mobile burger -->
                    <button
                        @click="mobileOpen = !mobileOpen"
                        class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg text-gray-500 hover:bg-gray-50 transition-all"
                    >
                        <svg
                            class="w-5 h-5"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path
                                v-if="!mobileOpen"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M4 6h16M4 12h16M4 18h16"
                            />
                            <path
                                v-else
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6 18L18 6M6 6l12 12"
                            />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Mobile menu -->
            <Transition
                enter-active-class="transition-all duration-200 ease-out"
                enter-from-class="opacity-0 -translate-y-2"
                enter-to-class="opacity-100 translate-y-0"
                leave-active-class="transition-all duration-150 ease-in"
                leave-from-class="opacity-100 translate-y-0"
                leave-to-class="opacity-0 -translate-y-2"
            >
                <div
                    v-if="mobileOpen"
                    class="absolute inset-x-0 top-16 bg-white border-b border-gray-100 px-6 py-4 flex flex-col gap-1 md:hidden shadow-lg"
                >
                    <a
                        v-for="item in navLinks"
                        :key="item.label"
                        :href="item.href"
                        @click="mobileOpen = false"
                        class="px-3 py-2.5 rounded-lg text-[14px] font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors"
                    >
                        {{ item.label }}
                    </a>
                    <div
                        class="flex gap-2.5 pt-4 mt-2 border-t border-gray-100"
                    >
                        <template v-if="!authUser">
                            <Link
                                :href="route('login')"
                                class="flex-1 py-2.5 rounded-lg text-[13px] font-semibold text-center bg-gray-100 text-gray-700"
                                >Masuk</Link
                            >
                            <Link
                                :href="route('register')"
                                class="flex-1 py-2.5 rounded-lg text-[13px] font-bold text-center text-white bg-amber-500"
                                >Daftar</Link
                            >
                        </template>
                        <template v-else>
                            <Link
                                :href="route('dashboard')"
                                class="flex-1 py-2.5 rounded-lg text-[13px] font-semibold text-center bg-gray-100 text-gray-700"
                                >Dashboard</Link
                            >
                            <button
                                @click="logout"
                                class="flex-1 py-2.5 rounded-lg text-[13px] font-semibold text-center bg-red-50 text-red-500"
                            >
                                Keluar
                            </button>
                        </template>
                    </div>
                </div>
            </Transition>
        </header>

        <!-- ══════════════════ HERO ══════════════════ -->
        <section
            id="hero"
            class="pt-28 pb-16 lg:pt-32 lg:pb-24 px-6 lg:px-12 relative overflow-hidden"
        >
            <!-- Background decoration -->
            <div class="absolute inset-0 pointer-events-none overflow-hidden">
                <div
                    class="absolute top-0 left-1/2 -translate-x-1/2 w-[900px] h-[600px] opacity-[0.035]"
                    style="
                        background: radial-gradient(
                            ellipse at top,
                            #f5a91d 0%,
                            transparent 65%
                        );
                    "
                ></div>
                <div
                    class="absolute top-20 right-10 w-72 h-72 rounded-full opacity-[0.04]"
                    style="
                        background: radial-gradient(
                            circle,
                            #f59e0b 0%,
                            transparent 70%
                        );
                    "
                ></div>
                <!-- Grid pattern -->
                <div
                    class="absolute inset-0 opacity-[0.015]"
                    style="
                        background-image:
                            linear-gradient(#94a3b8 1px, transparent 1px),
                            linear-gradient(90deg, #94a3b8 1px, transparent 1px);
                        background-size: 48px 48px;
                    "
                ></div>
            </div>

            <div class="max-w-6xl mx-auto relative">
                <!-- Centered content -->
                <div class="text-center max-w-3xl mx-auto" data-reveal>
                    <!-- Badge -->
                    <div
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full border border-amber-200 bg-amber-50 text-amber-700 text-xs font-semibold mb-6"
                    >
                        <span
                            class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"
                        ></span>
                        Platform Manajemen Lab Pendidikan Multimedia UPI
                    </div>

                    <h1
                        class="text-4xl lg:text-[58px] font-black leading-[1.08] tracking-tight text-gray-900 mb-5"
                    >
                        Booking lab &amp; kelola alat Multimedia<br />
                        <span class="text-amber-500">dalam satu platform</span>
                    </h1>

                    <p
                        class="text-[15px] lg:text-[16px] text-gray-500 leading-relaxed mb-8 max-w-xl mx-auto"
                    >
                        Sistem terintegrasi untuk pengelolaan fasilitas Lab
                        Komputer, Lab Fotografi, dan Lab Audio di lingkungan
                        Prodi Pendidikan Multimedia UPI.
                    </p>

                    <div
                        class="flex flex-wrap items-center justify-center gap-3 mb-10"
                    >
                        <Link
                            :href="route('register')"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl text-[14px] font-bold text-white bg-amber-500 hover:bg-amber-600 transition-all shadow-lg shadow-amber-200 active:scale-95"
                        >
                            Mulai Gunakan Lentera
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
                                    d="M13 7l5 5m0 0l-5 5m5-5H6"
                                />
                            </svg>
                        </Link>
                        <Link
                            :href="route('login')"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl text-[14px] font-semibold text-gray-600 border border-gray-200 hover:border-gray-300 hover:bg-gray-50 transition-all"
                        >
                            Sudah punya akun
                        </Link>
                    </div>

                    <!-- Social proof -->
                    <div class="flex items-center justify-center gap-4">
                        <div class="flex -space-x-2">
                            <div
                                v-for="(c, i) in [
                                    '#f5a91d',
                                    '#3b82f6',
                                    '#10b981',
                                    '#8b5cf6',
                                ]"
                                :key="i"
                                class="w-7 h-7 rounded-full border-2 border-white flex items-center justify-center text-[10px] font-bold text-white"
                                :style="{ background: c }"
                            >
                                {{ ["M", "D", "A", "K"][i] }}
                            </div>
                        </div>
                        <p class="text-[12px] text-gray-400">
                            Digunakan oleh civitas akademika
                            <span class="font-bold text-gray-600"
                                >Multimedia UPI</span
                            >
                        </p>
                    </div>
                </div>

                <!-- Dashboard preview -->
                <div
                    class="mt-14 max-w-4xl mx-auto"
                    data-reveal
                    style="animation-delay: 100ms"
                >
                    <div
                        class="rounded-2xl border border-gray-100 bg-white shadow-2xl shadow-gray-100/80 overflow-hidden"
                    >
                        <!-- Window bar -->
                        <div
                            class="flex items-center gap-1.5 px-4 py-3 bg-gray-50 border-b border-gray-100"
                        >
                            <span class="w-2.5 h-2.5 rounded-full bg-red-300" />
                            <span
                                class="w-2.5 h-2.5 rounded-full bg-amber-300"
                            />
                            <span
                                class="w-2.5 h-2.5 rounded-full bg-green-300"
                            />
                            <div
                                class="flex-1 mx-3 h-5 rounded-md bg-gray-100 flex items-center px-3"
                            >
                                <span
                                    class="text-[10px] text-gray-400 font-medium"
                                    >lentera.app/dashboard</span
                                >
                            </div>
                        </div>
                        <div
                            class="p-5 lg:p-6 grid lg:grid-cols-[220px_1fr] gap-4"
                        >
                            <!-- Sidebar -->
                            <div class="hidden lg:flex flex-col gap-1">
                                <div
                                    class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg bg-amber-50 border border-amber-100"
                                >
                                    <svg
                                        class="w-4 h-4 text-amber-500"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"
                                        />
                                    </svg>
                                    <span
                                        class="text-[12px] font-semibold text-amber-700"
                                        >Dashboard</span
                                    >
                                </div>
                                <div
                                    v-for="item in [
                                        'Booking Alat',
                                        'Ruangan Lab',
                                        'Jasa Komersial',
                                        'Laporan',
                                    ]"
                                    :key="item"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg hover:bg-gray-50 cursor-default"
                                >
                                    <div
                                        class="w-4 h-4 rounded bg-gray-100"
                                    ></div>
                                    <span class="text-[12px] text-gray-400">{{
                                        item
                                    }}</span>
                                </div>
                            </div>
                            <!-- Main area -->
                            <div class="space-y-4">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p
                                            class="text-[11px] text-gray-400 font-medium"
                                        >
                                            Selamat datang di Lentera
                                        </p>
                                        <p
                                            class="text-[14px] font-bold text-gray-800"
                                        >
                                            Mahasiswa PMM
                                        </p>
                                    </div>
                                    <span
                                        class="text-[10px] px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-600 font-semibold border border-emerald-100"
                                        >● Diverifikasi UPI</span
                                    >
                                </div>
                                <!-- Stats -->
                                <div class="grid grid-cols-3 gap-3">
                                    <div
                                        v-for="(s, i) in [
                                            {
                                                label: 'Peminjaman Aktif',
                                                val: '2',
                                                color: '#f5a91d',
                                                bg: '#fef3c7',
                                            },
                                            {
                                                label: 'Riwayat Selesai',
                                                val: '14',
                                                color: '#10b981',
                                                bg: '#d1fae5',
                                            },
                                            {
                                                label: 'Menunggu Acc',
                                                val: '1',
                                                color: '#6366f1',
                                                bg: '#e0e7ff',
                                            },
                                        ]"
                                        :key="i"
                                        class="rounded-xl p-3"
                                        :style="{ background: s.bg }"
                                    >
                                        <p
                                            class="text-[20px] font-black leading-none"
                                            :style="{ color: s.color }"
                                        >
                                            {{ s.val }}
                                        </p>
                                        <p
                                            class="text-[9px] text-gray-500 font-medium mt-1"
                                        >
                                            {{ s.label }}
                                        </p>
                                    </div>
                                </div>
                                <!-- Bookings -->
                                <div
                                    class="space-y-2 pt-2 border-t border-gray-100 mt-2"
                                >
                                    <div
                                        v-for="(row, i) in [
                                            {
                                                name: 'Kamera Sony A7III - Lab Foto',
                                                time: 'Hari ini, 09:00–15:00',
                                                s: 'Disetujui',
                                                c: '#16a34a',
                                                bg: '#f0fdf4',
                                            },
                                            {
                                                name: 'Studio Rekaman - Lab Audio',
                                                time: 'Besok, 13:00–16:00',
                                                s: 'Menunggu',
                                                c: '#d97706',
                                                bg: '#fffbeb',
                                            },
                                        ]"
                                        :key="i"
                                        class="flex items-center justify-between px-3 py-2 rounded-lg border"
                                        :style="{
                                            background: row.bg,
                                            borderColor: row.c + '20',
                                        }"
                                    >
                                        <div>
                                            <p
                                                class="text-[11px] font-semibold text-gray-700"
                                            >
                                                {{ row.name }}
                                            </p>
                                            <p
                                                class="text-[9px] text-gray-400 mt-0.5"
                                            >
                                                {{ row.time }}
                                            </p>
                                        </div>
                                        <span
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                            :style="{
                                                color: row.c,
                                                background: row.c + '18',
                                            }"
                                            >{{ row.s }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ TRUST LOGOS ══════════════════ -->
        <section
            class="py-10 border-y border-gray-100 bg-gray-50/60 px-6 lg:px-12"
            data-reveal
        >
            <div class="max-w-6xl mx-auto">
                <p
                    class="text-center text-[11px] font-semibold text-gray-400 uppercase tracking-widest mb-6"
                >
                    Fasilitas di bawah naungan
                </p>
                <div
                    class="flex flex-wrap items-center justify-center gap-3 lg:gap-6"
                >
                    <div
                        v-for="logo in trustLogos"
                        :key="logo"
                        class="px-4 py-2 rounded-lg bg-white border border-gray-100 text-[12px] font-bold text-gray-400 hover:text-gray-600 hover:border-gray-200 transition-all cursor-default"
                    >
                        {{ logo }}
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ DIFFERENTIATORS ══════════════════ -->
        <section id="features" class="py-20 px-6 lg:px-12" data-reveal>
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-10 max-w-2xl mx-auto">
                    <p
                        class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-3"
                    >
                        Mengapa Lentera?
                    </p>
                    <h2
                        class="text-[28px] lg:text-[36px] font-black tracking-tight text-gray-900 mb-3 leading-tight"
                    >
                        Sistem yang mengerti kebutuhan mahasiswa
                    </h2>
                    <p class="text-[14px] text-gray-500 leading-relaxed">
                        Dirancang khusus untuk mengurai kerumitan peminjaman
                        alat praktik dan pengelolaan lab di Pendidikan
                        Multimedia UPI.
                    </p>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div
                        v-for="(f, i) in differentiators"
                        :key="i"
                        class="group bg-white rounded-2xl border border-gray-100 p-6 hover:border-amber-200 hover:shadow-lg hover:shadow-amber-50/60 transition-all duration-200 hover:-translate-y-0.5"
                    >
                        <div
                            class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center mb-4 group-hover:scale-105 transition-transform"
                        >
                            <svg
                                class="w-5 h-5 text-amber-500"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="1.75"
                                v-html="f.icon"
                            ></svg>
                        </div>
                        <h3 class="font-bold text-[15px] text-gray-900 mb-2">
                            {{ f.title }}
                        </h3>
                        <p class="text-[13px] text-gray-500 leading-relaxed">
                            {{ f.desc }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ FEATURES GRID ══════════════════ -->
        <section class="py-20 px-6 lg:px-12 bg-gray-50/50" data-reveal>
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-10 max-w-2xl mx-auto">
                    <p
                        class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-3"
                    >
                        Fitur Lengkap
                    </p>
                    <h2
                        class="text-[28px] lg:text-[36px] font-black tracking-tight text-gray-900 mb-3 leading-tight"
                    >
                        Mendukung akademik &amp; komersial
                    </h2>
                    <p class="text-[14px] text-gray-500 leading-relaxed">
                        Lentera tidak hanya untuk tugas kuliah, tapi juga
                        mengelola penyewaan jasa lab untuk masyarakat umum.
                    </p>
                </div>
                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
                >
                    <div
                        v-for="(f, i) in features"
                        :key="i"
                        class="group bg-white rounded-xl border border-gray-100 p-5 hover:border-amber-200/70 hover:shadow-md hover:shadow-amber-50/40 transition-all duration-200 hover:-translate-y-0.5"
                    >
                        <div class="flex items-start justify-between mb-3">
                            <span
                                class="text-[10px] font-bold text-amber-600 bg-amber-50 border border-amber-100 px-2 py-0.5 rounded-full uppercase tracking-wide"
                            >
                                {{ f.tag }}
                            </span>
                        </div>
                        <h3 class="font-bold text-[14px] text-gray-900 mb-1.5">
                            {{ f.title }}
                        </h3>
                        <p
                            class="text-[12.5px] text-gray-500 leading-relaxed mb-3"
                        >
                            {{ f.desc }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ HOW IT WORKS ══════════════════ -->
        <section
            id="how"
            class="py-20 lg:py-28 px-6 lg:px-12 relative overflow-hidden"
            data-reveal
            style="
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            "
        >
            <div class="absolute inset-0 pointer-events-none">
                <div
                    class="absolute top-0 right-0 w-[400px] h-[400px] opacity-10"
                    style="
                        background: radial-gradient(
                            circle,
                            #f5a91d 0%,
                            transparent 60%
                        );
                        transform: translate(30%, -30%);
                    "
                ></div>
                <div
                    class="absolute bottom-0 left-0 w-[300px] h-[300px] opacity-8"
                    style="
                        background: radial-gradient(
                            circle,
                            #6366f1 0%,
                            transparent 60%
                        );
                        transform: translate(-20%, 20%);
                    "
                ></div>
            </div>

            <div class="max-w-6xl mx-auto relative">
                <div class="text-center mb-12">
                    <p
                        class="text-[11px] font-bold uppercase tracking-widest text-amber-400 mb-3"
                    >
                        Cara Kerja
                    </p>
                    <h2
                        class="text-[28px] lg:text-[40px] font-black tracking-tight text-white mb-4 leading-tight"
                    >
                        Sirkulasi peminjaman jadi simpel
                    </h2>
                    <p class="text-[14px] text-white/55 max-w-[400px] mx-auto">
                        Ikuti alur ini untuk meminjam alat atau sewa ruangan di
                        Lab Multimedia.
                    </p>
                </div>

                <div
                    class="grid grid-cols-1 md:grid-cols-3 gap-5 max-w-4xl mx-auto mb-10"
                >
                    <div
                        v-for="step in steps"
                        :key="step.num"
                        class="rounded-2xl p-6 border transition-all duration-200 hover:-translate-y-1"
                        style="
                            background: rgba(255, 255, 255, 0.06);
                            border-color: rgba(255, 255, 255, 0.1);
                            backdrop-filter: blur(12px);
                        "
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center text-[13px] font-black mb-4 border"
                            style="
                                background: rgba(245, 169, 29, 0.15);
                                border-color: rgba(245, 169, 29, 0.3);
                                color: #f5a91d;
                            "
                        >
                            {{ step.num }}
                        </div>
                        <h3 class="font-bold text-[15px] text-white mb-2">
                            {{ step.title }}
                        </h3>
                        <p
                            class="text-[13px] leading-relaxed"
                            style="color: rgba(255, 255, 255, 0.5)"
                        >
                            {{ step.desc }}
                        </p>
                    </div>
                </div>

                <div class="text-center">
                    <Link
                        :href="route('register')"
                        class="inline-flex items-center gap-2 px-7 py-3.5 rounded-xl text-[14px] font-bold text-gray-900 bg-amber-500 hover:bg-amber-400 transition-all shadow-lg shadow-amber-900/30 active:scale-95"
                    >
                        Daftar Lentera Sekarang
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
                                d="M13 7l5 5m0 0l-5 5m5-5H6"
                            />
                        </svg>
                    </Link>
                </div>
            </div>
        </section>

        <!-- ══════════════════ SERVICES ══════════════════ -->
        <section id="services" class="py-20 px-6 lg:px-12" data-reveal>
            <div class="max-w-6xl mx-auto">
                <div
                    class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10"
                >
                    <div>
                        <p
                            class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-2"
                        >
                            Katalog Fasilitas
                        </p>
                        <h2
                            class="text-[28px] lg:text-[34px] font-black tracking-tight text-gray-900 leading-tight"
                        >
                            Alat, Lab &amp; Jasa Multimedia
                        </h2>
                    </div>
                    <Link
                        :href="route('register')"
                        class="text-[13px] font-semibold text-amber-500 hover:underline shrink-0"
                        >Lihat semua fasilitas</Link
                    >
                </div>

                <div
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
                >
                    <div
                        v-for="svc in services"
                        :key="svc.id"
                        class="group flex flex-col rounded-2xl border border-gray-100 bg-white hover:border-amber-200/80 hover:shadow-xl hover:shadow-amber-50/50 transition-all duration-200 hover:-translate-y-1 overflow-hidden"
                    >
                        <!-- Thumb -->
                        <div
                            class="h-36 bg-gray-50 relative flex items-center justify-center shrink-0 overflow-hidden"
                        >
                            <!-- Menggunakan helper imgSrc untuk fallback -->
                            <img
                                :src="imgSrc(svc)"
                                :alt="svc.name"
                                class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                @error="$event.target.src = IMAGE_FALLBACK"
                            />

                            <!-- Badge Sewa/Jasa -->
                            <span
                                class="absolute top-3 left-3 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase z-10"
                                :class="
                                    svc.type === 'sewa'
                                        ? 'bg-blue-50 text-blue-500 border border-blue-100'
                                        : 'bg-purple-50 text-purple-500 border border-purple-100'
                                "
                            >
                                {{ svc.type === "sewa" ? "Alat/Lab" : "Jasa" }}
                            </span>

                            <!-- Badge Tersedia/Habis -->
                            <span
                                v-if="svc.stock !== undefined"
                                class="absolute top-3 right-3 flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border z-10"
                                :class="
                                    svc.stock > 0
                                        ? 'bg-emerald-50 text-emerald-600 border-emerald-100'
                                        : 'bg-red-50 text-red-500 border-red-100'
                                "
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="
                                        svc.stock > 0
                                            ? 'bg-emerald-500'
                                            : 'bg-red-400'
                                    "
                                />
                                {{
                                    svc.stock > 0
                                        ? "Tersedia"
                                        : "Habis/Terpakai"
                                }}
                            </span>

                            <!-- Overlay gelap supaya badge tetap terbaca -->
                            <div
                                v-if="imgSrc(svc) !== IMAGE_FALLBACK"
                                class="absolute inset-0 bg-black/10"
                            />
                        </div>
                        <!-- Body -->
                        <div class="p-5 flex flex-col flex-1">
                            <h3
                                class="font-bold text-[14px] text-gray-900 mb-1 truncate"
                            >
                                {{ svc.name }}
                            </h3>
                            <p
                                class="text-[12.5px] text-gray-400 leading-relaxed mb-4 flex-1 line-clamp-2"
                            >
                                {{ svc.description || svc.desc }}
                            </p>
                            <div
                                class="flex items-center justify-between pt-3 border-t border-gray-50"
                            >
                                <div>
                                    <p
                                        class="text-[15px] font-black text-amber-500"
                                    >
                                        {{ fmtPrice(svc) }}
                                    </p>
                                    <p
                                        v-if="svc.type === 'sewa'"
                                        class="text-[10px] text-gray-300 font-medium mt-0.5"
                                    >
                                        (Gratis untuk Akademik)
                                    </p>
                                </div>
                                <Link
                                    :href="route('login')"
                                    class="text-[12px] font-bold text-white px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 transition-all active:scale-95"
                                >
                                    Detail
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ METRICS ══════════════════ -->
        <section
            id="metrics"
            class="py-14 border-y border-gray-100 bg-gray-50/40 px-6 lg:px-12"
            data-reveal
        >
            <div class="max-w-6xl mx-auto">
                <div
                    class="grid grid-cols-2 lg:grid-cols-4 gap-6 lg:divide-x divide-gray-200"
                >
                    <div
                        v-for="(s, i) in [
                            {
                                key: 'labs',
                                label: 'Laboratorium',
                                micro: 'Fasilitas di Prodi Multimedia',
                            },
                            {
                                key: 'services',
                                label: 'Katalog Alat & Jasa',
                                micro: 'Kamera, PC, dan layanan lab',
                            },
                            {
                                key: 'bookings',
                                label: 'Peminjaman Berhasil',
                                micro: 'Sirkulasi alat yang tercatat',
                            },
                            {
                                key: 'users',
                                label: 'Pengguna Aktif',
                                micro: 'Mahasiswa, Dosen & Eksternal',
                            },
                        ]"
                        :key="i"
                        class="text-left lg:px-8 first:lg:pl-0 last:lg:pr-0 py-2"
                    >
                        <p
                            class="text-[36px] lg:text-[42px] font-black mb-1 leading-none text-amber-500"
                        >
                            {{ counters[s.key].toLocaleString("id")
                            }}<span v-if="counters[s.key] > 0">+</span>
                        </p>
                        <p class="text-[13px] font-bold text-gray-700 mb-1">
                            {{ s.label }}
                        </p>
                        <p class="text-[11px] text-gray-400">{{ s.micro }}</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ INTEGRATIONS ══════════════════ -->
        <section class="py-20 px-6 lg:px-12" data-reveal>
            <div class="max-w-6xl mx-auto text-center">
                <p
                    class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-3"
                >
                    Integrasi
                </p>
                <h2
                    class="text-[28px] lg:text-[34px] font-black tracking-tight text-gray-900 mb-3 leading-tight"
                >
                    Alur akademik &amp; pembayaran tersambung
                </h2>
                <p class="text-[14px] text-gray-500 mb-10 max-w-md mx-auto">
                    Lentera terkoneksi dengan payment gateway untuk layanan
                    komersial dan otomatisasi notifikasi Email & WhatsApp.
                </p>
                <div
                    class="flex flex-wrap justify-center gap-4 max-w-2xl mx-auto"
                >
                    <div
                        v-for="intg in integrations"
                        :key="intg.name"
                        class="flex flex-col items-center gap-2 w-24 bg-white border border-gray-100 rounded-2xl p-4 hover:border-amber-200 hover:shadow-md transition-all hover:-translate-y-0.5 cursor-default"
                    >
                        <!-- Render Icon Lucide menggunakan <component> -->
                        <component
                            :is="intg.icon"
                            stroke-width="1.5"
                            class="w-7 h-7 text-gray-700"
                        />

                        <p
                            class="text-[11px] font-bold text-gray-700 text-center"
                        >
                            {{ intg.name }}
                        </p>
                        <p class="text-[10px] text-gray-400 text-center">
                            {{ intg.desc }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ TESTIMONIALS ══════════════════ -->
        <section class="py-20 px-6 lg:px-12 bg-gray-50/50" data-reveal>
            <div class="max-w-6xl mx-auto">
                <div class="text-center mb-10 max-w-2xl mx-auto">
                    <p
                        class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-3"
                    >
                        Testimoni
                    </p>
                    <h2
                        class="text-[28px] lg:text-[34px] font-black tracking-tight text-gray-900 leading-tight"
                    >
                        Kata civitas tentang Lentera
                    </h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div
                        v-for="(t, i) in testimonials"
                        :key="i"
                        class="bg-white rounded-2xl border border-gray-100 p-6 hover:border-amber-200/60 hover:shadow-md transition-all"
                    >
                        <div class="flex items-center gap-1 mb-4">
                            <svg
                                v-for="j in 5"
                                :key="j"
                                class="w-3.5 h-3.5 text-amber-400"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path
                                    d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"
                                />
                            </svg>
                        </div>
                        <p
                            class="text-[13px] text-gray-600 leading-relaxed mb-5 italic"
                        >
                            "{{ t.quote }}"
                        </p>
                        <div class="flex items-center gap-3">
                            <div
                                class="w-9 h-9 rounded-full flex items-center justify-center text-[12px] font-bold text-white shrink-0"
                                :style="{ background: t.color }"
                            >
                                {{ t.initial }}
                            </div>
                            <div>
                                <p class="text-[12px] font-bold text-gray-900">
                                    {{ t.name }}
                                </p>
                                <p class="text-[11px] text-gray-400">
                                    {{ t.role }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ FAQ ══════════════════ -->
        <section id="faq" class="py-20 px-6 lg:px-12" data-reveal>
            <div class="max-w-3xl mx-auto">
                <div class="text-center mb-10">
                    <p
                        class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-3"
                    >
                        FAQ
                    </p>
                    <h2
                        class="text-[28px] lg:text-[34px] font-black tracking-tight text-gray-900 leading-tight"
                    >
                        Pertanyaan seputar lab &amp; alat
                    </h2>
                </div>
                <div class="space-y-3">
                    <div
                        v-for="(faq, i) in faqs"
                        :key="i"
                        class="bg-white border border-gray-100 rounded-xl overflow-hidden transition-all"
                        :class="
                            openFaq === i
                                ? 'border-amber-200 shadow-sm shadow-amber-50'
                                : 'hover:border-gray-200'
                        "
                    >
                        <button
                            @click="toggleFaq(i)"
                            class="w-full flex items-center justify-between px-5 py-4 text-left"
                        >
                            <span
                                class="text-[14px] font-semibold text-gray-900"
                                >{{ faq.q }}</span
                            >
                            <svg
                                class="w-4 h-4 text-gray-400 shrink-0 transition-transform"
                                :class="
                                    openFaq === i
                                        ? 'rotate-180 text-amber-500'
                                        : ''
                                "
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
                        </button>
                        <Transition
                            enter-active-class="transition-all duration-200 ease-out"
                            enter-from-class="opacity-0 max-h-0"
                            enter-to-class="opacity-100 max-h-32"
                            leave-active-class="transition-all duration-150 ease-in"
                            leave-from-class="opacity-100 max-h-32"
                            leave-to-class="opacity-0 max-h-0"
                        >
                            <div v-if="openFaq === i" class="px-5 pb-4">
                                <p
                                    class="text-[13.5px] text-gray-500 leading-relaxed"
                                >
                                    {{ faq.a }}
                                </p>
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ CTA FINAL ══════════════════ -->
        <section class="py-16 px-6 lg:px-12" data-reveal>
            <div class="max-w-6xl mx-auto">
                <div
                    class="rounded-3xl bg-gray-50 border border-gray-100 px-8 py-16 lg:px-16 text-center relative overflow-hidden"
                >
                    <div class="absolute inset-0 pointer-events-none">
                        <div
                            class="absolute top-0 left-1/2 -translate-x-1/2 w-[600px] h-[300px] opacity-[0.06]"
                            style="
                                background: radial-gradient(
                                    ellipse,
                                    #f5a91d 0%,
                                    transparent 65%
                                );
                            "
                        ></div>
                    </div>
                    <div class="relative">
                        <p
                            class="text-[11px] font-bold uppercase tracking-widest text-amber-500 mb-3"
                        >
                            Siap Eksplorasi?
                        </p>
                        <h2
                            class="text-[28px] lg:text-[40px] font-black text-gray-900 tracking-tight leading-tight mb-4 max-w-2xl mx-auto"
                        >
                            Jangan biarkan tugas kuliah tertunda karena alat
                        </h2>
                        <p
                            class="text-[14px] text-gray-500 leading-relaxed mb-8 max-w-md mx-auto"
                        >
                            Login sekarang, cek alat yang tersedia di Labkom,
                            Lab Foto, atau Lab Audio, dan selesaikan project
                            kamu.
                        </p>
                        <div
                            class="flex flex-wrap items-center justify-center gap-3"
                        >
                            <Link
                                :href="route('register')"
                                class="px-8 py-3.5 rounded-xl text-[14px] font-bold text-white bg-amber-500 hover:bg-amber-600 transition-all shadow-lg shadow-amber-200 active:scale-95"
                            >
                                Buat Akun
                            </Link>
                            <Link
                                :href="route('login')"
                                class="px-8 py-3.5 rounded-xl text-[14px] font-bold text-gray-600 border border-gray-200 hover:border-gray-300 hover:bg-white transition-all"
                            >
                                Masuk ke Lentera
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ══════════════════ FOOTER ══════════════════ -->
        <footer class="border-t border-gray-100 py-12 px-6 lg:px-12 bg-white">
            <div class="max-w-6xl mx-auto">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 mb-10">
                    <!-- Brand -->
                    <div class="col-span-2 lg:col-span-1">
                        <div class="flex items-center gap-2.5 mb-4">
                            <div
                                class="w-8 h-8 rounded-lg bg-amber-500 flex items-center justify-center"
                            >
                                <svg
                                    class="w-4 h-4 text-white"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"
                                    />
                                </svg>
                            </div>
                            <span class="font-bold text-[15px] text-gray-900"
                                >Lentera</span
                            >
                        </div>
                        <p
                            class="text-[12px] text-gray-400 leading-relaxed max-w-[180px]"
                        >
                            Sistem Manajemen Terpadu Laboratorium Prodi
                            Pendidikan Multimedia, Universitas Pendidikan
                            Indonesia.
                        </p>
                    </div>
                    <!-- Links -->
                    <div
                        v-for="(col, i) in [
                            {
                                title: 'Platform',
                                links: [
                                    { l: 'Fitur', h: '#features' },
                                    { l: 'Fasilitas Lab', h: '#services' },
                                    { l: 'Prosedur Peminjaman', h: '#how' },
                                    { l: 'Bantuan (FAQ)', h: '#faq' },
                                ],
                            },
                            {
                                title: 'Akses',
                                links: [
                                    { l: 'Masuk SSO/Akun', h: route('login') },
                                    {
                                        l: 'Pendaftaran Eksternal',
                                        h: route('register'),
                                    },
                                ],
                            },
                            {
                                title: 'Tentang Kami',
                                links: [
                                    {
                                        l: 'Pendidikan Multimedia',
                                        h: 'https://multimedia.upi.edu/',
                                    },
                                    {
                                        l: 'Lokasi Kampus UPI',
                                        h: 'https://upi.edu/',
                                    },
                                ],
                            },
                        ]"
                        :key="i"
                    >
                        <p
                            class="text-[11px] font-bold text-gray-900 mb-3.5 uppercase tracking-wide"
                        >
                            {{ col.title }}
                        </p>
                        <ul class="space-y-2.5">
                            <li v-for="link in col.links" :key="link.l">
                                <a
                                    :href="link.h"
                                    class="text-[12.5px] text-gray-400 hover:text-gray-700 transition-colors"
                                    >{{ link.l }}</a
                                >
                            </li>
                        </ul>
                    </div>
                </div>
                <div
                    class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row items-center justify-between gap-2"
                >
                    <p class="text-[11.5px] text-gray-300">
                        © {{ new Date().getFullYear() }} Lentera. Dibangun untuk
                        skripsi mahasiswa Pendidikan Multimedia UPI.
                    </p>
                    <p class="text-[11px] text-gray-200 font-medium">
                        Lab Management System — UPI
                    </p>
                </div>
            </div>
        </footer>
    </div>
</template>

<style scoped>
[data-reveal] {
    opacity: 0;
    transform: translateY(16px);
    transition:
        opacity 0.55s cubic-bezier(0.22, 1, 0.36, 1),
        transform 0.55s cubic-bezier(0.22, 1, 0.36, 1);
}
[data-reveal].in-view {
    opacity: 1;
    transform: none;
}
html {
    scroll-behavior: smooth;
}
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>