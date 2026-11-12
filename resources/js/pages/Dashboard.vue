<script setup lang="ts">
import { Deferred, Head, router } from '@inertiajs/vue3';
import { LayoutDashboard } from '@lucide/vue';
import { computed, reactive } from 'vue';
import OccupancyChart from '@/components/app/dashboard/OccupancyChart.vue';
import TrendChart from '@/components/app/dashboard/TrendChart.vue';
import CategoryDonut from '@/components/app/dashboard/CategoryDonut.vue';
import FinancialTables from '@/components/app/dashboard/FinancialTables.vue';
import ClubActivity from '@/components/app/dashboard/ClubActivity.vue';
import BreakEvenPanel from '@/components/app/dashboard/BreakEvenPanel.vue';
import type {
    CategoryAmount,
    BookingSourceSummary,
    UpcomingEvent,
    ActivePartnership,
} from '@/types/dashboard';
import EmptyState from '@/components/app/EmptyState.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import '@/lib/charts';
import { MONTHS_ID, formatNumber, formatRupiahShort } from '@/lib/format';
import { dashboard } from '@/routes';

type PeriodType = 'daily' | 'weekly' | 'monthly' | 'yearly';

const props = defineProps<{
    hasData: boolean;
    filters: { period: PeriodType; date: string; month: number; year: number };
    years: number[];
    periodLabel: string;
    canFinancials: boolean;
    reportUrl: string | null;
    operations: {
        bookings: number;
        hours_sold: number;
        capacity_hours: number;
        occupancy: number;
        active_members: number;
        coach_sessions: number;
    };
    financials: {
        revenue: number;
        expenses: number;
        profit: number;
        margin: number | null;
        target: number | null;
        target_pct: number | null;
    } | null;
    trend?: { labels: string[]; revenue: number[]; profit: number[] } | null;
    occupancy?: { labels: string[]; values: number[] };
    revenueComposition?: CategoryAmount[] | null;
    expenseByCategory?: CategoryAmount[] | null;
    bookingSources?: BookingSourceSummary[] | null;
    otherIncomeByCategory?: CategoryAmount[] | null;
    upcomingEvents?: UpcomingEvent[];
    activePartnerships?: ActivePartnership[];
    breakEven?: App.Data.BreakEvenSummary | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

// ---------- Filter periode (BR-50) ----------
const f = reactive({ ...props.filters });
const tabs: { value: PeriodType; label: string }[] = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
    { value: 'yearly', label: 'Tahunan' },
];

function apply(patch: Partial<typeof f> = {}): void {
    Object.assign(f, patch);
    const query: Record<string, string | number> = { period: f.period };

    if (f.period === 'daily' || f.period === 'weekly') {
        query.date = f.date;
    } else {
        query.year = f.year;

        if (f.period === 'monthly') {
            query.month = f.month;
        }
    }

    router.get(dashboard().url, query, { preserveState: true, replace: true });
}

// ---------- KPI ----------
const kpis = computed(() => {
    const fin = props.financials;
    const ops = props.operations;
    const list: {
        label: string;
        value: string;
        sub?: string;
        tone?: 'default' | 'positive' | 'negative';
    }[] = [];

    if (fin) {
        list.push(
            {
                label: 'Total Omset',
                value: formatRupiahShort(fin.revenue),
                sub: fin.target
                    ? `Target ${formatRupiahShort(fin.target)} (${Math.round(fin.target_pct ?? 0)}%)`
                    : props.periodLabel.split(' — ')[0],
            },
            { label: 'Pengeluaran', value: formatRupiahShort(fin.expenses) },
            {
                label: 'Profit',
                value: formatRupiahShort(fin.profit),
                sub: fin.margin === null ? '—' : `Margin ${fin.margin}%`,
                tone: fin.profit >= 0 ? 'positive' : 'negative',
            },
        );
    }

    list.push(
        {
            label: 'Sesi Coach',
            value: formatNumber(ops.coach_sessions),
            sub: 'non-batal pada periode ini',
        },
        {
            label: 'Member Aktif',
            value: formatNumber(ops.active_members),
            sub: 'per hari ini',
        },
        {
            label: 'Booking Lapangan',
            value: formatNumber(ops.bookings),
            sub: 'non-batal',
        },
        {
            label: 'Okupansi',
            value: `${ops.occupancy}%`,
            sub: `${formatNumber(ops.hours_sold)} dari ${formatNumber(ops.capacity_hours)} jam`,
            tone: 'positive',
        },
    );

    return list;
});

