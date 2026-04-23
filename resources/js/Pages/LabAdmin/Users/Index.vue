<script setup>
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import SuperAdminLayout from "@/Layouts/SuperAdminLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppSearch from "@/Components/Common/AppSearch.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";

const props = defineProps({
    lab: Object,
    users: Object,
    filters: Object,
});

const columns = ["Nama", "Email", "Role", "Status", "Bergabung", "Aksi"];

const roleFilter = ref(props.filters?.role ?? "");

function onSearch(val) {
    router.get(
        route("lab-admin.users.index", props.lab.id),
        { search: val, role: roleFilter.value },
        { preserveState: true, replace: true },
    );
}

function onRoleFilter(val) {
    roleFilter.value = val;
    router.get(
        route("lab-admin.users.index", props.lab.id),
        { search: props.filters?.search ?? "", role: val },
        { preserveState: true, replace: true },
    );
}

function toggleActive(user) {
    router.patch(
        route("lab-admin.users.toggle-active", {
            lab: props.lab.id,
            user: user.id,
        }),
        {},
        { preserveScroll: true },
    );
}

function updateRole(user, role) {
    router.patch(
        route("lab-admin.users.update-role", {
            lab: props.lab.id,
            user: user.id,
        }),
        { role },
        { preserveScroll: true },
    );
}

function removeUser(user) {
    if (!confirm(`Hapus ${user.name} dari lab ini?`)) return;
    router.delete(
        route("lab-admin.users.destroy", { lab: props.lab.id, user: user.id }),
        { preserveScroll: true },
    );
}
</script>

<template>
    <SuperAdminLayout>
        <template #header>Kelola User — {{ lab.name }}</template>

        <div class="space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-gray-800">
                        Kelola User
                    </h1>
                    <p class="text-sm text-gray-500 mt-1">{{ lab.name }}</p>
                </div>
                <AppButton
                    variant="primary"
                    :href="route('lab-admin.users.create', lab.id)"
                >
                    + Invite User
                </AppButton>
            </div>

            <div class="flex items-center gap-3">
                <AppSearch
                    :value="filters?.search ?? ''"
                    placeholder="Cari nama atau email..."
                    class="flex-1"
                    @search="onSearch"
                />
                <select
                    :value="roleFilter"
                    class="border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                    @change="onRoleFilter($event.target.value)"
                >
                    <option value="">Semua Role</option>
                    <option value="lab_admin">Lab Admin</option>
                    <option value="user">User</option>
                </select>
            </div>

            <AppTable :columns="columns" :empty="users.data.length === 0">
                <tr
                    v-for="user in users.data"
                    :key="user.id"
                    class="hover:bg-gray-50 transition"
                >
                    <td class="px-4 py-3">
                        <div class="font-medium text-gray-800">
                            {{ user.name }}
                        </div>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        {{ user.email }}
                    </td>

                    <td class="px-4 py-3">
                        <select
                            :value="user.pivot.role"
                            class="text-sm border border-gray-200 rounded px-2 py-1 focus:outline-none focus:ring-1 focus:ring-blue-400"
                            @change="updateRole(user, $event.target.value)"
                        >
                            <option value="lab_admin">Lab Admin</option>
                            <option value="user">User</option>
                        </select>
                    </td>

                    <td class="px-4 py-3">
                        <AppBadge
                            :variant="user.is_active ? 'success' : 'danger'"
                        >
                            {{ user.is_active ? "Aktif" : "Nonaktif" }}
                        </AppBadge>
                    </td>

                    <td class="px-4 py-3 text-sm text-gray-500">
                        {{
                            new Date(user.pivot.joined_at).toLocaleDateString(
                                "id-ID",
                                {
                                    day: "2-digit",
                                    month: "short",
                                    year: "numeric",
                                },
                            )
                        }}
                    </td>

                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <AppButton
                                :variant="
                                    user.is_active ? 'secondary' : 'primary'
                                "
                                size="sm"
                                @click="toggleActive(user)"
                            >
                                {{
                                    user.is_active ? "Nonaktifkan" : "Aktifkan"
                                }}
                            </AppButton>
                            <AppButton
                                variant="danger"
                                size="sm"
                                @click="removeUser(user)"
                            >
                                Hapus
                            </AppButton>
                        </div>
                    </td>
                </tr>
            </AppTable>

            <AppPagination :links="users.links" />
        </div>
    </SuperAdminLayout>
</template>
