import { ref, computed } from "vue";
import { router } from "@inertiajs/vue3";
import { useFlash } from "@/Composables/useFlash";

/**
 * Composable untuk manajemen layanan lab di dalam halaman Lab/Show.
 * Menangani: search realtime, filter status, konfirmasi & aksi delete.
 *
 * @param {Ref<Array>} servicesRef - reactive list of services (dari props)
 */
export function useLabServices(servicesRef) {
    const flash = useFlash();
    const search = ref("");
    const filter = ref("all"); // 'all' | 'active' | 'inactive'
    const deleting = ref(null); // id service yang sedang di-proses delete

    // -----------------------------------------------------------
    // Filtered + searched list (computed, tanpa request ke server)
    // -----------------------------------------------------------
    const filteredServices = computed(() => {
        let list = servicesRef.value ?? [];

        if (search.value.trim()) {
            const q = search.value.toLowerCase();
            list = list.filter(
                (s) =>
                    s.name.toLowerCase().includes(q) ||
                    (s.description ?? "").toLowerCase().includes(q),
            );
        }

        if (filter.value !== "all") {
            const active = filter.value === "active";
            list = list.filter((s) => Boolean(s.is_active) === active);
        }

        return list;
    });

    // -----------------------------------------------------------
    // Delete service
    // -----------------------------------------------------------
    function confirmDelete(service) {
        if (
            !confirm(
                `Hapus layanan "${service.name}"? Tindakan ini tidak dapat dibatalkan.`,
            )
        )
            return;
        deleteService(service.id);
    }

    function deleteService(id) {
        deleting.value = id;
        router.delete(route("labs.services.destroy", id), {
            preserveScroll: true,
            onSuccess: () => {
                flash.success("Layanan berhasil dihapus.");
            },
            onError: () => {
                flash.error("Gagal menghapus layanan.");
            },
            onFinish: () => {
                deleting.value = null;
            },
        });
    }

    // -----------------------------------------------------------
    // Reset filters
    // -----------------------------------------------------------
    function resetFilters() {
        search.value = "";
        filter.value = "all";
    }

    return {
        search,
        filter,
        deleting,
        filteredServices,
        confirmDelete,
        resetFilters,
    };
}
