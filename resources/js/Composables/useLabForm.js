import { useForm } from "@inertiajs/vue3";

export function useLabForm(lab = null) {
    const form = useForm({
        name: lab?.name ?? "",
        type: lab?.type || "",
        code: lab?.code ?? "",
        description: lab?.description ?? "",
        email: lab?.email ?? "",
        phone: lab?.phone ?? "",
        address: lab?.address ?? "",
        image: null, // 🔥 selalu null (file)
    });

    return { form };
}
