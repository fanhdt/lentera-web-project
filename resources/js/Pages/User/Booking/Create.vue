<script setup>
import { ref, computed, watch } from "vue";
import { router, useForm, Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";

// ─── Props ────────────────────────────────────────────────────────────────────
const props = defineProps({
    lab: { type: Object, required: true },
    date: { type: String, default: "" },
    labItems: { type: Array, default: () => [] },
    bookedSlots: { type: Array, default: () => [] },
});

// ─── Available hours 07:00 – 21:00 ──────────────────────────────────────────
const availableHours = Array.from({ length: 15 }, (_, i) => {
    const h = i + 7;
    return `${String(h).padStart(2, "0")}:00`;
});

// ─── Form ────────────────────────────────────────────────────────────────────
const form = useForm({
    date: props.date,
    start_time: "",
    end_time: "",
    type: "free",
    purpose: "",
    notes: "",
    items: [],
    total_price: 0,
    room_price: 0,
});

const selectedDate = ref(props.date);

watch(selectedDate, (val) => {
    router.get(
        route("bookings.create", props.lab.id),
        { date: val },
        { preserveState: false },
    );
});

// ─── Slot helpers ─────────────────────────────────────────────────────────────
function isHourBooked(hour) {
    return props.bookedSlots.some(
        (s) =>
            hour >= s.start_time.substring(0, 5) &&
            hour < s.end_time.substring(0, 5),
    );
}

const endTimeOptions = computed(() =>
    form.start_time ? availableHours.filter((h) => h > form.start_time) : [],
);

const slotConflict = computed(() => {
    if (!form.start_time || !form.end_time) return false;
    return props.bookedSlots.some((s) => {
        const ss = s.start_time.substring(0, 5);
        const se = s.end_time.substring(0, 5);
        return form.start_time < se && form.end_time > ss;
    });
});

// ─── Items ────────────────────────────────────────────────────────────────────
function addItem() {
    form.items.push({ lab_item_id: "", quantity: 1 });
}
function removeItem(i) {
    form.items.splice(i, 1);
}

// ─── Submit ───────────────────────────────────────────────────────────────────
function submit() {
    form.post(route("bookings.store", props.lab.id));
}

// ─── Select style helpers ────────────────────────────────────────────────────
const selectBase =
    "w-full px-4 py-2.5 rounded-xl border text-sm transition focus:outline-none bg-white text-gray-700";
const selectNormal =
    "border-gray-300 hover:border-[#F5A91D]/50 focus:border-[#F5A91D] focus:ring-2 focus:ring-[#F5A91D]/20";
const selectError = "border-red-400 bg-red-50";
</script>

<template>
    <AppLayout :title="`Booking — ${lab.name}`">
        <div class="max-w-2xl space-y-5">
            <!-- Page header -->
            <div class="flex items-center gap-3">
                <Link
                    :href="route('labs.show', lab.id)"
                    class="w-8 h-8 flex items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700 transition shrink-0"
                >
                    <svg
                        class="w-4 h-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15 19l-7-7 7-7"
                        />
                    </svg>
                </Link>
                <div>
                    <h1 class="text-lg font-bold" style="color: #060606">
                        Form Booking
                    </h1>
                    <p class="text-sm text-gray-400">{{ lab.name }}</p>
                </div>
            </div>

            <!-- Conflict alert -->
            <div
                v-if="slotConflict"
                class="flex items-center gap-3 px-4 py-3 rounded-xl text-sm"
                style="
                    background-color: rgba(239, 68, 68, 0.08);
                    border: 1px solid rgba(239, 68, 68, 0.2);
                "
            >
                <svg
                    class="w-4 h-4 text-red-500 shrink-0"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                    />
                </svg>
                <span class="text-red-600"
                    >Slot waktu ini sudah dibooking. Silakan pilih jam
                    lain.</span
                >
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <!-- ── Section 1: Waktu ── -->
                <section
                    class="bg-white rounded-2xl p-5 space-y-5"
                    style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
                >
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                            style="background-color: rgba(245, 169, 29, 0.12)"
                        >
                            <svg
                                class="w-3.5 h-3.5"
                                style="color: #f5a91d"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                                />
                            </svg>
                        </div>
                        <h2
                            class="text-sm font-semibold"
                            style="color: #060606"
                        >
                            Pilih Waktu
                        </h2>
                    </div>

                    <!-- Date picker -->
                    <AppInput
                        v-model="selectedDate"
                        label="Tanggal"
                        type="date"
                        :min="new Date().toISOString().split('T')[0]"
                        :error="form.errors.date"
                    />

                    <!-- Slot availability chips -->
                    <div>
                        <label
                            class="text-sm font-medium text-gray-600 block mb-2.5"
                            >Ketersediaan Slot</label
                        >
                        <div class="flex flex-wrap gap-2">
                            <span
                                v-for="hour in availableHours"
                                :key="hour"
                                class="text-xs px-3 py-1.5 rounded-full font-medium border transition"
                                :class="
                                    isHourBooked(hour)
                                        ? 'line-through text-gray-300 border-gray-100 bg-gray-50'
                                        : 'border-gray-200 text-gray-600 bg-white hover:border-[#F5A91D]/50 hover:text-[#060606] cursor-default'
                                "
                            >
                                {{ hour }}
                            </span>
                        </div>
                        <div
                            class="flex items-center gap-4 mt-2.5 text-xs text-gray-400"
                        >
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="w-2.5 h-2.5 rounded-full bg-gray-200 border border-gray-300"
                                ></span>
                                Tersedia
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span
                                    class="w-2.5 h-2.5 rounded-full bg-gray-100"
                                ></span>
                                Terisi
                            </span>
                        </div>
                    </div>

                    <!-- Time selectors -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-gray-600"
                                >Jam Mulai</label
                            >
                            <select
                                v-model="form.start_time"
                                :class="[
                                    selectBase,
                                    form.errors.start_time
                                        ? selectError
                                        : selectNormal,
                                ]"
                            >
                                <option value="">Pilih jam</option>
                                <option
                                    v-for="hour in availableHours"
                                    :key="hour"
                                    :value="hour"
                                    :disabled="isHourBooked(hour)"
                                >
                                    {{ hour
                                    }}{{ isHourBooked(hour) ? " (penuh)" : "" }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.start_time"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.start_time }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-1.5">
                            <label class="text-sm font-medium text-gray-600"
                                >Jam Selesai</label
                            >
                            <select
                                v-model="form.end_time"
                                :class="[
                                    selectBase,
                                    form.errors.end_time
                                        ? selectError
                                        : selectNormal,
                                ]"
                                :disabled="!form.start_time"
                            >
                                <option value="">Pilih jam</option>
                                <option
                                    v-for="hour in endTimeOptions"
                                    :key="hour"
                                    :value="hour"
                                >
                                    {{ hour }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.end_time"
                                class="text-xs text-red-500"
                            >
                                {{ form.errors.end_time }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- ── Section 2: Tipe & Keperluan ── -->
                <section
                    class="bg-white rounded-2xl p-5 space-y-4"
                    style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
                >
                    <div class="flex items-center gap-2.5">
                        <div
                            class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                            style="background-color: rgba(245, 169, 29, 0.12)"
                        >
                            <svg
                                class="w-3.5 h-3.5"
                                style="color: #f5a91d"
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
                        </div>
                        <h2
                            class="text-sm font-semibold"
                            style="color: #060606"
                        >
                            Tipe & Keperluan
                        </h2>
                    </div>

                    <!-- Type selector -->
                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            class="p-4 rounded-xl border-2 text-left transition-all duration-150"
                            :class="
                                form.type === 'free'
                                    ? 'border-[#F5A91D] bg-[#F5A91D]/8'
                                    : 'border-gray-200 hover:border-gray-300 bg-white'
                            "
                            @click="form.type = 'free'"
                        >
                            <div class="flex items-center gap-2 mb-1">
                                <span
                                    class="w-3 h-3 rounded-full border-2 transition-all"
                                    :style="
                                        form.type === 'free'
                                            ? 'background-color:#F5A91D; border-color:#F5A91D;'
                                            : 'border-color:#d1d5db;'
                                    "
                                />
                                <span
                                    class="text-sm font-semibold"
                                    style="color: #060606"
                                    >Gratis</span
                                >
                            </div>
                            <p class="text-xs text-gray-400 pl-5">
                                Kuliah / akademik
                            </p>
                        </button>

                        <button
                            type="button"
                            class="p-4 rounded-xl border-2 text-left transition-all duration-150"
                            :class="
                                form.type === 'paid'
                                    ? 'border-indigo-400 bg-indigo-50/50'
                                    : 'border-gray-200 hover:border-gray-300 bg-white'
                            "
                            @click="form.type = 'paid'"
                        >
                            <div class="flex items-center gap-2 mb-1">
                                <span
                                    class="w-3 h-3 rounded-full border-2 transition-all"
                                    :class="
                                        form.type === 'paid'
                                            ? 'bg-indigo-500 border-indigo-500'
                                            : 'border-gray-300'
                                    "
                                />
                                <span
                                    class="text-sm font-semibold"
                                    style="color: #060606"
                                    >Berbayar</span
                                >
                            </div>
                            <p class="text-xs text-gray-400 pl-5">
                                Di luar kuliah
                            </p>
                        </button>
                    </div>
                    <p v-if="form.errors.type" class="text-xs text-red-500">
                        {{ form.errors.type }}
                    </p>

                    <AppInput
                        v-model="form.purpose"
                        label="Keperluan"
                        placeholder="Contoh: Praktikum Pemrograman Web"
                        :error="form.errors.purpose"
                    />

                    <AppInput
                        v-model="form.notes"
                        label="Catatan (opsional)"
                        placeholder="Info tambahan untuk admin..."
                        :error="form.errors.notes"
                    />
                </section>

                <!-- ── Section 3: Alat ── -->
                <section
                    v-if="labItems.length > 0"
                    class="bg-white rounded-2xl p-5 space-y-4"
                    style="box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06)"
                >
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0"
                                style="
                                    background-color: rgba(245, 169, 29, 0.12);
                                "
                            >
                                <svg
                                    class="w-3.5 h-3.5"
                                    style="color: #f5a91d"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                                    />
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                    />
                                </svg>
                            </div>
                            <h2
                                class="text-sm font-semibold"
                                style="color: #060606"
                            >
                                Alat Tambahan
                            </h2>
                        </div>
                        <button
                            type="button"
                            class="text-xs font-semibold px-3 py-1.5 rounded-lg transition"
                            style="
                                background-color: rgba(245, 169, 29, 0.12);
                                color: #92400e;
                            "
                            @click="addItem"
                        >
                            + Tambah Alat
                        </button>
                    </div>

                    <div
                        v-if="form.items.length === 0"
                        class="text-center py-4"
                    >
                        <p class="text-sm text-gray-400">
                            Belum ada alat dipilih. Opsional.
                        </p>
                    </div>

                    <div
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="flex items-center gap-2.5"
                    >
                        <select
                            v-model="item.lab_item_id"
                            :class="[selectBase, 'flex-1', selectNormal]"
                        >
                            <option value="">Pilih alat</option>
                            <option
                                v-for="li in labItems"
                                :key="li.id"
                                :value="li.id"
                            >
                                {{ li.name }} ({{ li.code }}) — stok:
                                {{ li.quantity }}
                            </option>
                        </select>
                        <input
                            v-model.number="item.quantity"
                            type="number"
                            min="1"
                            class="w-20 px-3 py-2.5 rounded-xl border border-gray-300 text-sm focus:outline-none transition"
                            placeholder="Qty"
                        />
                        <button
                            type="button"
                            class="w-9 h-9 flex items-center justify-center rounded-xl text-gray-400 hover:bg-red-50 hover:text-red-500 transition shrink-0"
                            @click="removeItem(index)"
                        >
                            <svg
                                class="w-4 h-4"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                stroke-width="2"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </section>

                <!-- ── Actions ── -->
                <div class="flex items-center gap-3">
                    <AppButton
                        type="submit"
                        :loading="form.processing"
                        :disabled="slotConflict"
                        size="lg"
                        class="flex-1 sm:flex-none"
                    >
                        Ajukan Booking
                    </AppButton>
                    <AppButton
                        variant="secondary"
                        :href="route('bookings.index')"
                    >
                        Batal
                    </AppButton>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
