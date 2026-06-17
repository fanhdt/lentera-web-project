<script setup>
import { Images } from "../Utils/helper";
import { usePage } from "@inertiajs/vue3";
import { router } from "@inertiajs/vue3";
import { computed, ref, onMounted, onUnmounted } from "vue";

defineProps({
    title: { type: String, default: "" },
});

const page = usePage();
const stats = computed(
    () =>
        page.props.previewStats ?? {
            totalBooking: 0,
            activeLab: 0,
            totalOrder: 0,
            monthlyRevenue: 0,
        },
);

const fmt = (n) => Number(n ?? 0).toLocaleString("id-ID");
const fmtRupiah = (n) => {
    if (!n) return "Rp 0";
    if (n >= 1_000_000) return `Rp ${(n / 1_000_000).toFixed(1).replace(".", ",")} Jt`;
    if (n >= 1_000) return `Rp ${(n / 1_000).toFixed(0)} Rb`;
    return `Rp ${n}`;
};

// ── RFID ────────────────────────────────────────────────────────────────────
const rfidBuffer = ref("");
const rfidTimer  = ref(null);
const RFID_LEN   = 10;

function onKeydown(e) {
    // Abaikan jika user sedang fokus di input form biasa
    const tag = document.activeElement?.tagName;
    const type = document.activeElement?.type;
    const isFormField = (tag === "INPUT" && type !== "hidden") || tag === "TEXTAREA";

    // Kalau di form field, tetap tangkap tapi hanya jika datang sangat cepat (RFID reader)
    if (/^\d$/.test(e.key)) {
        rfidBuffer.value += e.key;

        clearTimeout(rfidTimer.value);
        rfidTimer.value = setTimeout(() => {
            rfidBuffer.value = "";
        }, 80); // 80ms — RFID reader sangat cepat, human typing lebih lambat
    }

    if (e.key === "Enter" && rfidBuffer.value.length === RFID_LEN) {
        e.preventDefault();
        submitRfid(rfidBuffer.value);
        rfidBuffer.value = "";
        clearTimeout(rfidTimer.value);
    }
}

async function submitRfid(uid) {
    console.log("RFID:", uid);
    try {
        const res = await fetch("/auth/rfid", {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')?.content ?? "",
            },
            body: JSON.stringify({ rfid_uid: uid }),
        });

        const data = await res.json();
        console.log("Response:", data);

        if (res.ok) router.visit(data.redirect);
        else console.warn("RFID gagal:", data.message);
    } catch (err) {
        console.error("RFID error:", err);
    }
}

