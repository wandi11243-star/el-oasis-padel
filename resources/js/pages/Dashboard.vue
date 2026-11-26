<script setup lang="ts">
import { Deferred, Head, router } from '@inertiajs/vue3';
import {
    Banknote,
    CalendarCheck,
    Download,
    Gauge,
    GraduationCap,
    IdCard,
    LayoutDashboard,
    LineChart,
    PieChart,
    ReceiptText,
    TrendingDown,
    TrendingUp,
} from '@lucide/vue';
import { computed, reactive, watch } from 'vue';
import OccupancyChart from '@/components/app/dashboard/OccupancyChart.vue';
import TrendChart from '@/components/app/dashboard/TrendChart.vue';
import CategoryDonut from '@/components/app/dashboard/CategoryDonut.vue';
import FinancialTables from '@/components/app/dashboard/FinancialTables.vue';
import ClubActivity from '@/components/app/dashboard/ClubActivity.vue';
import PeriodPicker from '@/components/app/dashboard/PeriodPicker.vue';
import type {
    PeriodFilters,
    PeriodType,
} from '@/components/app/dashboard/PeriodPicker.vue';
import { percent } from '@/components/app/dashboard/share';
import SectionHeading from '@/components/app/SectionHeading.vue';
import type {
    CategoryAmount,
    BookingSourceSummary,
    UpcomingEvent,
    ActivePartnership,
} from '@/types/dashboard';
import EmptyState from '@/components/app/EmptyState.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import '@/lib/charts';
import { formatNumber, formatRupiah } from '@/lib/format';
import { dashboard } from '@/routes';

