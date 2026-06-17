<script setup>
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    orders: Object,
    filters: Object,
});
</script>

<template>
    
    <Head title="Riwayat Jasa Foto" />

    <div class="py-12 max-w-7xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <h2 class="text-2xl font-semibold text-gray-800 mb-6">Riwayat Jasa Foto Saya</h2>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Kode Order</th>
                            <th class="px-6 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Lab</th>
                            <th class="px-6 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Dipilih</th>
                            <th class="px-6 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr v-for="order in orders.data" :key="order.id">
                            <td class="px-6 py-4 font-medium text-gray-900">{{ order.order_code }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ order.lab.name }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 bg-blue-100 text-blue-800 rounded-full text-xs font-semibold uppercase">
                                    {{ order.status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-gray-500">{{ order.selected_count }} / {{ order.select_limit }}</td>
                            <td class="px-6 py-4 text-gray-500">{{ order.created_at }}</td>
                            <td class="px-6 py-4">
                                <Link 
                                    :href="route('jasa-foto.show', order.id)" 
                                    class="text-indigo-600 hover:text-indigo-900 font-medium"
                                >
                                    Detail
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="orders.data.length === 0">
                            <td colspan="6" class="px-6 py-4 text-center text-gray-500">
                                Belum ada riwayat jasa foto.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            </div>
    </div>
</template>