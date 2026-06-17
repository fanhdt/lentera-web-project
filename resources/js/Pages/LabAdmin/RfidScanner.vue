<script setup>
import { ref, onMounted } from "vue";
import { useForm, usePage } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";

const props = defineProps({
    lab: Object,
});

const form = useForm({
    rfid_uid: "",
});

const rfidInput = ref(null);

// Menangkap hasil tap kartu (yang otomatis menekan 'Enter')
function handleScan() {
    if (!form.rfid_uid) return;

    // Pastikan baris ini menembak route rfid.process!
    form.post(route("lab-admin.rfid.process", props.lab.id), {
        preserveScroll: true,
        onFinish: () => {
            form.reset("rfid_uid");
            rfidInput.value?.focus();
        },
    });
}

// Fungsi agar input tidak pernah kehilangan kursor
function keepFocus() {
    setTimeout(() => {
        rfidInput.value?.focus();
    }, 100);
}

// Fokuskan ke input saat halaman pertama kali dibuka
onMounted(() => {
    rfidInput.value?.focus();
});
</script>

<template>
    <AppLayout :title="`Scanner RFID — ${lab.name}`">
        <div class="max-w-md mx-auto py-12 px-4">
            <div
                class="bg-white border rounded-xl shadow-sm p-8 text-center space-y-6"
            >
                <div
                    class="mx-auto w-24 h-24 bg-blue-50 text-blue-500 rounded-full flex items-center justify-center"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        class="h-12 w-12"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        stroke-width="2"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm14 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"
                        />
                    </svg>
                </div>

                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        Tap Kartu Mahasiswa
                    </h1>
                    <p class="text-sm text-gray-500 mt-2">
                        Sistem sedang aktif dan siap membaca kartu. Pastikan
                        alat RFID menyala.
                    </p>
                </div>

                <form @submit.prevent="handleScan">
                    <input
                        ref="rfidInput"
                        v-model="form.rfid_uid"
                        type="text"
                        class="w-full text-center tracking-widest border-2 border-dashed border-gray-300 rounded-lg py-3 focus:outline-none focus:border-blue-500 focus:bg-blue-50 transition-colors"
                        placeholder="Menunggu input..."
                        @blur="keepFocus"
                        autofocus
                        :disabled="form.processing"
                    />
                </form>

                <div
                    v-if="form.processing"
                    class="text-sm text-blue-600 font-medium animate-pulse"
                >
                    Memproses data kartu...
                </div>

                <div
                    v-if="form.errors.rfid_uid"
                    class="text-sm text-red-600 bg-red-50 py-2 rounded-lg font-medium"
                >
                    {{ form.errors.rfid_uid }}
                </div>
            </div>
        </div>
    </AppLayout>
</template>
