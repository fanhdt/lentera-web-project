<!-- resources/js/Pages/Auth/Login.vue -->
<script setup>
import { useForm, Link, router } from "@inertiajs/vue3";
import { onMounted, onUnmounted, ref } from "vue";
import AuthLayout from "@/Layouts/AuthLayout.vue";
import AppInput from "@/Components/Common/AppInput.vue";
import AppButton from "@/Components/Common/AppButton.vue";

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

function submit() {
    form.post(route("login"), {
        onFinish: () => form.reset("password"),
    });
}

// ── RFID ────────────────────────────────────────────────────────────────────
// BUG FIX: Alih-alih memakai hidden input + @blur refocus (yang terus merebut
// fokus dari input form), kita pakai keydown listener global yang mendeteksi
// input RFID berdasarkan kecepatan ketik (< 50ms antar karakter = RFID reader).
const rfidBuffer = ref("");
let rfidTimer = null;
const RFID_LEN = 10;
const RFID_CHAR_TIMEOUT = 80; // ms — RFID reader sangat cepat

function onKeydown(e) {
    // Jika user sedang fokus di form field (input/textarea), jangan intercept
    const tag = document.activeElement?.tagName;
    const isFormField = tag === "INPUT" || tag === "TEXTAREA" || tag === "SELECT";

    if (isFormField) {
        // Jika di form field, tetap kumpulkan buffer tapi hanya proses saat Enter
        // dan hanya jika buffer terisi cepat (RFID reader)
        if (e.key === "Enter" && rfidBuffer.value.length === RFID_LEN) {
            e.preventDefault();
            submitRfid(rfidBuffer.value);
            rfidBuffer.value = "";
            clearTimeout(rfidTimer);
        }
        return; // biarkan event berjalan normal ke form field
    }

    // Di luar form field: tangkap karakter dari RFID reader
    if (/^\d$/.test(e.key)) {
        rfidBuffer.value += e.key;
        clearTimeout(rfidTimer);
        rfidTimer = setTimeout(() => {
            rfidBuffer.value = "";
        }, RFID_CHAR_TIMEOUT);
    }

    if (e.key === "Enter" && rfidBuffer.value.length === RFID_LEN) {
        e.preventDefault();
        submitRfid(rfidBuffer.value);
        rfidBuffer.value = "";
        clearTimeout(rfidTimer);
    }
}

// Tangkap input cepat (dari RFID reader) bahkan saat di form field
// dengan memantau keydown + timing
let lastKeyTime = 0;
let rapidBuffer = "";
let rapidTimer = null;

function onKeydownRapid(e) {
    const now = Date.now();
    const timeSinceLast = now - lastKeyTime;
    lastKeyTime = now;

    // Jika karakter datang sangat cepat (< 50ms) = RFID reader
    if (/^\d$/.test(e.key) && timeSinceLast < 50) {
        rapidBuffer += e.key;
        clearTimeout(rapidTimer);
        rapidTimer = setTimeout(() => {
            rapidBuffer = "";
        }, RFID_CHAR_TIMEOUT);
    } else if (e.key !== "Enter") {
        // Reset buffer jika ada jeda panjang (manusia mengetik)
        if (timeSinceLast > 100) {
            rapidBuffer = "";
        }
        if (/^\d$/.test(e.key)) {
            rapidBuffer += e.key;
        }
    }

    if (e.key === "Enter" && rapidBuffer.length === RFID_LEN) {
        e.preventDefault();
        submitRfid(rapidBuffer);
        rapidBuffer = "";
    }
}

async function submitRfid(uid) {
    try {
        const res = await fetch(route("rfid.login"), {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN":
                    document.querySelector('meta[name="csrf-token"]')
                        ?.content ?? "",
            },
            body: JSON.stringify({ rfid_uid: uid }),
        });

        const data = await res.json();
        if (res.ok) {
            router.visit(data.redirect);
        }
    } catch (err) {
        console.error("RFID error:", err);
    }
}

onMounted(() => {
    window.addEventListener("keydown", onKeydownRapid);
});

onUnmounted(() => {
    window.removeEventListener("keydown", onKeydownRapid);
    clearTimeout(rfidTimer);
    clearTimeout(rapidTimer);
});
</script>

