<!-- resources/js/Components/Lab/DashboardStatsCard.vue -->
<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    icon: { type: String, default: "" },
    trend: { type: Number, default: null },
    color: { type: String, default: "primary" },
});
</script>

<template>
    <div
        class="group relative bg-white rounded-2xl p-5 transition-all duration-200 hover:-translate-y-0.5 overflow-hidden"
        style="
            box-shadow:
                0 1px 3px rgba(0, 0, 0, 0.06),
                0 1px 2px rgba(0, 0, 0, 0.04);
        "
    >
        <!-- Subtle top border accent -->
        <div
            class="absolute top-0 left-0 right-0 h-0.5 rounded-t-2xl opacity-0 group-hover:opacity-100 transition-opacity"
            style="
                background: linear-gradient(
                    90deg,
                    #f5a91d,
                    rgba(245, 169, 29, 0.3)
                );
            "
        ></div>

        <div class="flex items-start justify-between gap-3">
            <!-- Icon -->
            <div
                class="w-11 h-11 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-110"
                style="background-color: rgba(245, 169, 29, 0.12)"
            >
                <svg
                    class="w-5 h-5"
                    style="color: #f5a91d"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="1.75"
                    v-html="icon"
                />
            </div>

            <!-- Trend badge -->
            <div
                v-if="trend !== null"
                class="flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold"
                :style="
                    trend >= 0
                        ? 'background-color: rgba(34,197,94,0.1); color: #16a34a;'
                        : 'background-color: rgba(239,68,68,0.1); color: #dc2626;'
                "
            >
                <svg
                    class="w-3 h-3"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2.5"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        :d="trend >= 0 ? 'M5 15l7-7 7 7' : 'M19 9l-7 7-7-7'"
                    />
                </svg>
                {{ Math.abs(trend) }}%
            </div>
        </div>

        <div class="mt-4">
            <p
                class="text-xs text-gray-400 font-medium uppercase tracking-wider mb-1"
            >
                {{ label }}
            </p>
            <p
                class="text-2xl font-bold tabular-nums leading-none"
                style="color: #060606"
            >
                {{ value }}
            </p>
        </div>
    </div>
</template>