const selectClass = 'h-9 rounded-md border border-input bg-card px-3 text-sm';
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader title="Dashboard" :description="periodLabel">
            <Button v-if="reportUrl" as-child
                ><a :href="reportUrl">Unduh Laporan Excel</a></Button
            >
        </PageHeader>

        <div class="flex flex-wrap items-center gap-3">
            <div
                class="flex rounded-full bg-card p-1 shadow-sm"
                role="tablist"
                aria-label="Periode"
            >
                <button
                    v-for="t in tabs"
                    :key="t.value"
                    type="button"
                    role="tab"
                    :aria-selected="f.period === t.value"
                    class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
                    :class="
                        f.period === t.value
                            ? 'bg-brand-gradient text-white'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="apply({ period: t.value })"
                >
                    {{ t.label }}
                </button>
            </div>
            <Input
                v-if="f.period === 'daily' || f.period === 'weekly'"
                v-model="f.date"
                type="date"
                class="h-9 w-40 bg-card"
                @change="apply()"
            />
            <select
                v-if="f.period === 'monthly'"
                v-model.number="f.month"
                :class="selectClass"
                @change="apply()"
            >
                <option v-for="(m, i) in MONTHS_ID" :key="m" :value="i + 1">
                    {{ m }}
                </option>
            </select>
            <select
                v-if="f.period === 'monthly' || f.period === 'yearly'"
                v-model.number="f.year"
                :class="selectClass"
                @change="apply()"
            >
                <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
        </div>

        <div v-if="!hasData" class="rounded-xl bg-card shadow-sm">
            <EmptyState
                :icon="LayoutDashboard"
                title="Belum ada data"
                description="Mulai input di menu Jadwal Lapangan atau Pendapatan — angka dashboard akan muncul otomatis."
            />
        </div>

        <template v-else>
            <div
                class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-7"
                data-test="kpi-grid"
            >
                <KpiCard
                    v-for="k in kpis"
                    :key="k.label"
                    :label="k.label"
                    :value="k.value"
                    :sub="k.sub"
                    :tone="k.tone"
                />
            </div>

            <div v-if="canFinancials" class="grid gap-4 xl:grid-cols-3">
                <section
                    v-if="canFinancials"
                    class="rounded-xl bg-card p-5 shadow-sm xl:col-span-2"
                >
                    <h2
                        class="mb-3 text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
                    >
                        Tren Omset & Profit
                    </h2>
                    <Deferred data="trend">
                        <template #fallback>
                            <Skeleton class="h-72 w-full" />
                        </template>
                        <TrendChart
                            v-if="trend"
                            :labels="trend.labels"
                            :revenue="trend.revenue"
                            :profit="trend.profit"
                        />
                    </Deferred>
                </section>

                <Deferred data="revenueComposition">
                    <template #fallback
                        ><Skeleton class="h-96 w-full"
                    /></template>
                    <CategoryDonut
                        title="Komposisi Omset"
                        :rows="revenueComposition ?? []"
                    />
                </Deferred>
            </div>

            <div
                class="grid gap-4"
                :class="canFinancials ? 'xl:grid-cols-2' : ''"
            >
                <Deferred v-if="canFinancials" data="expenseByCategory">
                    <template #fallback
                        ><Skeleton class="h-96 w-full"
                    /></template>
                    <CategoryDonut
                        title="Pengeluaran per Kategori"
                        :rows="expenseByCategory ?? []"
                    />
                </Deferred>
                <section class="rounded-xl bg-card p-5 shadow-sm">
                    <h2
                        class="mb-3 text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
                    >
                        Okupansi Lapangan (%)
                    </h2>
                    <Deferred data="occupancy">
                        <template #fallback>
                            <Skeleton class="h-72 w-full" />
                        </template>
                        <OccupancyChart
                            v-if="occupancy"
                            :labels="occupancy.labels"
                            :values="occupancy.values"
                        />
                    </Deferred>
                </section>
            </div>

            <Deferred
                v-if="canFinancials"
                :data="['bookingSources', 'otherIncomeByCategory']"
            >
                <template #fallback><Skeleton class="h-64 w-full" /></template>
                <FinancialTables
                    :booking-sources="bookingSources ?? []"
                    :other-income="otherIncomeByCategory ?? []"
                />
            </Deferred>
            <Deferred :data="['upcomingEvents', 'activePartnerships']">
                <template #fallback><Skeleton class="h-64 w-full" /></template>
                <ClubActivity
                    :events="upcomingEvents ?? []"
                    :partnerships="activePartnerships ?? []"
                />
            </Deferred>
        </template>
        <Deferred v-if="canFinancials" data="breakEven">
            <template #fallback><Skeleton class="h-64 w-full" /></template>
            <BreakEvenPanel v-if="breakEven" :data="breakEven" />
        </Deferred>
    </div>
</template>