<template>
    <AuthLayout title="Login">
        <div class="mb-8">
            <h2 class="text-2xl font-bold text-[#060606] mb-2">Welcome Back</h2>
            <p class="text-sm text-gray-500">
                Enter your email and password to access your account.
            </p>
        </div>

        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <AppInput
                v-model="form.email"
                label="Email"
                type="email"
                placeholder="nama@company.com"
                autocomplete="email"
                :error="form.errors.email"
            />

            <AppInput
                v-model="form.password"
                label="Password"
                type="password"
                placeholder="••••••••"
                autocomplete="current-password"
                :show-toggle="true"
                :error="form.errors.password"
            />

            <!-- Remember me + Forgot password -->
            <div class="flex items-center justify-between">
                <label
                    class="flex items-center gap-2 cursor-pointer select-none"
                >
                    <input
                        v-model="form.remember"
                        type="checkbox"
                        class="w-4 h-4 rounded border-gray-300 cursor-pointer"
                        style="accent-color: #f5a91d"
                    />
                    <span class="text-sm text-gray-600">Remember Me</span>
                </label>
                <Link
                    :href="route('password.request')"
                    class="text-sm font-medium transition hover:opacity-70"
                    style="color: #f5a91d"
                >
                    Forgot Your Password?
                </Link>
            </div>

            <AppButton
                type="submit"
                :loading="form.processing"
                size="lg"
                class="w-full mt-1"
            >
                Log In
            </AppButton>
        </form>

        <!-- Divider -->
        <div class="flex items-center gap-3 my-5">
            <div class="flex-1 h-px bg-gray-200"></div>
            <span class="text-sm text-gray-400">Or Login With</span>
            <div class="flex-1 h-px bg-gray-200"></div>
        </div>

        <!-- Social buttons -->
        <div class="grid grid-cols-2 gap-3">
            <button
                type="button"
                class="flex items-center justify-center gap-2 px-4 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-[#060606] hover:bg-gray-50 hover:border-[#F5A91D]/40 transition focus:outline-none"
            >
                <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                    <path
                        d="M17.64 9.2045C17.64 8.5663 17.5827 7.9527 17.4764 7.3636H9V10.845H13.8436C13.635 11.97 13.0009 12.9231 12.0477 13.5613V15.8195H14.9564C16.6582 14.2527 17.64 11.9454 17.64 9.2045Z"
                        fill="#4285F4"
                    />
                    <path
                        d="M9 18C11.43 18 13.4673 17.1941 14.9564 15.8195L12.0477 13.5613C11.2418 14.1013 10.2109 14.4204 9 14.4204C6.65591 14.4204 4.67182 12.8372 3.96409 10.71H0.957275V13.0418C2.43818 15.9831 5.48182 18 9 18Z"
                        fill="#34A853"
                    />
                    <path
                        d="M3.96409 10.71C3.78409 10.17 3.68182 9.5931 3.68182 9C3.68182 8.4069 3.78409 7.83 3.96409 7.29V4.9582H0.957275C0.347727 6.1731 0 7.5477 0 9C0 10.4523 0.347727 11.8269 0.957275 13.0418L3.96409 10.71Z"
                        fill="#FBBC05"
                    />
                    <path
                        d="M9 3.5795C10.3214 3.5795 11.5077 4.0336 12.4405 4.9254L15.0218 2.344C13.4632 0.8918 11.4259 0 9 0C5.48182 0 2.43818 2.0168 0.957275 4.9582L3.96409 7.29C4.67182 5.1627 6.65591 3.5795 9 3.5795Z"
                        fill="#EA4335"
                    />
                </svg>
                Google
            </button>
            <button
                type="button"
                class="flex items-center justify-center gap-2 px-4 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-[#060606] hover:bg-gray-50 hover:border-[#F5A91D]/40 transition focus:outline-none"
            >
                <svg
                    width="16"
                    height="18"
                    viewBox="0 0 16 18"
                    fill="currentColor"
                >
                    <path
                        d="M13.1736 9.5736C13.1574 7.7264 14.6968 6.8342 14.7648 6.7918C13.8888 5.5308 12.5288 5.3602 12.054 5.3448C10.9018 5.2246 9.784 6.0302 9.1974 6.0302C8.5974 6.0302 7.6886 5.358 6.72 5.3764C5.466 5.3942 4.2936 6.1182 3.6494 7.2566C2.3188 9.5758 3.3048 12.9692 4.5842 14.8306C5.2236 15.7442 5.9718 16.7658 6.954 16.73C7.9138 16.6912 8.2672 16.1196 9.4156 16.1196C10.5518 16.1196 10.8822 16.73 11.8904 16.708C12.9262 16.6912 13.5728 15.7858 14.1968 14.864C14.939 13.8128 15.2384 12.7858 15.2538 12.7318C15.2276 12.7226 13.1924 11.9948 13.1736 9.5736Z"
                    />
                    <path
                        d="M11.2978 4.0562C11.8106 3.4214 12.1574 2.5556 12.0588 1.6742C11.3018 1.7082 10.3706 2.1978 9.8378 2.8172C9.3644 3.3642 8.9456 4.2578 9.0596 5.1006C9.9082 5.1638 10.7696 4.677 11.2978 4.0562Z"
                    />
                </svg>
                Apple
            </button>
        </div>

        <p class="text-center text-sm text-gray-500 mt-6">
            Don't Have An Account?
            <Link
                :href="route('register')"
                class="font-medium transition hover:opacity-70"
                style="color: #f5a91d"
            >
                Register Now.
            </Link>
        </p>
    </AuthLayout>
</template>