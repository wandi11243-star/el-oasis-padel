<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Bar } from 'vue-chartjs';
import { rupiahTick } from '@/lib/charts';
import { formatRupiah } from '@/lib/format';
import type { MonthlyFinance } from '@/types/investment';

/** BR-109: pendapatan & pengeluaran (bar) dan profit (garis) per bulan. */
const props = defineProps<{ rows: MonthlyFinance[] }>();

// Tiga warna yang tetap terbedakan bagi buta warna (latar terang).
const INCOME = '#1494A8';
const EXPENSE = '#D9701A';
const PROFIT = '#6B4FBB';

const data = computed<ChartData<'bar' | 'line'>>(() => ({
    labels: props.rows.map((row) => row.label),
    datasets: [
        {
            type: 'bar',
            label: 'Pendapatan',
            data: props.rows.map((row) => row.income),
            backgroundColor: INCOME,
            borderRadius: 4,
            maxBarThickness: 28,
            order: 2,
        },
        {
            type: 'bar',
            label: 'Pengeluaran',
            data: props.rows.map((row) => row.expense),
            backgroundColor: EXPENSE,
            borderRadius: 4,
            maxBarThickness: 28,
            order: 3,
        },
        {
            type: 'line',
            label: 'Profit',
            data: props.rows.map((row) => row.profit),
            borderColor: PROFIT,
            backgroundColor: PROFIT,
            borderWidth: 2,
            pointRadius: 4,
            order: 1,
        },
    ],
}));

const options: ChartOptions<'bar'> = {
    maintainAspectRatio: false,
    interaction: { mode: 'index', intersect: false },
    plugins: {
        legend: { position: 'bottom' },
        tooltip: {
            callbacks: {
                label: (c) =>
                    `${c.dataset.label}: ${formatRupiah(Number(c.raw))}`,
            },
        },
    },
    scales: {
        x: { grid: { display: false } },
        y: { ticks: { callback: rupiahTick } },
    },
};
</script>

<template>
    <div class="relative h-72">
        <Bar
            :data="data as ChartData<'bar'>"
            :options="options"
            role="img"
            aria-label="Pendapatan, pengeluaran, dan profit per bulan"
        />
    </div>
</template>
