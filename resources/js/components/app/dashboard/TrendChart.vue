<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';
import { rupiahTick } from '@/lib/charts';
import { formatRupiah } from '@/lib/format';

/** BR-58: bar omset + line profit per bucket. */
const props = defineProps<{
    labels: string[];
    revenue: number[];
    profit: number[];
}>();

const data = computed<ChartData<'bar' | 'line'>>(() => ({
    labels: props.labels,
    datasets: [
        {
            type: 'bar',
            label: 'Omset',
            data: props.revenue,
            backgroundColor: 'rgba(23,162,184,.75)',
            borderRadius: 4,
            order: 2,
        },
        {
            type: 'line',
            label: 'Profit',
            data: props.profit,
            borderColor: '#2ECC71',
            backgroundColor: '#2ECC71',
            tension: 0.3,
            pointRadius: 2,
            order: 1,
        },
    ],
}));

const options: ChartOptions<'bar'> = {
    maintainAspectRatio: false,
    plugins: {
        legend: { position: 'bottom' },
        tooltip: {
            callbacks: {
                label: (c) =>
                    `${c.dataset.label}: ${formatRupiah(Number(c.raw))}`,
            },
        },
    },
    scales: { y: { ticks: { callback: rupiahTick } } },
};
</script>

<template>
    <div class="relative h-72">
        <Bar :data="data as ChartData<'bar'>" :options="options" />
    </div>
</template>