onMounted(()  => window.addEventListener("keydown", onKeydown));
onUnmounted(() => {
    window.removeEventListener("keydown", onKeydown);
    clearTimeout(rfidTimer.value);
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-white">
        <!-- Top bar with logo -->
        <header class="px-8 py-5">
            <div class="flex items-center gap-2">
                <img class="w-10.5" :src="Images.logo" alt="" />
                <span class="text-[#060606] text-base tracking-tight font-bold"
                    >Lentera</span
                >
            </div>
        </header>

        <!-- Main split layout -->
        <div class="flex flex-1">
            <!-- Left: Form area -->
            <div
                class="w-full lg:w-1/2 flex flex-col justify-center px-8 sm:px-16 lg:px-20 xl:px-28 pb-16"
            >
                <div class="max-w-sm w-full mx-auto">
                    <slot />
                </div>
            </div>

            <!-- Right: Dark promo panel -->
            <div
                class="hidden lg:flex lg:w-1/2 flex-col justify-center items-start px-14 xl:px-20 py-16 relative overflow-hidden rounded-xl mr-12"
                style="background-color: #060606"
            >
                <!-- Grid pattern -->
                <div
                    class="absolute inset-0"
                    style="
                        background-image:
                            linear-gradient(
                                rgba(245, 169, 29, 0.08) 1px,
                                transparent 1px
                            ),
                            linear-gradient(
                                90deg,
                                rgba(245, 169, 29, 0.08) 1px,
                                transparent 1px
                            );
                        background-size: 40px 40px;
                    "
                ></div>

                <!-- Decorative glow circles -->
                <div
                    class="absolute top-[-80px] right-[-80px] w-80 h-80 rounded-full blur-3xl"
                    style="background-color: #f5a91d; opacity: 0.15"
                ></div>
                <div
                    class="absolute bottom-[-60px] left-[-40px] w-60 h-60 rounded-full blur-2xl"
                    style="background-color: #f5a91d; opacity: 0.08"
                ></div>

                <div class="relative z-10 w-full">
                    <!-- Orange accent line -->
                    <div
                        class="w-10 h-1 rounded-full mb-6"
                        style="background-color: #f5a91d"
                    ></div>

                    <h2
                        class="text-white text-3xl xl:text-4xl font-bold leading-tight mb-4 max-w-sm"
                    >
                        Manage laboratories easily and efficiently.
                    </h2>
                    <p
                        class="text-gray-400 text-sm mb-10 max-w-xs leading-relaxed"
                    >
                        Sign in to access the lab management system, book rooms,
                        manage services, and monitor laboratory activity all in
                        one platform.
                    </p>

                    <!-- Dashboard Preview Card -->
                    <div
                        class="bg-white rounded-2xl p-4 w-full max-w-md overflow-hidden"
                        style="box-shadow: 0 25px 60px rgba(245, 169, 29, 0.2)"
                    >
                        <!-- Stats row -->
                        <!-- Stats row -->
                        <div class="grid grid-cols-3 gap-3 mb-3">
                            <!-- Total Booking — sebelumnya hardcode "1,284" -->
                            <div class="bg-gray-50 rounded-xl p-3">
                                <p class="text-[10px] text-gray-400 mb-1">
                                    Total Booking
                                </p>
                                <p class="text-sm font-bold text-[#060606]">
                                    {{ fmt(stats.totalBooking) }}
                                </p>
                                <p
                                    class="text-[10px] mt-1 font-medium"
                                    style="color: #f5a91d"
                                >
                                    ↑ live
                                </p>
                            </div>

                            <!-- Active Lab — sebelumnya hardcode "12 Lab" -->
                            <div class="bg-gray-50 rounded-xl p-3">
                                <p class="text-[10px] text-gray-400 mb-1">
                                    Active Lab
                                </p>
                                <p class="text-sm font-bold text-[#060606]">
                                    {{ stats.activeLab }} Lab
                                </p>
                                <p class="text-[10px] text-gray-400 mt-1">
                                    Available
                                </p>
                            </div>

                            <!-- Usage — tetap chart statis, tidak ada data granular -->
                            <div class="bg-gray-50 rounded-xl p-3">
                                <p class="text-[10px] text-gray-400 mb-1">
                                    Usage
                                </p>
                                <!-- bar chart statis tetap di sini -->
                                ...
                            </div>
                        </div>

                        <!-- Profit row — sebelumnya hardcode "Rp 18,5 Jt" -->
                        <div class="grid grid-cols-2 gap-3 mb-3">
                            <div class="bg-gray-50 rounded-xl p-3">
                                <p class="text-[10px] text-gray-400 mb-1">
                                    Lab Revenue
                                </p>
                                <p class="text-sm font-bold text-[#060606]">
                                    {{ fmtRupiah(stats.monthlyRevenue) }}
                                </p>
                                <!-- line chart SVG tetap statis -->
                                ...
                            </div>

                            <!-- Donut chart — ganti "348" dengan totalOrder -->
                            <div
                                class="bg-gray-50 rounded-xl p-3 flex flex-col items-center justify-center"
                            >
                                ...
                                <span
                                    class="text-[9px] font-bold text-[#060606]"
                                    >{{ fmt(stats.totalOrder) }}</span
                                >
                                ...
                                <p class="text-[9px] text-gray-400 mt-1">
                                    {{ fmt(stats.totalOrder) }} Order
                                </p>
                            </div>
                        </div>

                        <!-- Booking table -->
                        <div
                            class="rounded-xl p-3"
                            style="background-color: #06060608"
                        >
                            <p
                                class="text-[10px] font-semibold text-[#060606] mb-2"
                            >
                                Recent Bookings
                            </p>
                            <div class="space-y-1.5">
                                <div
                                    v-for="i in 3"
                                    :key="i"
                                    class="flex items-center justify-between"
                                >
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-4 h-4 rounded-full"
                                            style="
                                                background-color: rgba(
                                                    245,
                                                    169,
                                                    29,
                                                    0.2
                                                );
                                            "
                                        ></div>
                                        <div
                                            class="w-16 h-2 bg-gray-200 rounded"
                                        ></div>
                                    </div>
                                    <div
                                        class="w-10 h-2 bg-gray-200 rounded"
                                    ></div>
                                    <div
                                        class="w-8 h-2 rounded"
                                        :style="
                                            i === 2
                                                ? 'background-color: rgba(245,169,29,0.35)'
                                                : 'background-color: rgba(6,6,6,0.08)'
                                        "
                                    ></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer
            class="px-8 py-4 flex justify-between items-center border-t border-gray-100"
        >
            <p class="text-xs text-gray-400">
                Copyright © 2026 Lentera Lab Management
            </p>
            <a
                href="#"
                class="text-xs text-gray-400 hover:text-[#060606] transition"
                >Privacy Policy</a
            >
        </footer>
    </div>
</template>
