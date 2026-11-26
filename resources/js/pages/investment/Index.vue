<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowDownLeft, ArrowUpRight, Percent, TrendingUp } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, reactive, watch } from 'vue';
import DataTable from '@/components/app/DataTable.vue';
import BreakEvenPanel from '@/components/app/investment/BreakEvenPanel.vue';
import CategoryReport from '@/components/app/investment/CategoryReport.vue';
import FinanceTrendChart from '@/components/app/investment/FinanceTrendChart.vue';
import MonthlyReport from '@/components/app/investment/MonthlyReport.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import '@/lib/charts';
import { formatDate, formatRupiah } from '@/lib/format';
import { index } from '@/routes/investment';
import type { Paginated } from '@/types';
import type {
    FinanceStatement,
    LedgerRow,
    MonthlyFinance,
} from '@/types/investment';

type TransactionType = App.Enums.TransactionType;

const props = defineProps<{
    breakEven: App.Data.BreakEvenSummary;
    canReports: boolean;
    filters: {
        from: string;
        to: string;
        type: TransactionType | null;
        category: number | null;
    };
    periodLabel: string;
    thisMonth: string;
    usesDefaultPeriod: boolean;
    statement: FinanceStatement | null;
    monthly: MonthlyFinance[] | null;
    transactions: Paginated<LedgerRow> | null;
    categories: { id: number; name: string; type: TransactionType }[];
    reportUrl: string | null;
    errors?: Record<string, string>;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Investasi', href: index() }] },
});

// ---------- Filter ----------
const form = reactive({ from: '', to: '', type: '', category: '' });
watch(
    () => props.filters,
    (value) => {
        form.from = value.from;
        form.to = value.to;
        form.type = value.type ?? '';
        form.category = value.category ? String(value.category) : '';
    },
    { immediate: true },
);

