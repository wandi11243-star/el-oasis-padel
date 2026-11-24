<script setup lang="ts">
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Bar, Line } from 'vue-chartjs';
import '@/lib/charts';
import type { CommunityAnalytics } from '@/types/community-analytics';

const props = defineProps<{
    rows: CommunityAnalytics[];
    showComparison: boolean;
}>();
const leaders = computed(() => props.rows.slice(0, 5));
const ranks = computed<ChartData<'bar'>>(() => ({
    labels: leaders.value.map((row) => row.name),
    datasets: [
        {
            label: 'Periode ini',
            data: leaders.value.map((row) => row.count),
            backgroundColor: '#17a2b8',
            borderRadius: 5,
        },
        ...(props.showComparison
            ? [
                  {
                      label: 'Periode sebelumnya',
                      data: leaders.value.map((row) => row.previous_count),
                      backgroundColor: 'rgba(23,162,184,.25)',
                      borderRadius: 5,
                  },
              ]
            : []),
    ],
}));
const rankOptions: ChartOptions<'bar'> = {
    indexAxis: 'y',
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } },
    scales: {
        x: { beginAtZero: true, ticks: { precision: 0 } },
        y: {
            grid: { display: false },
            ticks: {
                callback(value) {
                    const label = this.getLabelForValue(Number(value));
                    return label.length > 16 ? label.slice(0, 15) + '…' : label;
                },
            },
        },
    },
};
const trend = computed<ChartData<'line'>>(() => {
    const months = Object.keys(props.rows[0]?.months ?? {});
    const monthLabel = new Intl.DateTimeFormat('id-ID', {
        month: 'short',
        timeZone: 'UTC',
    });
    return {
        labels: months.map((month) =>
            monthLabel.format(new Date(month + '-01T00:00:00Z')),
        ),
        datasets: [
            {
                label: 'Jumlah main',
                data: months.map((month) =>
                    props.rows.reduce(
                        (sum, row) => sum + (row.months[month] ?? 0),
                        0,
                    ),
                ),
                borderColor: '#17a2b8',
                backgroundColor: 'rgba(23,162,184,.15)',
                pointBackgroundColor: '#17a2b8',
                fill: true,
                tension: 0.3,
                pointRadius: 4,
            },
        ],
    };
});
const trendOptions: ChartOptions<'line'> = {
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } },
        x: { grid: { display: false } },
    },
};
</script>

<template>
    <div v-if="rows.length" class="grid gap-4 xl:grid-cols-2">
        <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold">Tren main bulanan</h2>
            <p class="mb-3 text-sm text-muted-foreground">
                Semua komunitas, 6 bulan kalender terakhir
            </p>
            <div class="relative h-64">
                <Line
                    :data="trend"
                    :options="trendOptions"
                    aria-label="Grafik jumlah main komunitas per bulan"
                />
            </div>
            <ul class="sr-only">
                <li v-for="(label, i) in trend.labels" :key="String(label)">
                    {{ label }} · {{ trend.datasets[0].data[i] }} main
                </li>
            </ul>
        </section>
        <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold">Komunitas dengan main terbanyak</h2>
            <p class="mb-3 text-sm text-muted-foreground">
                Lima teratas pada periode yang dipilih
            </p>
            <div class="relative h-64">
                <Bar
                    :data="ranks"
                    :options="rankOptions"
                    aria-label="Grafik lima komunitas dengan main terbanyak"
                />
            </div>
        </section>
    </div>
</template>
