<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import EmptyState from '@/components/app/EmptyState.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import { CHART_COLORS } from '@/lib/charts';
import { formatRupiah } from '@/lib/format';
import type { Tone } from '@/lib/tones';
import type { CategoryAmount } from '@/types/dashboard';
import { percent, withShares } from './share';

/** Donut per kategori; legendanya daftar berisi jumlah dan persen. */
const props = defineProps<{
    rows: CategoryAmount[];
    title: string;
    icon: LucideIcon;
    tone?: Tone;
    emptyText: string;
}>();

const color = (index: number): string =>
    CHART_COLORS[index % CHART_COLORS.length];
const items = computed(() => withShares(props.rows));
const data = computed<ChartData<'doughnut'>>(() => ({
    labels: props.rows.map((row) => row.name),
    datasets: [
        {
            data: props.rows.map((row) => row.amount),
            backgroundColor: props.rows.map((_, index) => color(index)),
            borderWidth: 0,
        },
    ],
}));
const options: ChartOptions<'doughnut'> = {
    maintainAspectRatio: false,
    cutout: '68%',
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (context) =>
                    `${context.label}: ${formatRupiah(Number(context.raw))}`,
            },
        },
    },
};
</script>

<template>
    <section
        class="@container flex min-w-0 flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
    >
        <SectionHeading :title="title" :icon="icon" :tone="tone" />
        <EmptyState v-if="!rows.length" :icon="icon" :title="emptyText" />
        <div v-else class="grid items-center gap-4 @lg:grid-cols-2">
            <div class="relative h-48">
                <Doughnut
                    :data="data"
                    :options="options"
                    :aria-label="title"
                    role="img"
                />
            </div>
            <ul class="grid gap-2 text-sm">
                <li
                    v-for="(row, index) in items"
                    :key="row.category_id"
                    class="flex items-start gap-2"
                >
                    <span
                        class="mt-1 size-3 shrink-0 rounded-sm"
                        :style="{ backgroundColor: color(index) }"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1 break-words">{{
                        row.name
                    }}</span>
                    <span class="shrink-0 text-right">
                        <b class="block tabular-nums">{{
                            formatRupiah(row.amount)
                        }}</b>
                        <span class="text-xs text-muted-foreground">{{
                            percent(row.share)
                        }}</span>
                    </span>
                </li>
            </ul>
        </div>
    </section>
</template>