function visit(query: Record<string, string>): void {
    router.get(index().url, query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

function apply(): void {
    visit({
        from: form.from,
        to: form.to,
        ...(form.type ? { type: form.type } : {}),
        ...(form.category ? { category: form.category } : {}),
    });
}

function setType(type: TransactionType | ''): void {
    form.type = type;
    form.category = '';
    apply();
}

const presets = computed(() => [
    {
        id: 'month',
        label: 'Bulan ini',
        query: { from: props.thisMonth, to: props.thisMonth },
    },
    {
        id: 'year',
        label: 'Tahun ini',
        query: {
            from: `${props.thisMonth.slice(0, 4)}-01`,
            to: props.thisMonth,
        },
    },
    {
        id: 'all',
        label: 'Sejak mulai operasi',
        query: {} as Record<string, string>,
    },
]);

const activePreset = computed(() => {
    if (props.usesDefaultPeriod) return 'all';
    if (props.filters.to !== props.thisMonth) return null;
    if (props.filters.from === props.thisMonth) return 'month';
    if (props.filters.from === presets.value[1].query.from) return 'year';
    return null;
});

const typeTabs: { value: TransactionType | ''; label: string }[] = [
    { value: '', label: 'Semua' },
    { value: 'income', label: 'Pendapatan' },
    { value: 'expense', label: 'Pengeluaran' },
];

const categoryOptions = computed(() =>
    props.categories.filter((c) => !form.type || c.type === form.type),
);

// ---------- Rincian ----------
const columns: ColumnDef<LedgerRow, unknown>[] = [
    {
        header: 'Tanggal',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                formatDate(row.original.date),
            ),
    },
    {
        header: 'Jenis',
        cell: ({ row }) =>
            row.original.type === 'income' ? 'Pendapatan' : 'Pengeluaran',
    },
    { header: 'Kategori', cell: ({ row }) => row.original.category },
    {
        header: 'Keterangan',
        cell: ({ row }) =>
            h('div', [
                h('p', row.original.description),
                row.original.source_label
                    ? h(
                          'p',
                          { class: 'text-xs text-muted-foreground' },
                          `Otomatis dari ${row.original.source_label}`,
                      )
                    : null,
            ]),
    },
    {
        header: 'Jumlah',
        cell: ({ row }) =>
            h(
                'span',
                {
                    class:
                        row.original.type === 'income'
                            ? 'font-semibold whitespace-nowrap tabular-nums text-success-strong'
                            : 'font-semibold whitespace-nowrap tabular-nums text-destructive',
                },
                row.original.type === 'income'
                    ? `+ ${formatRupiah(row.original.amount)}`
                    : `− ${formatRupiah(row.original.amount)}`,
            ),
        meta: { align: 'right' },
    },
];

const heading =
    'mb-3 text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground';
const selectClass = 'h-9 rounded-md border border-input bg-card px-3 text-sm';
</script>

<template>
    <Head title="Investasi" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Investasi"
            description="BEP, ROI, dan laporan keuangan klub."
        >
            <Button v-if="reportUrl" as-child variant="outline"
                ><a :href="reportUrl">Unduh Laporan Excel</a></Button
            >
        </PageHeader>

        <BreakEvenPanel :data="breakEven" />

        <p v-if="!canReports" class="text-sm text-muted-foreground">
            Akun Anda hanya bisa melihat BEP & ROI. Laporan keuangan butuh izin
            terpisah dari Owner.
        </p>

        <template v-if="canReports && statement && monthly && transactions">
            <form
                class="space-y-3 rounded-xl border bg-card p-4 shadow-sm"
                @submit.prevent="apply"
            >
                <div
                    class="flex flex-wrap gap-1 rounded-lg bg-muted p-1"
                    role="group"
                    aria-label="Rentang laporan"
                >
                    <Button
                        v-for="preset in presets"
                        :key="preset.id"
                        type="button"
                        :variant="
                            activePreset === preset.id ? 'default' : 'ghost'
                        "
                        :aria-pressed="activePreset === preset.id"
                        size="sm"
                        @click="visit(preset.query)"
                        >{{ preset.label }}</Button
                    >
                </div>
                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-1.5">
                        <Label for="investment-from">Dari bulan</Label>
                        <Input
                            id="investment-from"
                            v-model="form.from"
                            type="month"
                            class="h-9 w-44"
                            required
                        />
                        <InputError :message="errors?.from" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="investment-to">Sampai bulan</Label>
                        <Input
                            id="investment-to"
                            v-model="form.to"
                            type="month"
                            class="h-9 w-44"
                            required
                        />
                        <InputError :message="errors?.to" />
                    </div>
                    <Button type="submit">Terapkan</Button>
                </div>
            </form>

            <div
                class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4"
                data-test="investment-kpi"
            >
                <KpiCard
                    label="Pendapatan"
                    :icon="ArrowDownLeft"
                    :value="formatRupiah(statement.revenue)"
                    :sub="periodLabel"
                />
                <KpiCard
                    label="Pengeluaran"
                    :icon="ArrowUpRight"
                    :value="formatRupiah(statement.expenses)"
                    :sub="periodLabel"
                />
                <KpiCard
                    label="Profit bersih"
                    :icon="TrendingUp"
                    :value="formatRupiah(statement.profit)"
                    :tone="statement.profit < 0 ? 'negative' : 'positive'"
                    :sub="periodLabel"
                />
                <KpiCard
                    label="Margin"
                    :icon="Percent"
                    :value="
                        statement.margin === null
                            ? '—'
                            : `${statement.margin.toLocaleString('id-ID')}%`
                    "
                    sub="Profit ÷ pendapatan"
                />
            </div>

            <section class="rounded-xl bg-card p-5 shadow-sm">
                <h2 :class="heading">Laporan Keuangan · {{ periodLabel }}</h2>
                <FinanceTrendChart :rows="monthly" />
                <div class="mt-5">
                    <MonthlyReport
                        :rows="monthly"
                        :statement="statement"
                        :current-month="thisMonth"
                    />
                </div>
                <p class="mt-3 text-xs text-muted-foreground">
                    Akumulasi profit dihitung dari bulan pertama rentang yang
                    dipilih.
                </p>
            </section>

            <div class="grid gap-4 xl:grid-cols-2">
                <CategoryReport
                    title="Laporan Pendapatan"
                    :rows="statement.income"
                    :total="statement.revenue"
                    total-label="Total pendapatan"
                    empty-text="Belum ada pendapatan pada rentang ini."
                />
                <CategoryReport
                    title="Laporan Pengeluaran"
                    :rows="statement.expense"
                    :total="statement.expenses"
                    total-label="Total pengeluaran"
                    empty-text="Belum ada pengeluaran pada rentang ini."
                />
            </div>

            <section class="rounded-xl bg-card p-5 shadow-sm">
                <h2 :class="heading">Rincian Transaksi</h2>
                <div class="mb-4 flex flex-wrap items-center gap-3">
                    <div
                        class="flex rounded-full bg-muted p-1"
                        role="tablist"
                        aria-label="Jenis transaksi"
                    >
                        <button
                            v-for="tab in typeTabs"
                            :key="tab.value"
                            type="button"
                            role="tab"
                            :aria-selected="form.type === tab.value"
                            class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
                            :class="
                                form.type === tab.value
                                    ? 'bg-brand-gradient text-white'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="setType(tab.value)"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                    <select
                        v-model="form.category"
                        :class="selectClass"
                        aria-label="Kategori"
                        @change="apply"
                    >
                        <option value="">Semua kategori</option>
                        <option
                            v-for="c in categoryOptions"
                            :key="c.id"
                            :value="String(c.id)"
                        >
                            {{ c.name }}
                        </option>
                    </select>
                </div>
                <DataTable
                    :columns="columns"
                    :data="transactions.data"
                    empty-text="Belum ada transaksi pada filter ini."
                />
                <PaginationBar :paginator="transactions" />
            </section>
        </template>
    </div>
</template>