const props = defineProps<{
    hasData: boolean;
    filters: PeriodFilters;
    years: number[];
    periodLabel: string;
    today: string;
    isCurrentPeriod: boolean;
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
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

// ---------- Filter periode (BR-50) ----------
const f = reactive<PeriodFilters>({ ...props.filters });
// The server may adjust the month or year, so follow what it answers.
watch(
    () => props.filters,
    (filters) => Object.assign(f, filters),
);

function apply(patch: Partial<PeriodFilters> = {}): void {
    Object.assign(f, patch);
    const period: PeriodType = f.period;
    const query: Record<string, string | number> = { period };

    if (period === 'daily' || period === 'weekly') {
        query.date = f.date;
    } else {
        query.year = f.year;

        if (period === 'monthly') {
            query.month = f.month;
        }
    }

    router.get(dashboard().url, query, { preserveState: true, replace: true });
}

// ---------- Ringkasan ----------
const moneyCards = computed(() => {
    const fin = props.financials;
    if (!fin) return [];

    return [
        {
            label: 'Total omset',
            value: formatRupiah(fin.revenue),
            sub: fin.target
                ? `${percent(fin.target_pct ?? 0)} dari target ${formatRupiah(fin.target)}`
                : 'pendapatan pada periode ini',
            icon: Banknote,
            tone: 'default' as const,
            progress: fin.target ? (fin.target_pct ?? 0) : null,
        },
        {
            label: 'Pengeluaran',
            value: formatRupiah(fin.expenses),
            sub: 'pada periode ini',
            icon: ReceiptText,
            tone: 'warning' as const,
            progress: null,
        },
        {
            label: 'Profit',
            value: formatRupiah(fin.profit),
            sub:
                fin.margin === null
                    ? 'belum ada omset'
                    : `margin ${percent(fin.margin)}`,
            icon: fin.profit >= 0 ? TrendingUp : TrendingDown,
            tone:
                fin.profit >= 0 ? ('success' as const) : ('negative' as const),
            progress: null,
        },
    ];
});

const operationCards = computed(() => {
    const ops = props.operations;

    return [
        {
            label: 'Booking lapangan',
            value: formatNumber(ops.bookings),
            sub: 'di luar yang batal',
            icon: CalendarCheck,
            tone: 'default' as const,
            progress: null,
        },
        {
            label: 'Okupansi',
            value: percent(ops.occupancy),
            sub: `${formatNumber(ops.hours_sold)} dari ${formatNumber(ops.capacity_hours)} jam`,
            icon: Gauge,
            tone: 'info' as const,
            progress: ops.occupancy,
        },
        {
            label: 'Sesi coach',
            value: formatNumber(ops.coach_sessions),
            sub: 'di luar yang batal',
            icon: GraduationCap,
            tone: 'default' as const,
            progress: null,
        },
        {
            label: 'Member aktif',
            value: formatNumber(ops.active_members),
            sub: 'per hari ini',
            icon: IdCard,
            tone: 'success' as const,
            progress: null,
        },
    ];
});

// A chart of only zeros says nothing; show the empty message instead.
const hasTrend = computed(
    () =>
        !!props.trend &&
        [...props.trend.revenue, ...props.trend.profit].some((v) => v !== 0),
);
const hasOccupancy = computed(
    () => !!props.occupancy?.values.some((v) => v > 0),
);

const groupTitle =
    'mb-2 text-xs font-bold tracking-wide text-muted-foreground uppercase';
const card = 'min-w-0 space-y-3 rounded-xl border bg-card p-4 shadow-sm sm:p-5';
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader title="Dashboard" :description="periodLabel">
            <Button v-if="reportUrl" as-child
                ><a :href="reportUrl"
                    ><Download /> Unduh laporan Excel</a
                ></Button
            >
        </PageHeader>

        <PeriodPicker
            :filters="f"
            :years="years"
            :today="today"
            :is-current="isCurrentPeriod"
            @apply="apply"
        />

        <div v-if="!hasData" class="rounded-xl bg-card shadow-sm">
            <EmptyState
                :icon="LayoutDashboard"
                title="Belum ada data"
                description="Mulai input di menu Jadwal Lapangan atau Pendapatan — angka dashboard akan muncul otomatis."
            />
        </div>

        <template v-else>
            <div class="space-y-4" data-test="kpi-grid">
                <section
                    v-if="moneyCards.length"
                    class="@container"
                    aria-label="Ringkasan keuangan"
                    data-test="kpi-money"
                >
                    <h2 :class="groupTitle">Keuangan</h2>
                    <!-- Money needs the width: the icons wait for wider cards. -->
                    <div
                        class="grid gap-3 @2xl:grid-cols-3 @2xl:[&_[data-kpi-icon]]:hidden @4xl:[&_[data-kpi-icon]]:grid"
                    >
                        <KpiCard
                            v-for="k in moneyCards"
                            :key="k.label"
                            v-bind="k"
                        />
                    </div>
                </section>
                <section
                    class="@container"
                    aria-label="Ringkasan operasional"
                    data-test="kpi-operations"
                >
                    <h2 :class="groupTitle">Operasional</h2>
                    <div class="grid grid-cols-2 gap-3 @3xl:grid-cols-4">
                        <KpiCard
                            v-for="k in operationCards"
                            :key="k.label"
                            v-bind="k"
                        />
                    </div>
                </section>
            </div>

            <div
                v-if="canFinancials"
                class="grid items-start gap-4 xl:grid-cols-3"
            >
                <section :class="card" class="xl:col-span-2">
                    <SectionHeading
                        title="Tren omset & profit"
                        :icon="LineChart"
                    />
                    <Deferred data="trend">
                        <template #fallback>
                            <Skeleton class="h-72 w-full" />
                        </template>
                        <TrendChart
                            v-if="trend && hasTrend"
                            :labels="trend.labels"
                            :revenue="trend.revenue"
                            :profit="trend.profit"
                        />
                        <EmptyState
                            v-else
                            :icon="LineChart"
                            title="Belum ada transaksi pada periode ini"
                        />
                    </Deferred>
                </section>

                <Deferred data="revenueComposition">
                    <template #fallback
                        ><Skeleton class="h-96 w-full"
                    /></template>
                    <CategoryDonut
                        title="Komposisi omset"
                        :icon="PieChart"
                        tone="success"
                        empty-text="Belum ada pendapatan pada periode ini"
                        :rows="revenueComposition ?? []"
                    />
                </Deferred>
            </div>

            <div
                class="grid items-start gap-4"
                :class="canFinancials ? 'xl:grid-cols-2' : ''"
            >
                <Deferred v-if="canFinancials" data="expenseByCategory">
                    <template #fallback
                        ><Skeleton class="h-96 w-full"
                    /></template>
                    <CategoryDonut
                        title="Pengeluaran per kategori"
                        :icon="ReceiptText"
                        tone="warning"
                        empty-text="Belum ada pengeluaran pada periode ini"
                        :rows="expenseByCategory ?? []"
                    />
                </Deferred>
                <section :class="card">
                    <SectionHeading
                        title="Okupansi lapangan"
                        :icon="Gauge"
                        tone="info"
                        description="Jam terpakai dibanding jam tersedia."
                    />
                    <Deferred data="occupancy">
                        <template #fallback>
                            <Skeleton class="h-72 w-full" />
                        </template>
                        <OccupancyChart
                            v-if="occupancy && hasOccupancy"
                            :labels="occupancy.labels"
                            :values="occupancy.values"
                        />
                        <EmptyState
                            v-else
                            :icon="Gauge"
                            title="Belum ada jam terpakai pada periode ini"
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
    </div>
</template>
