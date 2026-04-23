<script setup>
import { ref } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppSearch from "@/Components/Common/AppSearch.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";

const props = defineProps({
    users: Object,
    labs: Array,
    filters: Object,
    stats: Object,
});

// ─── Kolom tabel ────────────────────────────────────────
const columnDefs = [
    { key: "name", label: "Pengguna" },
    { key: "role", label: "Role" },
    { key: "labs", label: "Lab" },
    { key: "status", label: "Status" },
    { key: "actions", label: "", class: "text-right w-56" },
];

// ─── Filter ─────────────────────────────────────────────
function applyFilter(extra = {}) {
    router.get(
        route("super-admin.users.index"),
        { ...props.filters, ...extra },
        { preserveState: true, replace: true },
    );
}

// ─── Toggle aktif ────────────────────────────────────────
function toggleActive(user) {
    router.patch(
        route("super-admin.users.toggle-active", user.id),
        {},
        { preserveScroll: true },
    );
}

// ─── Hapus user ──────────────────────────────────────────
// Kenapa pakai state sendiri bukan window.confirm?
// Agar UX konsisten — confirm dialog di dalam UI, bukan browser native.
const confirmDelete = ref(null); // menyimpan user yang akan dihapus

function openDeleteConfirm(user) {
    confirmDelete.value = user;
}

function cancelDelete() {
    confirmDelete.value = null;
}

function submitDelete() {
    router.delete(route("super-admin.users.destroy", confirmDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmDelete.value = null;
        },
    });
}

// ─── Edit role ───────────────────────────────────────────
const showRoleModal = ref(false);
const targetUser = ref(null);

const roleForm = useForm({
    role: "",
    lab_ids: [],
});

function openRoleModal(user) {
    targetUser.value = user;
    roleForm.role = user.role;
    roleForm.lab_ids = user.labs.map((l) => l.id);
    showRoleModal.value = true;
}

function closeRoleModal() {
    showRoleModal.value = false;
    targetUser.value = null;
    roleForm.reset();
}

function submitRole() {
    roleForm.patch(
        route("super-admin.users.update-role", targetUser.value.id),
        {
            preserveScroll: true,
            onSuccess: () => closeRoleModal(),
        },
    );
}
</script>

