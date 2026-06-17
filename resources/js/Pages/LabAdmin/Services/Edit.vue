<script setup>
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import { useServiceForm } from "@/Composables/useServiceForm";

const props = defineProps({
    lab: { type: Object, required: true },
    service: { type: Object, required: true },
});

const {
    form,
    imagePreview,
    galleryPreviews,
    equipmentList,
    equipmentInput,
    isRental,
    isService,
    isExternal,
    handleImageChange,
    clearImage,
    handleGalleryChange,
    removeGalleryItem,
    addEquipment,
    removeEquipment,
    buildFormData,
} = useServiceForm({
    name: props.service.name,
    description: props.service.description ?? "",
    type: props.service.type ?? "",
    price: props.service.price ?? "",
    price_per_day: props.service.price_per_day ?? "",
    stock: props.service.stock ?? "",
    external_link: props.service.external_link ?? "",
    is_active: props.service.is_active,
    image_url: props.service.image_url ?? null,

    // Field tambahan
    duration: props.service.duration ?? "",
    session_count: props.service.session_count ?? "",
    notes: props.service.notes ?? "",
    equipment: props.service.equipment ?? [],
    gallery: props.service.gallery ?? [],
});

function submit() {
    form.transform(() => buildFormData("PUT")).post(
        route("lab-admin.services.update", {
            lab: props.lab.id,
            service: props.service.id,
        }),
    );
}
</script>

