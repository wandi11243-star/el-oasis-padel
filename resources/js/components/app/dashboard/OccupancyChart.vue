<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Line } from 'vue-chartjs';

/** BR-58: okupansi % per bucket (0–100). */
const props = defineProps<{ labels: string[]; values: number[] }>();

const data = computed<ChartData<'line'>>(() => ({
    labels: props.labels,
    datasets: [
        {
            label: 'Okupansi %',
            data: props.values,
            borderColor: '#1B6FD8',
            backgroundColor: 'rgba(27,111,216,.15)',
            fill: true,
            tension: 0.3,
            pointRadius: 2,
        },
    ],
}));

const options: ChartOptions<'line'> = {
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: (c) => `Okupansi ${c.raw}%` } },
    },
    scales: { y: { min: 0, max: 100, ticks: { callback: (v) => `${v}%` } } },
};
</script>

<template>
    <div class="relative h-72">
        <Line :data="data" :options="options" />
    </div>
</template>
