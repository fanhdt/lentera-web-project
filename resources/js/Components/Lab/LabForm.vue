<script setup>
import { computed, ref } from "vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";

const props = defineProps({
    form: Object,
    isEdit: {
        type: Boolean,
        default: false,
    },
    existingImage: {
        type: String,
        default: null,
    },
});

const emit = defineEmits(["submit"]);

const imagePreview = ref(null);

function handleImageChange(e) {
    const file = e.target.files?.[0];
    if (!file) return;

    props.form.image = file;

    const reader = new FileReader();
    reader.onload = (ev) => {
        imagePreview.value = ev.target.result;
    };
    reader.readAsDataURL(file);
}

const currentImage = computed(() => {
    if (imagePreview.value) return imagePreview.value;
    if (props.existingImage) {
        return props.existingImage.startsWith("http")
            ? props.existingImage
            : `/storage/${props.existingImage}`;
    }
});
</script>

<template>
    <form class="space-y-6" @submit.prevent="$emit('submit')">
        <!-- Logo Upload -->
        <div class="flex flex-col gap-2">
            <label class="text-sm font-medium text-gray-700"
                >Foto / Logo Lab</label
            >

            <div class="flex items-center gap-4">
                <div
                    class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-200 flex items-center justify-center overflow-hidden bg-gray-50"
                >
                    <img
                        v-if="currentImage"
                        :key="currentImage"
                        :src="currentImage"
                        class="w-full h-full object-cover"
                    />
                    <span v-else class="text-3xl">🏢</span>
                </div>

                <div>
                    <label
                        for="image-input"
                        class="cursor-pointer inline-flex items-center gap-2 px-3 py-2 text-sm border border-gray-200 rounded-lg hover:bg-gray-50 transition"
                    >
                        📎 Pilih Gambar
                    </label>
                    <input
                        id="image-input"
                        type="file"
                        accept="image/*"
                        class="hidden"
                        @change="handleImageChange"
                    />
                    <p class="text-xs text-gray-400 mt-1">
                        JPG, PNG, WebP. Maks 2MB.
                    </p>
                    <p
                        v-if="form.errors.image"
                        class="text-xs text-red-500 mt-1"
                    >
                        {{ form.errors.image }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Grid 2 kolom -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Input Nama Lab -->
            <AppInput
                v-model="form.name"
                label="Nama Lab *"
                placeholder="Lab Komputer FTIK"
                :error="form.errors.name"
            />

            <!-- Input Tipe Lab (Baru) -->
            <div class="flex flex-col gap-1">
                <label class="text-sm font-medium text-gray-700"
                    >Tipe Lab *</label
                >
                <select
                    v-model="form.type"
                    class="w-full px-4 py-2 text-sm rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent bg-white hover:border-gray-400 transition"
                    :class="{ 'border-red-500': form.errors.type }"
                >
                    <option value="" disabled>-- Pilih Tipe Lab --</option>
                    <option value="photography">
                        Lab Fotografi (Portfolio & Studio)
                    </option>
                    <option value="computer">
                        Lab Komputer (PC & Software)
                    </option>
                    <option value="audio">Lab Audio (Recording & Sound)</option>
                    <option value="default">Lab Standar (Lainnya)</option>
                </select>
                <p v-if="form.errors.type" class="text-xs text-red-500">
                    {{ form.errors.type }}
                </p>
            </div>

            <!-- Input Kode Lab -->
            <AppInput
                v-model="form.code"
                label="Kode Lab *"
                placeholder="LAB-FTIK-01"
                :error="form.errors.code"
            />

            <!-- Input Telepon -->
            <AppInput
                v-model="form.phone"
                label="No. Telepon"
                type="tel"
                placeholder="0812xxxx"
                :error="form.errors.phone"
            />

            <!-- Input Email dibikin full-width atau di kolom tersendiri -->
            <AppInput
                v-model="form.email"
                label="Email"
                type="email"
                placeholder="lab@universitas.ac.id"
                :error="form.errors.email"
                class="md:col-span-2"
            />
        </div>

        <!-- Textarea untuk fields panjang -->
        <div class="flex flex-col gap-1">
            <label class="text-sm font-medium text-gray-700">Deskripsi</label>
            <textarea
                v-model="form.description"
                rows="3"
                placeholder="Deskripsi singkat tentang lab..."
                class="w-full px-4 py-2.5 text-sm rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent resize-none hover:border-gray-400 transition"
                :class="{ 'border-red-500': form.errors.description }"
            />
            <p v-if="form.errors.description" class="text-xs text-red-500">
                {{ form.errors.description }}
            </p>
        </div>

        <div class="flex flex-col gap-1">
            <label class="text-sm font-medium text-gray-700">Lokasi</label>
            <textarea
                v-model="form.address"
                rows="2"
                placeholder="Gedung A Lantai 2, Kampus Utama..."
                class="w-full px-4 py-2.5 text-sm rounded-lg border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent resize-none hover:border-gray-400 transition"
                :class="{ 'border-red-500': form.errors.address }"
            />
            <p v-if="form.errors.address" class="text-xs text-red-500">
                {{ form.errors.address }}
            </p>
        </div>

        <!-- Actions -->
        <div
            class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100"
        >
            <Link :href="route('super-admin.labs.index')">
                <AppButton variant="secondary" type="button">Batal</AppButton>
            </Link>

            <AppButton type="submit" :loading="form.processing">
                {{ isEdit ? "Simpan Perubahan" : "Buat Lab" }}
            </AppButton>
        </div>
    </form>
</template>
