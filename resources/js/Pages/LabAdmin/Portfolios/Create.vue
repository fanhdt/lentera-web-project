<script setup>
import { ref } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";

const props = defineProps({
    lab: { type: Object, required: true },
    categories: { type: Array, default: () => [] }, // Daftar kategori dari DB
    photographers: { type: Array, default: () => [] }, // Daftar fotografer dari DB
});

const form = useForm({
    title: "",
    category: "",
    photographer: "",
    image: null,
});

const imagePreview = ref(null);

function handleImage(e) {
    const file = e.target.files[0];
    if (file) {
        form.image = file;
        imagePreview.value = URL.createObjectURL(file);
    }
}

function submit() {
    form.post(route("lab-admin.portfolios.store", props.lab.id));
}
</script>

<template>
    <AppLayout title="Tambah Karya Portofolio">
        <div class="max-w-xl mx-auto space-y-6">
            <!-- Breadcrumb tetap sama -->
            <div class="flex items-center gap-2 text-sm">
                <Link
                    :href="route('lab-admin.portfolios.index', lab.id)"
                    class="text-gray-400 hover:text-gray-700 transition"
                    >← Kembali</Link
                >
                <span class="text-gray-300">/</span>
                <span class="text-gray-600 font-medium">Tambah Karya</span>
            </div>

            <div
                class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5"
            >
                <AppInput
                    v-model="form.title"
                    label="Judul Karya / Nama Klien"
                    placeholder="cth: Prewedding Rina & Budi"
                    :error="form.errors.title"
                    required
                />

                <div class="grid grid-cols-2 gap-4">
                    <!-- Input Kategori dengan Datalist -->
                    <div class="space-y-1">
                        <label class="block text-sm font-medium text-gray-700"
                            >Kategori</label
                        >
                        <input
                            v-model="form.category"
                            list="category-list"
                            placeholder="Pilih atau ketik baru..."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        />
                        <datalist id="category-list">
                            <option
                                v-for="cat in categories"
                                :key="cat"
                                :value="cat"
                            />
                        </datalist>
                        <p
                            v-if="form.errors.category"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.category }}
                        </p>
                    </div>

                    <!-- Input Fotografer dengan Datalist -->
                    <div class="space-y-1">
                        <label class="block text-sm font-medium text-gray-700"
                            >Nama Fotografer</label
                        >
                        <input
                            v-model="form.photographer"
                            list="photographer-list"
                            placeholder="Pilih atau ketik baru..."
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                        />
                        <datalist id="photographer-list">
                            <option
                                v-for="photo in photographers"
                                :key="photo"
                                :value="photo"
                            />
                        </datalist>
                        <p
                            v-if="form.errors.photographer"
                            class="text-xs text-red-500"
                        >
                            {{ form.errors.photographer }}
                        </p>
                    </div>
                </div>

                <!-- Bagian Upload Foto tetap sama[cite: 13] -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2"
                        >Upload Foto (Wajib)
                        <span class="text-red-500">*</span></label
                    >
                    <div
                        v-if="imagePreview"
                        class="relative w-full aspect-video rounded-xl overflow-hidden border border-gray-200 group mb-3"
                    >
                        <img
                            :src="imagePreview"
                            class="w-full h-full object-cover"
                        />
                        <button
                            type="button"
                            @click="
                                imagePreview = null;
                                form.image = null;
                            "
                            class="absolute inset-0 bg-black/50 text-white flex items-center justify-center opacity-0 group-hover:opacity-100 transition text-sm"
                        >
                            Hapus Gambar
                        </button>
                    </div>
                    <input
                        v-if="!imagePreview"
                        type="file"
                        @change="handleImage"
                        accept="image/*"
                        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                    />
                    <p
                        v-if="form.errors.image"
                        class="text-xs text-red-500 mt-1"
                    >
                        {{ form.errors.image }}
                    </p>
                </div>

                <div class="pt-4 flex justify-end gap-3">
                    <AppButton
                        variant="primary"
                        :loading="form.processing"
                        @click="submit"
                        >Simpan Karya</AppButton
                    >
                </div>
            </div>
        </div>
    </AppLayout>
</template>
