<script setup lang="ts">
import { CalendarDays, Clock, TrendingUp } from '@lucide/vue';
import type { ChartData, ChartOptions } from 'chart.js';
import { computed } from 'vue';
import { Bar, Line } from 'vue-chartjs';
import SectionHeading from '@/components/app/SectionHeading.vue';
import '@/lib/charts';
import type { CommunityAnalytics } from '@/types/community-analytics';

const props = defineProps<{
    rows: CommunityAnalytics[];
    showComparison: boolean;
    singleCommunity?: boolean;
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
    const dates = Object.keys(props.rows[0]?.series ?? {});
    const labels = dates.map((key) => {
        if (key.length === 4) return key;
        if (key.length === 10)
            return (
                String(Number(key.slice(-2))) +
                '/' +
                String(Number(key.slice(5, 7)))
            );
        return new Intl.DateTimeFormat('id-ID', {
            month: 'short',
            year: '2-digit',
            timeZone: 'UTC',
        }).format(new Date(key + '-01T00:00:00Z'));
    });
    return {
        labels,
        datasets: [
            {
                label: 'Jumlah main',
                data: dates.map((month) =>
                    props.rows.reduce(
                        (sum, row) => sum + (row.series[month] ?? 0),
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
const weekdays = computed<ChartData<'bar'>>(() => {
    const days = Object.keys(props.rows[0]?.weekdays ?? {});
    return {
        labels: days.map((day) => day.slice(0, 3)),
        datasets: [
            {
                label: 'Kali main',
                data: days.map((day) =>
                    props.rows.reduce(
                        (sum, row) => sum + (row.weekdays[day] ?? 0),
                        0,
                    ),
                ),
                backgroundColor: '#21aa8a',
                borderRadius: 6,
            },
        ],
    };
});
const weekdayOptions: ChartOptions<'bar'> = {
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } },
        x: { grid: { display: false } },
    },
};
const byTime = computed(() =>
    ['Pagi', 'Siang', 'Sore', 'Malam'].map(
        (slot) =>
            [
                slot,
                Object.values(props.rows[0]?.matrix ?? {}).reduce(
                    (sum, day) => sum + (day[slot] ?? 0),
                    0,
                ),
            ] as const,
    ),
);
const topTime = computed(() =>
    Math.max(0, ...byTime.value.map(([, count]) => count)),
);
</script>

<template>
    <div
        v-if="rows.length"
        class="grid gap-4 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
    >
        <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm sm:p-5">
            <SectionHeading
                class="mb-3"
                title="Tren main komunitas"
                :icon="TrendingUp"
                :description="
                    showComparison
                        ? 'Jumlah main pada periode pilihan'
                        : 'Enam bulan terakhir'
                "
            />
            <div class="relative h-64 sm:h-72">
                <Line
                    :data="trend"
                    :options="trendOptions"
                    aria-label="Grafik tren jumlah main komunitas"
                />
            </div>
            <ul class="sr-only">
                <li v-for="(label, i) in trend.labels" :key="String(label)">
                    {{ label }} · {{ trend.datasets[0].data[i] }} main
                </li>
            </ul>
        </section>
        <section class="min-w-0 rounded-xl border bg-card p-4 shadow-sm sm:p-5">
            <SectionHeading
                class="mb-3"
                title="Hari paling ramai"
                :icon="CalendarDays"
                tone="success"
                description="Jumlah main pada periode pilihan"
            />
            <div class="relative h-64 sm:h-72">
                <Bar
                    :data="weekdays"
                    :options="weekdayOptions"
                    aria-label="Grafik jumlah main per hari"
                />
            </div>
            <ul class="sr-only">
                <li v-for="(label, i) in weekdays.labels" :key="String(label)">
                    {{ label }}: {{ weekdays.datasets[0].data[i] }} kali main
                </li>
            </ul>
        </section>
        <section
            v-if="singleCommunity"
            class="rounded-xl border bg-card p-4 shadow-sm lg:col-span-2"
        >
            <SectionHeading
                class="mb-3"
                title="Waktu main favorit"
                :icon="Clock"
                tone="info"
            />
            <ul class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                <li
                    v-for="[slot, count] in byTime"
                    :key="slot"
                    class="rounded-lg border p-3"
                    :class="
                        count > 0 && count === topTime ? 'bg-primary/10' : ''
                    "
                >
                    <p class="text-muted-foreground">{{ slot }}</p>
                    <p class="text-lg font-semibold">{{ count }} kali</p>
                </li>
            </ul>
        </section>
        <details
            v-if="!singleCommunity"
            class="min-w-0 rounded-xl border bg-card p-4 shadow-sm sm:p-5 lg:col-span-2"
        >
            <summary class="disclosure-button font-semibold">
                Lihat grafik lima komunitas teratas
            </summary>
            <p class="mb-3 text-sm text-muted-foreground">
                Lima teratas pada periode yang dipilih
            </p>
            <div class="relative h-64 sm:h-72">
                <Bar
                    :data="ranks"
                    :options="rankOptions"
                    aria-label="Grafik lima komunitas dengan main terbanyak"
                />
            </div>
        </details>
    </div>
</template>
