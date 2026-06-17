<script setup>
import { computed } from "vue";
import AppLayout from "@/Layouts/AppLayout.vue";
import DefaultLab from "./LabTypes/DefaultLab.vue";
import PhotographyLab from "./LabTypes/PhotographyLab.vue";

const props = defineProps({
    // Core
    lab: { type: Object, required: true },
    canManage: { type: Boolean, default: false },

    // Booking — dipakai semua tipe
    bookings: { type: Array, default: () => [] }, // booking aktif/approved untuk kalender
    bookedSlots: { type: Array, default: () => [] }, // slot terisi di tanggal yang dipilih
    labItems: { type: Array, default: () => [] }, // peralatan yang bisa dipinjam
    date: { type: String, default: "" }, // ?date= dari URL

    // Services
    services: { type: Array, default: () => [] },

    // Photography-specific
    portfolio: { type: Array, default: () => [] },
    equipment: { type: Array, default: () => [] },
    photographers: { type: Array, default: () => [] }, // profil fotografer lab
});

// Tambah tipe lab baru cukup di sini + buat file komponennya
const LAB_COMPONENTS = {
    photography: PhotographyLab,
    // chemical:    ChemicalLab,
    // computer:    ComputerLab,
};

const labComponent = computed(
    () => LAB_COMPONENTS[props.lab?.type] ?? DefaultLab,
);
</script>

<template>
    <AppLayout :title="lab.name">
        <component :is="labComponent" v-bind="props" />
    </AppLayout>
</template>
