<script setup>
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";
import AppButton from "@/Components/Common/AppButton.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import AppSearch from "@/Components/Common/AppSearch.vue";

const props = defineProps({
    labs: Object, // LengthAwarePaginator dari Laravel
    filters: Object,
});

const columns = [
    { key: "logo", label: "", class: "w-12" },
    { key: "name", label: "Nama Lab" },
    { key: "code", label: "Kode", class: "w-32" },
    { key: "email", label: "Email", class: "w-48" },
    { key: "status", label: "Status", class: "w-24" },
    { key: "actions", label: "", class: "w-24 text-right" },
];

function toggleActive(lab) {
    router.patch(
        route("super-admin.labs.toggle-active", lab.id),
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <AppLayout>
        <template #header>
            <h1 class="text-lg font-semibold text-gray-800">Kelola Lab</h1>
        </template>

        <div class="space-y-4">
            <!-- Toolbar -->
            <div class="flex items-center justify-between gap-4">
                <AppSearch
                    :model-value="filters.search"
                    placeholder="Cari nama atau kode lab..."
                    route-name="super-admin.labs.index"
                    class="w-72"
                />

                <Link :href="route('super-admin.labs.create')">
                    <AppButton>+ Tambah Lab</AppButton>
                </Link>
            </div>

            <!-- Table -->
            <AppTable
                :columns="columns"
                :rows="labs.data"
                empty-message="Belum ada lab."
            >
                <tr
                    v-for="lab in labs.data"
                    :key="lab.id"
                    class="hover:bg-gray-50 transition"
                >
                    <!-- Logo -->
                    <td class="px-4 py-3">
                        <div
                            class="w-9 h-9 rounded-lg bg-indigo-50 flex items-center justify-center overflow-hidden"
                        >
                            <img
                                v-if="lab.image"
                                :src="`/storage/${lab.image}`"
                                alt="Foto Lab"
                            />
                            <span v-else class="text-lg">🏢</span>
                        </div>
                    </td>

                    <!-- Nama -->
                    <td class="px-4 py-3">
                        <p class="font-medium text-gray-800">{{ lab.name }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ lab.slug }}
                        </p>
                    </td>

                    <!-- Kode -->
                    <td class="px-4 py-3">
                        <code class="text-xs bg-gray-100 px-2 py-1 rounded">{{
                            lab.code
                        }}</code>
                    </td>

                    <!-- Email -->
                    <td class="px-4 py-3 text-gray-600 text-sm">
                        {{ lab.email ?? "—" }}
                    </td>

                    <!-- Status -->
                    <td class="px-4 py-3">
                        <AppBadge :variant="lab.is_active ? 'green' : 'red'">
                            {{ lab.is_active ? "Aktif" : "Nonaktif" }}
                        </AppBadge>
                    </td>

                    <!-- Actions -->
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <Link
                                :href="route('super-admin.labs.edit', lab.id)"
                            >
                                <AppButton variant="secondary" size="sm"
                                    >Edit</AppButton
                                >
                            </Link>

                            <AppButton
                                :variant="
                                    lab.is_active ? 'danger' : 'secondary'
                                "
                                size="sm"
                                @click="toggleActive(lab)"
                            >
                                {{ lab.is_active ? "Nonaktifkan" : "Aktifkan" }}
                            </AppButton>
                        </div>
                    </td>
                </tr>
            </AppTable>

            <!-- Pagination -->
            <AppPagination
                v-if="labs.total > labs.per_page"
                :links="labs.links"
                :meta="{ from: labs.from, to: labs.to, total: labs.total }"
            />
        </div>
    </AppLayout>
</template>
