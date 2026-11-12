<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { CHART_COLORS } from '@/lib/charts';
import { formatRupiah } from '@/lib/format';
import type { CategoryAmount } from '@/types/dashboard';

const props = defineProps<{ rows: CategoryAmount[]; title: string }>();
const data = computed<ChartData<'doughnut'>>(() => ({
    labels: props.rows.map((row) => row.name),
    datasets: [
        {
            data: props.rows.map((row) => row.amount),
            backgroundColor: props.rows.map(
                (_, index) => CHART_COLORS[index % CHART_COLORS.length],
            ),
            borderWidth: 0,
        },
    ],
}));
const options: ChartOptions<'doughnut'> = {
    maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
        legend: { position: 'bottom' },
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
    <section class="rounded-xl bg-card p-5 shadow-sm">
        <h2 class="mb-3 text-sm font-bold text-brand-dark">{{ title }}</h2>
        <div v-if="rows.length" class="relative h-72">
            <Doughnut
                :data="data"
                :options="options"
                :aria-label="title"
                role="img"
            />
        </div>
        <p
            v-else
            class="flex h-72 items-center justify-center text-sm text-muted-foreground"
        >
            Belum ada transaksi pada periode ini.
        </p>
        <table v-if="rows.length" class="sr-only">
            <caption>
                {{
                    title
                }}
            </caption>
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Jumlah</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.category_id">
                    <td>{{ row.name }}</td>
                    <td>{{ formatRupiah(row.amount) }}</td>
                </tr>
            </tbody>
        </table>
    </section>
</template>
