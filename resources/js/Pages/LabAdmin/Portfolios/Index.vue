<script setup>
import { Link, router } from "@inertiajs/vue3";
import AppLayout from "@/Layouts/AppLayout.vue";
import AppTable from "@/Components/Common/AppTable.vue";
import AppPagination from "@/Components/Common/AppPagination.vue";
import AppBadge from "@/Components/Common/AppBadge.vue";

const props = defineProps({
    lab: { type: Object, required: true },
    portfolios: { type: Object, required: true },
});

function deletePortfolio(portfolio) {
    if (!confirm(`Hapus foto "${portfolio.title}" dari portofolio?`)) return;
    router.delete(
        route("lab-admin.portfolios.destroy", {
            lab: props.lab.id,
            portfolio: portfolio.id,
        }),
        {
            preserveScroll: true,
        },
    );
}

const columns = [
    { key: "image", label: "Foto" },
    { key: "info", label: "Detail Karya" },
    { key: "photographer", label: "Fotografer" },
    { key: "action", label: "Aksi" },
];
</script>

<template>
    <AppLayout :title="`Portofolio — ${lab.name}`">
        <div class="space-y-6">
            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div>
                    <h1 class="text-xl font-semibold text-gray-800">
                        Kelola Portofolio
                    </h1>
                    <p class="text-sm text-gray-500 mt-0.5">
                        Tampilkan karya terbaik lab kamu ke publik.
                    </p>
                </div>
                <Link
                    :href="route('lab-admin.portfolios.create', lab.id)"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 transition"
                >
                    Tambah Karya
                </Link>
            </div>

            <AppTable
                :columns="columns"
                :rows="portfolios.data"
                empty-message="Belum ada portofolio yang diunggah."
            >
                <tr
                    v-for="item in portfolios.data"
                    :key="item.id"
                    class="hover:bg-gray-50/70 transition"
                >
                    <!-- Foto Thumbnail -->
                    <td class="px-4 py-3 w-20">
                        <img
                            :src="item.image_url"
                            :alt="item.title"
                            class="w-16 h-16 rounded-lg object-cover border border-gray-200"
                        />
                    </td>

                    <!-- Info Judul & Kategori -->
                    <td class="px-4 py-3">
                        <div class="text-sm font-medium text-gray-800">
                            {{ item.title }}
                        </div>
                        <div class="mt-1">
                            <AppBadge variant="info" v-if="item.category">{{
                                item.category
                            }}</AppBadge>
                            <span v-else class="text-xs text-gray-400">—</span>
                        </div>
                    </td>

                    <!-- Fotografer -->
                    <td class="px-4 py-3 text-sm text-gray-600 font-medium">
                        {{ item.photographer || "Tim Lab" }}
                    </td>

                    <!-- Aksi -->
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-2">
                            <Link
                                :href="
                                    route('lab-admin.portfolios.edit', {
                                        lab: lab.id,
                                        portfolio: item.id,
                                    })
                                "
                                class="text-xs font-medium px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100 transition"
                            >
                                Edit
                            </Link>
                            <button
                                @click="deletePortfolio(item)"
                                class="text-xs font-medium px-2.5 py-1 rounded-md bg-red-50 text-red-700 hover:bg-red-100 transition"
                            >
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            </AppTable>

            <AppPagination
                :links="portfolios.links"
                :meta="{
                    from: portfolios.from,
                    to: portfolios.to,
                    total: portfolios.total,
                }"
            />
        </div>
    </AppLayout>
</template>