<template>
    <AppLayout>
        <template #header>
            <h1 class="text-lg font-semibold text-gray-800">Pengguna</h1>
        </template>

        <div class="space-y-5">
            <!-- ─── Stat cards ─────────────────────────── -->
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-gray-100 p-4">
                    <p class="text-xs text-gray-400 font-medium">Total</p>
                    <p class="text-2xl font-semibold text-gray-800 mt-1">
                        {{ stats.total }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-100 p-4">
                    <p class="text-xs text-gray-400 font-medium">Aktif</p>
                    <p class="text-2xl font-semibold text-green-600 mt-1">
                        {{ stats.active }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-gray-100 p-4">
                    <p class="text-xs text-gray-400 font-medium">Nonaktif</p>
                    <p class="text-2xl font-semibold text-red-500 mt-1">
                        {{ stats.inactive }}
                    </p>
                </div>
            </div>

            <!-- ─── Filter bar ─────────────────────────── -->
            <div class="flex flex-wrap items-center gap-3">
                <AppSearch
                    :model-value="filters?.search ?? ''"
                    route-name="super-admin.users.index"
                    placeholder="Cari nama atau email..."
                    class="flex-1 min-w-48"
                />

                <select
                    :value="filters?.lab_id ?? ''"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white"
                    @change="applyFilter({ lab_id: $event.target.value })"
                >
                    <option value="">Semua Lab</option>
                    <option v-for="lab in labs" :key="lab.id" :value="lab.id">
                        {{ lab.name }}
                    </option>
                </select>

                <select
                    :value="filters?.status ?? ''"
                    class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 bg-white"
                    @change="applyFilter({ status: $event.target.value })"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <!-- ─── Tabel ───────────────────────────────── -->
            <AppTable
                :columns="columnDefs"
                :rows="users.data"
                empty-message="Belum ada pengguna."
            >
                <tr
                    v-for="user in users.data"
                    :key="user.id"
                    class="hover:bg-gray-50 transition"
                >
                    <!-- Nama + email -->
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 text-sm font-semibold shrink-0"
                            >
                                {{ user.name.charAt(0).toUpperCase() }}
                            </div>
                            <div class="min-w-0">
                                <p
                                    class="text-sm font-medium text-gray-800 truncate"
                                >
                                    {{ user.name }}
                                </p>
                                <p class="text-xs text-gray-400 truncate">
                                    {{ user.email }}
                                </p>
                            </div>
                        </div>
                    </td>

                    <!-- Role -->
                    <td class="px-4 py-3">
                        <AppBadge
                            :variant="
                                user.role === 'lab_admin' ? 'info' : 'default'
                            "
                        >
                            {{
                                user.role === "lab_admin" ? "Lab Admin" : "User"
                            }}
                        </AppBadge>
                    </td>

                    <!-- Lab yang di-assign -->
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap gap-1">
                            <span
                                v-for="lab in user.labs"
                                :key="lab.id"
                                class="text-xs bg-gray-100 text-gray-600 rounded-lg px-2 py-0.5"
                            >
                                {{ lab.name }}
                            </span>
                            <span
                                v-if="!user.labs.length"
                                class="text-xs text-gray-300"
                                >—</span
                            >
                        </div>
                    </td>

                    <!-- Status aktif -->
                    <td class="px-4 py-3">
                        <AppBadge
                            :variant="user.is_active ? 'success' : 'danger'"
                        >
                            {{ user.is_active ? "Aktif" : "Nonaktif" }}
                        </AppBadge>
                    </td>

                    <!-- Aksi -->
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-2">
                            <!-- Edit role -->
                            <AppButton
                                variant="secondary"
                                size="sm"
                                @click="openRoleModal(user)"
                            >
                                Edit Role
                            </AppButton>

                            <!-- Toggle aktif/nonaktif -->
                            <AppButton
                                :variant="
                                    user.is_active ? 'secondary' : 'secondary'
                                "
                                size="sm"
                                @click="toggleActive(user)"
                            >
                                {{
                                    user.is_active ? "Nonaktifkan" : "Aktifkan"
                                }}
                            </AppButton>

                            <!-- Hapus -->
                            <AppButton
                                variant="danger"
                                size="sm"
                                @click="openDeleteConfirm(user)"
                            >
                                Hapus
                            </AppButton>
                        </div>
                    </td>
                </tr>
            </AppTable>

            <!-- Pagination -->
            <AppPagination
                v-if="users.total > users.per_page"
                :links="users.links"
                :meta="{ from: users.from, to: users.to, total: users.total }"
            />
        </div>

        <!-- ─── Modal: Edit Role ───────────────────────── -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="showRoleModal"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                    style="background: rgba(0, 0, 0, 0.4)"
                    @click.self="closeRoleModal"
                >
                    <div
                        class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6"
                    >
                        <div class="flex items-start justify-between mb-6">
                            <div>
                                <h2
                                    class="text-base font-semibold text-gray-800"
                                >
                                    Edit Role
                                </h2>
                                <p class="text-sm text-gray-400 mt-0.5">
                                    {{ targetUser?.name }}
                                </p>
                            </div>
                            <button
                                class="text-gray-400 hover:text-gray-600 text-xl leading-none mt-0.5"
                                @click="closeRoleModal"
                            >
                                ✕
                            </button>
                        </div>

                        <div class="space-y-4">
                            <!-- Pilih role -->
                            <div>
                                <label
                                    class="text-sm font-medium text-gray-700 block mb-2"
                                    >Role</label
                                >
                                <div class="grid grid-cols-2 gap-3">
                                    <label
                                        v-for="opt in [
                                            {
                                                value: 'user',
                                                label: 'User',
                                                desc: 'Dapat booking & order',
                                                icon: '👤',
                                            },
                                            {
                                                value: 'lab_admin',
                                                label: 'Lab Admin',
                                                desc: 'Kelola lab yang di-assign',
                                                icon: '🏢',
                                            },
                                        ]"
                                        :key="opt.value"
                                        :class="[
                                            'flex flex-col gap-1 p-3 rounded-xl border-2 cursor-pointer transition',
                                            roleForm.role === opt.value
                                                ? 'border-indigo-500 bg-indigo-50'
                                                : 'border-gray-200 hover:border-gray-300',
                                        ]"
                                    >
                                        <input
                                            v-model="roleForm.role"
                                            type="radio"
                                            :value="opt.value"
                                            class="hidden"
                                        />
                                        <span class="text-lg">{{
                                            opt.icon
                                        }}</span>
                                        <span
                                            class="text-sm font-medium text-gray-800"
                                            >{{ opt.label }}</span
                                        >
                                        <span class="text-xs text-gray-400">{{
                                            opt.desc
                                        }}</span>
                                    </label>
                                </div>
                                <p
                                    v-if="roleForm.errors.role"
                                    class="text-xs text-red-500 mt-1"
                                >
                                    {{ roleForm.errors.role }}
                                </p>
                            </div>

                            <!-- Pilih lab — hanya muncul jika role = lab_admin -->
                            <Transition name="slide">
                                <div v-if="roleForm.role === 'lab_admin'">
                                    <label
                                        class="text-sm font-medium text-gray-700 block mb-2"
                                    >
                                        Assign ke Lab
                                        <span
                                            class="text-gray-400 font-normal text-xs"
                                            >(bisa lebih dari satu)</span
                                        >
                                    </label>

                                    <div
                                        class="border border-gray-200 rounded-xl divide-y divide-gray-100 max-h-44 overflow-y-auto"
                                    >
                                        <label
                                            v-for="lab in labs"
                                            :key="lab.id"
                                            class="flex items-center gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer transition"
                                        >
                                            <input
                                                v-model="roleForm.lab_ids"
                                                type="checkbox"
                                                :value="lab.id"
                                                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                            />
                                            <span
                                                class="text-sm text-gray-700"
                                                >{{ lab.name }}</span
                                            >
                                        </label>

                                        <div
                                            v-if="!labs?.length"
                                            class="px-4 py-3 text-sm text-gray-400 text-center"
                                        >
                                            Belum ada lab aktif.
                                        </div>
                                    </div>

                                    <p
                                        v-if="roleForm.errors.lab_ids"
                                        class="text-xs text-red-500 mt-1"
                                    >
                                        {{ roleForm.errors.lab_ids }}
                                    </p>
                                </div>
                            </Transition>
                        </div>

                        <!-- Actions modal -->
                        <div
                            class="flex justify-end gap-3 mt-6 pt-4 border-t border-gray-100"
                        >
                            <AppButton
                                variant="secondary"
                                @click="closeRoleModal"
                            >
                                Batal
                            </AppButton>
                            <AppButton
                                :loading="roleForm.processing"
                                @click="submitRole"
                            >
                                Simpan
                            </AppButton>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- ─── Modal: Konfirmasi Hapus ───────────────── -->
        <!--
            Kenapa tidak pakai window.confirm()?
            Karena browser native dialog tidak bisa di-style,
            tidak konsisten antar browser, dan tidak bisa
            menampilkan nama user yang akan dihapus.
        -->
        <Teleport to="body">
            <Transition name="fade">
                <div
                    v-if="confirmDelete"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                    style="background: rgba(0, 0, 0, 0.4)"
                    @click.self="cancelDelete"
                >
                    <div
                        class="bg-white rounded-2xl shadow-xl w-full max-w-sm p-6"
                    >
                        <!-- Icon warning -->
                        <div
                            class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-4"
                        >
                            <span class="text-xl">🗑️</span>
                        </div>

                        <h2
                            class="text-base font-semibold text-gray-800 text-center"
                        >
                            Hapus Pengguna?
                        </h2>
                        <p class="text-sm text-gray-500 text-center mt-2">
                            <span class="font-medium text-gray-700">{{
                                confirmDelete?.name
                            }}</span>
                            akan dihapus dari sistem. Tindakan ini tidak dapat
                            dibatalkan.
                        </p>

                        <div class="flex gap-3 mt-6">
                            <AppButton
                                variant="secondary"
                                class="flex-1"
                                @click="cancelDelete"
                            >
                                Batal
                            </AppButton>
                            <AppButton
                                variant="danger"
                                class="flex-1"
                                @click="submitDelete"
                            >
                                Ya, Hapus
                            </AppButton>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

.slide-enter-active,
.slide-leave-active {
    transition: all 0.2s ease;
    overflow: hidden;
}
.slide-enter-from,
.slide-leave-to {
    opacity: 0;
    max-height: 0;
}
.slide-enter-to,
.slide-leave-from {
    max-height: 300px;
}
</style>
