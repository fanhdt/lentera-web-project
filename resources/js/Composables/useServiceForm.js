// resources/js/Composables/useServiceForm.js

import { ref, computed } from "vue";
import { useForm } from "@inertiajs/vue3";

/**
 * @param {Object} initial - nilai awal form (opsional, untuk mode Edit)
 *   Jika mode Edit, sertakan image_url (string URL gambar lama) agar preview langsung muncul.
 */
export function useServiceForm(initial = {}) {
    // ── State gambar utama ───────────────────────────────────────────────
    const imagePreview = ref(initial.image_url ?? null);

    // ── State galeri foto tambahan ───────────────────────────────────────
    // Array { url: string, file: File|null }
    const galleryPreviews = ref(
        (initial.gallery ?? []).map((url) => ({ url, file: null })),
    );
    const galleryFiles = ref([]); // hanya File baru yang dipilih

    // ── State peralatan (equipment) ──────────────────────────────────────
    const equipmentList = ref(
        Array.isArray(initial.equipment) ? [...initial.equipment] : [],
    );
    const equipmentInput = ref(""); // nilai input sementara

    // ── Inertia Form ─────────────────────────────────────────────────────
    const form = useForm({
        name: initial.name ?? "",
        description: initial.description ?? "",
        type: initial.type ?? "",
        price: initial.price ?? "",
        price_per_day: initial.price_per_day ?? "",
        stock: initial.stock ?? "",
        external_link: initial.external_link ?? "",
        is_active: initial.is_active ?? true,

        // ── Gambar utama ──────────────────────────────────────────────
        image: null, // File baru; null = tidak ada perubahan
        remove_image: false, // true = hapus gambar lama di server

        // ── Field tambahan khusus tipe "jasa" ─────────────────────────
        duration: initial.duration ?? "", // cth. "2 jam", "60 menit"
        session_count: initial.session_count ?? "", // angka sesi
        notes: initial.notes ?? "", // catatan dari lab

        // Dikirim sebagai JSON string; server perlu cast/json_decode
        equipment: JSON.stringify(
            Array.isArray(initial.equipment) ? initial.equipment : [],
        ),
        gallery: JSON.stringify(
            Array.isArray(initial.gallery) ? initial.gallery : [],
        ),
    });

    // ── Computed helpers ─────────────────────────────────────────────────
    const isRental = computed(() => form.type === "sewa");
    const isService = computed(() => form.type === "jasa");
    const isExternal = computed(() => !!form.external_link);

    // ── Handlers: gambar utama ────────────────────────────────────────────

    function handleImageChange(event) {
        const file = event.target.files?.[0];
        if (!file) return;
        form.image = file;
        form.remove_image = false;
        const reader = new FileReader();
        reader.onload = (e) => (imagePreview.value = e.target.result);
        reader.readAsDataURL(file);
    }

    function clearImage() {
        imagePreview.value = null;
        form.image = null;
        form.remove_image = true; // server akan menghapus file lama
    }

    // ── Handlers: galeri ─────────────────────────────────────────────────

    /**
     * Dipanggil dari:
     *   <input type="file" multiple accept="image/*" @change="handleGalleryChange">
     */
    function handleGalleryChange(event) {
        const files = Array.from(event.target.files ?? []);
        files.forEach((file) => {
            galleryFiles.value.push(file);
            const reader = new FileReader();
            reader.onload = (e) =>
                galleryPreviews.value.push({ url: e.target.result, file });
            reader.readAsDataURL(file);
        });
        event.target.value = ""; // reset agar file sama bisa dipilih ulang
    }

    /** Hapus satu foto galeri berdasarkan index */
    function removeGalleryItem(index) {
        const item = galleryPreviews.value[index];
        if (item.file) {
            galleryFiles.value = galleryFiles.value.filter(
                (f) => f !== item.file,
            );
        }
        galleryPreviews.value.splice(index, 1);
        _syncGalleryForm();
    }

    /** Sinkronkan form.gallery = URL-url yang masih dari DB (bukan file baru) */
    function _syncGalleryForm() {
        const existingUrls = galleryPreviews.value
            .filter((p) => !p.file)
            .map((p) => p.url);
        form.gallery = JSON.stringify(existingUrls);
    }

    // ── Handlers: equipment ───────────────────────────────────────────────

    /** Tambah item dari equipmentInput ke equipmentList */
    function addEquipment() {
        const val = equipmentInput.value.trim();
        if (!val) return;
        equipmentList.value.push(val);
        equipmentInput.value = "";
        form.equipment = JSON.stringify(equipmentList.value);
    }

    /** Hapus item equipment berdasarkan index */
    function removeEquipment(index) {
        equipmentList.value.splice(index, 1);
        form.equipment = JSON.stringify(equipmentList.value);
    }

    // ── buildFormData ─────────────────────────────────────────────────────
    /**
     * Bangun FormData siap kirim. Panggil ini di dalam form.transform().
     *
     * @param {string|null} method - spoofing method, cth. "PUT" untuk Edit
     * @returns {FormData}
     *
     * Contoh pemakaian di Create.vue:
     *   form.transform(() => buildFormData()).post(route(...))
     *
     * Contoh pemakaian di Edit.vue:
     *   form.transform(() => buildFormData("PUT")).post(route(...))
     */
    function buildFormData(method = null) {
        // Sync sebelum build
        form.equipment = JSON.stringify(equipmentList.value);
        _syncGalleryForm();

        const fd = new FormData();
        if (method) fd.append("_method", method);

        Object.entries(form.data()).forEach(([key, val]) => {
            if (key === "image_url") return; // path lama dari DB, skip
            if (val === null || val === undefined) return;
            if (typeof val === "boolean") {
                fd.append(key, val ? "1" : "0");
            } else if (val instanceof File) {
                fd.append(key, val);
            } else {
                fd.append(key, val);
            }
        });

        // Gambar utama baru
        if (form.image instanceof File) {
            fd.set("image", form.image);
        }

        // File-file galeri baru
        galleryFiles.value.forEach((file, i) => {
            fd.append(`gallery_files[${i}]`, file);
        });

        return fd;
    }

    return {
        // form & state
        form,
        imagePreview,
        galleryPreviews,
        galleryFiles,
        equipmentList,
        equipmentInput,

        // computed
        isRental,
        isService,
        isExternal,

        // handlers gambar utama
        handleImageChange,
        clearImage,

        // handlers galeri
        handleGalleryChange,
        removeGalleryItem,

        // handlers equipment
        addEquipment,
        removeEquipment,

        // helper submit
        buildFormData,
    };
}
