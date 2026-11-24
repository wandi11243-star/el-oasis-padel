<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';
import { formatDuration } from '@/lib/format';

/** Kunjungan per bulan; lama main tampil di tooltip. */
const props = defineProps<{
    rows: { label: string; visits: number; minutes: number }[];
}>();

const data = computed<ChartData<'bar'>>(() => ({
    labels: props.rows.map((row) => row.label),
    datasets: [
        {
            label: 'Datang',
            data: props.rows.map((row) => row.visits),
            backgroundColor: '#1494A8',
            borderRadius: 4,
            maxBarThickness: 28,
        },
    ],
}));

const options = computed<ChartOptions<'bar'>>(() => ({
    maintainAspectRatio: false,
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (c) =>
                    `${Number(c.raw)} kali · ${formatDuration(props.rows[c.dataIndex]?.minutes)}`,
            },
        },
    },
    scales: {
        x: { grid: { display: false } },
        y: { beginAtZero: true, suggestedMax: 4, ticks: { precision: 0 } },
    },
}));
</script>

<template>
    <div class="relative h-64">
        <Bar
            :data="data"
            :options="options"
            role="img"
            aria-label="Jumlah datang per bulan"
        />
    </div>
    <table class="sr-only">
        <caption>
            Jumlah datang per bulan
        </caption>
        <tbody>
            <tr v-for="row in rows" :key="row.label">
                <th>{{ row.label }}</th>
                <td>{{ row.visits }} kali</td>
                <td>{{ formatDuration(row.minutes) }}</td>
            </tr>
        </tbody>
    </table>
</template>