<template>
    <AppLayout :title="`Edit — ${service.name}`">
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center gap-2 text-sm">
                <Link
                    :href="route('lab-admin.services.index', lab.id)"
                    class="text-gray-400 hover:text-gray-700 transition"
                    >← Kembali</Link
                >
                <span class="text-gray-300">/</span>
                <span class="text-gray-600 font-medium">Edit Layanan</span>
            </div>

            <div
                class="bg-white rounded-xl border border-gray-100 shadow-sm divide-y divide-gray-50"
            >
                <div class="p-6 space-y-4">
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Informasi Dasar
                    </h2>

                    <AppInput
                        v-model="form.name"
                        label="Nama Layanan"
                        placeholder="cth. Sewa Oculus Quest 2"
                        :error="form.errors.name"
                        required
                    />

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Deskripsi</label
                        >
                        <textarea
                            v-model="form.description"
                            rows="3"
                            placeholder="Jelaskan layanan ini secara singkat..."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none transition"
                        />
                        <p
                            v-if="form.errors.description"
                            class="text-xs text-red-500 mt-1"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Tipe Layanan <span class="text-red-500">*</span>
                        </label>
                        <select
                            v-model="form.type"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white transition"
                            :class="{ 'border-red-400': form.errors.type }"
                        >
                            <option value="" disabled>Pilih tipe…</option>
                            <option value="sewa">Sewa (Rental)</option>
                            <option value="jasa">Jasa (Service)</option>
                        </select>
                        <p
                            v-if="form.errors.type"
                            class="text-xs text-red-500 mt-1"
                        >
                            {{ form.errors.type }}
                        </p>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Harga & Ketersediaan
                    </h2>

                    <template v-if="isRental">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <AppInput
                                v-model="form.price_per_day"
                                label="Harga per Hari (Rp)"
                                type="number"
                                placeholder="cth. 150000"
                                :error="form.errors.price_per_day"
                                required
                            />
                            <AppInput
                                v-model="form.stock"
                                label="Stok Unit Tersedia"
                                type="number"
                                placeholder="cth. 5"
                                :error="form.errors.stock"
                                required
                            />
                        </div>
                        <p class="text-xs text-gray-400">
                            Total harga =
                            <strong>jumlah hari × harga per hari</strong> saat
                            booking.
                        </p>
                    </template>

                    <template v-else-if="isService">
                        <AppInput
                            v-model="form.price"
                            label="Harga (Rp) — opsional"
                            type="number"
                            placeholder="Kosongkan jika harga custom / negosiasi"
                            :error="form.errors.price"
                        />
                        <p class="text-xs text-gray-400">
                            Jika dikosongkan, tampil sebagai <em>"Custom"</em>.
                        </p>
                    </template>

                    <div
                        v-else
                        class="rounded-lg bg-gray-50 border border-dashed border-gray-200 px-4 py-3 text-sm text-gray-400 text-center"
                    >
                        Pilih tipe layanan terlebih dahulu.
                    </div>
                </div>

                <div v-if="form.type" class="p-6 space-y-4">
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Detail Spesifikasi & Tambahan
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <AppInput
                            v-model="form.duration"
                            label="Durasi — opsional"
                            placeholder="cth. 2 jam, 60 menit, 1 hari"
                            :error="form.errors.duration"
                        />
                        <AppInput
                            v-model="form.session_count"
                            label="Jumlah Sesi / Pertemuan — opsional"
                            type="number"
                            placeholder="cth. 3"
                            :error="form.errors.session_count"
                        />
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Peralatan / Fasilitas yang Termasuk —
                            opsional</label
                        >
                        <div class="flex gap-2">
                            <input
                                v-model="equipmentInput"
                                type="text"
                                placeholder="cth. Oculus Quest 2, PC Gaming…"
                                class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                                @keydown.enter.prevent="addEquipment"
                            />
                            <button
                                type="button"
                                class="px-3 py-2 rounded-lg bg-indigo-50 text-indigo-600 text-sm font-medium hover:bg-indigo-100 transition"
                                @click="addEquipment"
                            >
                                + Tambah
                            </button>
                        </div>
                        <div
                            v-if="equipmentList.length > 0"
                            class="flex flex-wrap gap-2 mt-2"
                        >
                            <span
                                v-for="(gear, i) in equipmentList"
                                :key="i"
                                class="inline-flex items-center gap-1.5 text-xs bg-gray-100 text-gray-700 rounded-full px-3 py-1"
                            >
                                {{ gear }}
                                <button
                                    type="button"
                                    class="text-gray-400 hover:text-red-500 transition"
                                    @click="removeEquipment(i)"
                                >
                                    ×
                                </button>
                            </span>
                        </div>
                        <p
                            v-if="form.errors.equipment"
                            class="text-xs text-red-500 mt-1"
                        >
                            {{ form.errors.equipment }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                            >Catatan dari Lab — opsional</label
                        >
                        <textarea
                            v-model="form.notes"
                            rows="3"
                            placeholder="cth. Wajib booking minimal H-1, bawa KTM saat peminjaman alat..."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none transition"
                        />
                        <p class="text-xs text-gray-400 mt-1">
                            Ditampilkan sebagai kotak info kuning di halaman
                            layanan.
                        </p>
                        <p
                            v-if="form.errors.notes"
                            class="text-xs text-red-500 mt-1"
                        >
                            {{ form.errors.notes }}
                        </p>
                    </div>
                </div>

                <div v-if="isService" class="p-6 space-y-4">
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Link Eksternal
                    </h2>
                    <AppInput
                        v-model="form.external_link"
                        label="URL Eksternal — opsional"
                        type="url"
                        placeholder="https://..."
                        :error="form.errors.external_link"
                    />
                    <div
                        v-if="isExternal"
                        class="flex items-start gap-3 rounded-lg bg-teal-50 border border-teal-100 px-4 py-3"
                    >
                        <svg
                            class="w-4 h-4 text-teal-500 mt-0.5 shrink-0"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                            />
                        </svg>
                        <p class="text-sm text-teal-700">
                            Karena link eksternal diisi,
                            <strong>booking internal akan dinonaktifkan</strong
                            >. Pengguna akan diarahkan ke URL tersebut.
                        </p>
                    </div>
                </div>

                <div class="p-6 space-y-4">
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Gambar Layanan
                    </h2>

                    <p
                        v-if="imagePreview && !form.image"
                        class="text-xs text-gray-400"
                    >
                        ✦ Gambar saat ini — hover untuk mengganti
                    </p>
                    <p
                        v-else-if="form.image"
                        class="text-xs text-indigo-500 font-medium"
                    >
                        ✓ Gambar baru dipilih — akan disimpan saat klik "Simpan
                        Perubahan"
                    </p>

                    <div
                        v-if="imagePreview"
                        class="relative w-40 h-40 rounded-xl overflow-hidden border border-gray-200 group"
                    >
                        <img
                            :src="imagePreview"
                            alt="Preview"
                            class="w-full h-full object-cover"
                        />
                        <label
                            class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 bg-black/50 opacity-0 group-hover:opacity-100 transition cursor-pointer"
                        >
                            <svg
                                class="w-5 h-5 text-white"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.75"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 16.5V19a1.5 1.5 0 001.5 1.5h15A1.5 1.5 0 0021 19v-2.5M16.5 12L12 7.5m0 0L7.5 12M12 7.5V18"
                                />
                            </svg>
                            <span class="text-white text-xs font-semibold"
                                >Ganti Gambar</span
                            >
                            <input
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="handleImageChange"
                            />
                        </label>
                        <button
                            type="button"
                            class="absolute top-1.5 right-1.5 w-6 h-6 flex items-center justify-center rounded-full bg-red-500 text-white shadow hover:bg-red-600 transition"
                            @click="clearImage"
                        >
                            <svg
                                class="w-3.5 h-3.5"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>

                    <label
                        v-if="!imagePreview"
                        class="flex flex-col items-center justify-center w-full h-32 border-2 border-dashed border-gray-200 rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition"
                    >
                        <svg
                            class="w-6 h-6 text-gray-400 mb-2"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M3 16.5V19a1.5 1.5 0 001.5 1.5h15A1.5 1.5 0 0021 19v-2.5M16.5 12L12 7.5m0 0L7.5 12M12 7.5V18"
                            />
                        </svg>
                        <span class="text-sm text-gray-500"
                            >Klik untuk upload gambar baru</span
                        >
                        <span class="text-xs text-gray-400 mt-1"
                            >JPG, PNG, WebP maks. 2MB</span
                        >
                        <input
                            type="file"
                            accept="image/*"
                            class="hidden"
                            @change="handleImageChange"
                        />
                    </label>

                    <p v-if="form.errors.image" class="text-xs text-red-500">
                        {{ form.errors.image }}
                    </p>
                </div>

                <div v-if="form.type" class="p-6 space-y-4">
                    <h2
                        class="text-sm font-semibold text-gray-500 uppercase tracking-wide"
                    >
                        Galeri Foto — opsional
                    </h2>
                    <p class="text-xs text-gray-400">
                        Foto-foto tambahan yang ditampilkan di halaman layanan
                        sebagai thumbnail. Hover foto untuk menghapus.
                    </p>

                    <div class="flex flex-wrap gap-3">
                        <div
                            v-for="(item, i) in galleryPreviews"
                            :key="i"
                            class="relative w-20 h-16 rounded-xl overflow-hidden border border-gray-200 group shrink-0"
                        >
                            <img
                                :src="item.url"
                                class="w-full h-full object-cover"
                            />
                            <div
                                class="absolute inset-0 bg-black/20 opacity-0 group-hover:opacity-100 transition"
                            />
                            <button
                                type="button"
                                class="absolute top-0.5 right-0.5 w-5 h-5 flex items-center justify-center rounded-full bg-red-500 text-white opacity-0 group-hover:opacity-100 transition"
                                @click="removeGalleryItem(i)"
                            >
                                <svg
                                    class="w-3 h-3"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="3"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                            <span
                                class="absolute bottom-0.5 left-0.5 text-[10px] px-1 rounded font-medium"
                                :class="
                                    item.file
                                        ? 'bg-indigo-500 text-white'
                                        : 'bg-black/40 text-white'
                                "
                                >{{ item.file ? "baru" : "tersimpan" }}</span
                            >
                        </div>

                        <label
                            class="w-20 h-16 shrink-0 flex flex-col items-center justify-center border-2 border-dashed border-gray-200 rounded-xl cursor-pointer bg-gray-50 hover:bg-gray-100 transition"
                        >
                            <svg
                                class="w-5 h-5 text-gray-400"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.5"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M12 4.5v15m7.5-7.5h-15"
                                />
                            </svg>
                            <span class="text-xs text-gray-400 mt-1"
                                >Tambah</span
                            >
                            <input
                                type="file"
                                accept="image/*"
                                multiple
                                class="hidden"
                                @change="handleGalleryChange"
                            />
                        </label>
                    </div>

                    <p v-if="form.errors.gallery" class="text-xs text-red-500">
                        {{ form.errors.gallery }}
                    </p>
                </div>

                <div class="p-6">
                    <label
                        class="flex items-center gap-3 cursor-pointer select-none w-fit"
                    >
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.is_active"
                            class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1"
                            :class="
                                form.is_active ? 'bg-indigo-600' : 'bg-gray-200'
                            "
                            @click="form.is_active = !form.is_active"
                        >
                            <span
                                class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"
                                :class="
                                    form.is_active
                                        ? 'translate-x-6'
                                        : 'translate-x-1'
                                "
                            />
                        </button>
                        <div>
                            <span class="text-sm font-medium text-gray-700">{{
                                form.is_active
                                    ? "Layanan Aktif"
                                    : "Layanan Nonaktif"
                            }}</span>
                            <p class="text-xs text-gray-400">
                                {{
                                    form.is_active
                                        ? "Layanan tampil dan bisa di-booking."
                                        : "Layanan disembunyikan dari publik."
                                }}
                            </p>
                        </div>
                    </label>
                </div>

                <div
                    class="px-6 py-4 bg-gray-50 rounded-b-xl flex justify-end gap-3"
                >
                    <Link
                        :href="route('lab-admin.services.index', lab.id)"
                        class="px-4 py-2 text-sm font-medium text-gray-600 border border-gray-300 rounded-lg hover:bg-gray-100 transition"
                        >Batal</Link
                    >
                    <AppButton
                        variant="primary"
                        :loading="form.processing"
                        @click="submit"
                    >
                        Simpan Perubahan
                    </AppButton>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
