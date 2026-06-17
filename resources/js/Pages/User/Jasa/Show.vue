<script setup>
import { Head, Link, useForm } from "@inertiajs/vue3";

const props = defineProps({
    order: Object,
});

// Fungsi untuk memilih / membatalkan pilihan foto
const toggleSelect = (photoId) => {
    // Kita gunakan useForm kosong untuk mengirim POST request
    useForm({}).post(
        route("jasa-foto.toggle-select", {
            jasaOrder: props.order.id,
            photo: photoId,
        }),
        {
            preserveScroll: true, // Biar layar tidak lompat ke atas pas diklik
        },
    );
};

// Fungsi untuk mengunci seleksi dan mengirim ke editor
const submitSelection = () => {
    if (
        confirm(
            "Apakah Anda yakin sudah selesai memilih foto? Setelah ini foto tidak bisa diubah.",
        )
    ) {
        useForm({}).post(route("jasa-foto.submit-selection", props.order.id));
    }
};
</script>

<template>
    <Head :title="'Detail Order ' + order.order_code" />

    <div class="py-12 max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
        <div
            class="bg-white shadow-sm sm:rounded-lg p-6 flex justify-between items-center"
        >
            <div>
                <h2 class="text-2xl font-bold text-gray-800">
                    {{ order.order_code }}
                </h2>
                <p class="text-gray-500">
                    Lab: {{ order.lab.name }} | Dibuat pada:
                    {{ order.created_at }}
                </p>
                <div class="mt-2">
                    <span
                        class="px-3 py-1 bg-indigo-100 text-indigo-800 rounded-full text-sm font-semibold uppercase"
                    >
                        Status: {{ order.status }}
                    </span>
                </div>
            </div>
            <div class="text-right">
                <p class="text-sm text-gray-500">Kuota Foto Dipilih</p>
                <p class="text-3xl font-bold text-indigo-600">
                    {{ order.selected_count
                    }}<span class="text-lg text-gray-400"
                        >/{{ order.select_limit }}</span
                    >
                </p>
            </div>
        </div>

        <div
            v-if="order.status === 'selecting'"
            class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-md shadow-sm flex justify-between items-center"
        >
            <div>
                <p class="text-yellow-800 font-medium">
                    Sesi Pemilihan Foto Aktif
                </p>
                <p class="text-yellow-700 text-sm">
                    Pilih foto yang kamu inginkan. Jika sudah selesai, klik
                    tombol di sebelah kanan untuk mengirim ke Editor.
                </p>
            </div>
            <button
                @click="submitSelection"
                :disabled="order.selected_count === 0"
                class="px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white font-semibold rounded-md disabled:opacity-50 transition"
            >
                Kirim ke Editor
            </button>
        </div>

        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                Galeri Foto
            </h3>

            <div
                v-if="order.photos.length === 0"
                class="text-gray-500 text-center py-8"
            >
                Foto belum diunggah oleh admin.
            </div>

            <div
                class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6"
            >
                <div
                    v-for="photo in order.photos"
                    :key="photo.id"
                    class="relative border rounded-lg overflow-hidden shadow-sm hover:shadow-md transition"
                    :class="{
                        'ring-4 ring-indigo-500 border-indigo-500':
                            photo.is_selected,
                    }"
                >
                    <img
                        :src="photo.thumbnail_url || photo.url"
                        alt="Foto Jasa"
                        class="w-full h-48 object-cover"
                    />

                    <div
                        v-if="photo.is_selected"
                        class="absolute top-2 right-2 bg-indigo-600 text-white p-1 rounded-full shadow-lg"
                    >
                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M5 13l4 4L19 7"
                            ></path>
                        </svg>
                    </div>

                    <div
                        class="p-4 bg-gray-50 flex justify-between items-center"
                    >
                        <span
                            class="text-xs font-semibold text-gray-500 uppercase"
                            >{{ photo.status }}</span
                        >

                        <button
                            v-if="order.status === 'selecting'"
                            @click="toggleSelect(photo.id)"
                            class="text-sm font-semibold px-3 py-1 rounded"
                            :class="
                                photo.is_selected
                                    ? 'bg-red-100 text-red-600 hover:bg-red-200'
                                    : 'bg-indigo-100 text-indigo-600 hover:bg-indigo-200'
                            "
                        >
                            {{
                                photo.is_selected ? "Batal Pilih" : "Pilih Foto"
                            }}
                        </button>
                    </div>

                    <div
                        v-if="photo.final_url"
                        class="p-3 bg-green-50 border-t border-green-100 text-center"
                    >
                        <a
                            :href="photo.final_url"
                            target="_blank"
                            class="text-green-700 hover:text-green-900 text-sm font-semibold flex justify-center items-center gap-1"
                        >
                            <svg
                                class="w-4 h-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                                ></path>
                            </svg>
                            Download Hasil
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
