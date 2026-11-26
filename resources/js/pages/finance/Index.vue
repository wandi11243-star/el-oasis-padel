<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    ChartBar,
    ChevronLeft,
    ChevronRight,
    Link2,
    List,
    Pencil,
    Plus,
    ReceiptText,
    Tag,
    Trash2,
    TrendingDown,
    TrendingUp,
    X,
} from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import { percent } from '@/components/app/dashboard/share';
import DataTable from '@/components/app/DataTable.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import CategoryBreakdown from '@/components/app/finance/CategoryBreakdown.vue';
import {
    categoryIcon,
    isMonth,
    monthName,
    shiftMonth,
} from '@/components/app/finance/finance-look';
import SourceTag from '@/components/app/finance/SourceTag.vue';
import TransactionCard from '@/components/app/finance/TransactionCard.vue';
import TransactionFormDialog from '@/components/app/finance/TransactionFormDialog.vue';
import type {
    CategoryOption,
    FinanceKind,
    FinanceOverview,
    TransactionRow,
} from '@/components/app/finance/types';
import IconBadge from '@/components/app/IconBadge.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, formatRupiah } from '@/lib/format';
import { destroy, index } from '@/routes/finance';
import type { Paginated } from '@/types';

const props = defineProps<{
    kind: FinanceKind;
    transactions: Paginated<TransactionRow>;
    filters: { month: string; category: number | null };
    /** Total daftar yang ditampilkan (mengikuti filter kategori). */
    total: number;
    overview: FinanceOverview;
    /** Akun ini hanya melihat kategori F&B dan Pro Shop. */
    restricted: boolean;
    today: string;
    filterCategories: CategoryOption[];
    formCategories: CategoryOption[];
}>();

const isIncome = computed(() => props.kind === 'income');
const title = computed(() => (isIncome.value ? 'Pendapatan' : 'Pengeluaran'));
const noun = computed(() => title.value.toLowerCase());

// ---------- Filter ----------
function apply(patch: { month?: string; category?: number | null }): void {
    const month = patch.month ?? props.filters.month;
    const category =
        patch.category === undefined ? props.filters.category : patch.category;

    router.get(
        index(props.kind).url,
        { month, ...(category ? { category } : {}) },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function chooseMonth(value: string | number): void {
    if (isMonth(String(value))) apply({ month: String(value) });
}

const currentMonth = computed(() => props.today.slice(0, 7));

// ---------- Ringkasan ----------
const largest = computed(() => props.overview.categories[0] ?? null);
const shareOfTotal = (amount: number): number =>
    props.overview.total > 0 ? (amount / props.overview.total) * 100 : 0;
const automaticShare = computed(() =>
    shareOfTotal(props.overview.automatic_total),
);

// ---------- Form & hapus ----------
const formOpen = ref(false);
const editing = ref<TransactionRow | null>(null);

function record(row: TransactionRow | null): void {
    editing.value = row;
    formOpen.value = true;
}

const deleting = ref<TransactionRow | null>(null);

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.delete(
        destroy({ kind: props.kind, transaction: deleting.value.id }).url,
        { preserveScroll: true, onFinish: () => (deleting.value = null) },
    );
}

// ---------- Tabel ----------
const columns: ColumnDef<TransactionRow, unknown>[] = [
    {
        header: 'Tanggal',
        cell: ({ row }) => formatDate(row.original.date),
    },
    {
        header: 'Kategori',
        cell: ({ row }) =>
            h(
                'div',
                { class: 'max-w-52' },
                h(
                    IconBadge,
                    {
                        icon: categoryIcon(row.original.category_slug),
                        tone: 'info',
                    },
                    () => row.original.category,
                ),
            ),
    },
    {
        header: 'Keterangan',
        cell: ({ row }) =>
            h(
                'div',
                { class: 'min-w-40 break-words whitespace-normal' },
                row.original.description === '-'
                    ? h('span', { class: 'text-muted-foreground' }, '—')
                    : row.original.description,
            ),
    },
    {
        header: 'Sumber',
        cell: ({ row }) =>
            row.original.source
                ? h(SourceTag, { source: row.original.source })
                : h('span', { class: 'text-muted-foreground' }, 'Manual'),
    },
    {
        header: 'Jumlah',
        cell: ({ row }) => h('b', h(MoneyText, { value: row.original.amount })),
        meta: { align: 'right' },
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) =>
            row.original.can_edit
                ? h('div', { class: 'flex justify-end gap-1' }, [
                      h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': `Ubah ${row.original.category} ${formatRupiah(row.original.amount)}`,
                              title: 'Ubah',
                              onClick: () => record(row.original),
                          },
                          () => h(Pencil),
                      ),
                      h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': `Hapus ${row.original.category} ${formatRupiah(row.original.amount)}`,
                              title: 'Hapus',
                              onClick: () => (deleting.value = row.original),
                          },
                          () => h(Trash2, { class: 'text-destructive' }),
                      ),
                  ])
                : null,
        meta: { align: 'right' },
    },
];

const emptyText = computed(() =>
    props.filters.category
        ? 'Tidak ada transaksi kategori ini pada bulan ini.'
        : 'Belum ada data bulan ini.',
);
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            :title="title"
            :description="
                isIncome
                    ? 'Reservasi, coach, event, promo, dan member tercatat otomatis. Yang lain, seperti F&B/kiosk dan pro shop, dicatat manual.'
                    : 'Fee coach, biaya event, promo, dan gaji tercatat otomatis. Biaya lain dicatat manual.'
            "
            class="mb-0"
        >
            <Button
                v-if="formCategories.length"
                type="button"
                class="min-h-10 bg-brand-gradient"
                @click="record(null)"
                ><Plus /> Catat {{ noun }}</Button
            >
        </PageHeader>

        <div class="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                variant="outline"
                size="icon"
                class="size-10"
                aria-label="Bulan sebelumnya"
                @click="apply({ month: shiftMonth(filters.month, -1) })"
                ><ChevronLeft
            /></Button>
            <Input
                type="month"
                class="h-10 w-48 bg-card"
                aria-label="Pilih bulan"
                :model-value="filters.month"
                @update:model-value="chooseMonth"
            />
            <Button
                type="button"
                variant="outline"
                size="icon"
                class="size-10"
                aria-label="Bulan berikutnya"
                @click="apply({ month: shiftMonth(filters.month, 1) })"
                ><ChevronRight
            /></Button>
            <Button
                v-if="filters.month !== currentMonth"
                type="button"
                variant="outline"
                class="h-10"
                @click="apply({ month: currentMonth })"
                >Bulan ini</Button
            >
        </div>

        <!-- Narrow cards use a smaller figure so Rupiah never breaks in two. -->
        <div
            class="grid grid-cols-2 gap-3 xl:grid-cols-4 max-sm:[&_.text-xl]:text-base xl:max-[1339px]:[&_[data-kpi-icon]]:hidden"
            data-test="finance-kpis"
        >
            <KpiCard
                :label="`Total ${noun}`"
                :value="formatRupiah(overview.total)"
                :sub="`${monthName(filters.month)}${restricted ? ' · hanya F&B dan Pro Shop' : ''}`"
                :tone="isIncome ? 'success' : 'danger'"
                :icon="isIncome ? TrendingUp : TrendingDown"
            />
            <KpiCard
                label="Transaksi"
                :value="overview.count"
                :sub="`${overview.manual_count} manual · ${overview.automatic_count} otomatis`"
                tone="info"
                :icon="ReceiptText"
            />
            <KpiCard
                label="Kategori terbesar"
                :value="largest?.name ?? '—'"
                :sub="
                    largest
                        ? `${formatRupiah(largest.total)} · ${percent(shareOfTotal(largest.total))}`
                        : 'Belum ada transaksi'
                "
                :icon="largest ? categoryIcon(largest.slug) : Tag"
            />
            <KpiCard
                label="Tercatat otomatis"
                :value="percent(automaticShare)"
                :sub="`Otomatis ${formatRupiah(overview.automatic_total)} · manual ${formatRupiah(overview.manual_total)}`"
                :progress="automaticShare"
                :icon="Link2"
            />
        </div>

        <section
            v-if="overview.categories.length"
            class="flex flex-col gap-3 rounded-xl bg-card p-4 shadow-sm md:p-5"
        >
            <SectionHeading
                title="Komposisi per kategori"
                description="Klik satu kategori untuk menyaring daftar; klik lagi untuk melepasnya."
                :icon="ChartBar"
            />
            <CategoryBreakdown
                :categories="overview.categories"
                :selected="filters.category"
                @select="apply({ category: $event })"
            />
        </section>

        <section
            class="flex flex-col gap-3 rounded-xl bg-card p-4 shadow-sm md:p-5"
        >
            <SectionHeading title="Daftar transaksi" :icon="List">
                <select
                    class="h-10 max-w-full rounded-md border border-input bg-background px-3 text-sm"
                    aria-label="Saring kategori"
                    :value="filters.category ?? ''"
                    @change="
                        apply({
                            category:
                                Number(
                                    ($event.target as HTMLSelectElement).value,
                                ) || null,
                        })
                    "
                >
                    <option value="">Semua kategori</option>
                    <option
                        v-for="c in filterCategories"
                        :key="c.id"
                        :value="c.id"
                    >
                        {{ c.name }}
                    </option>
                </select>
                <Button
                    v-if="filters.category"
                    type="button"
                    variant="outline"
                    class="h-10"
                    @click="apply({ category: null })"
                    ><X /> Hapus filter</Button
                >
                <span
                    class="rounded-full px-3 py-1 text-xs font-bold tabular-nums"
                    :class="
                        isIncome
                            ? 'bg-success-soft text-success-strong'
                            : 'bg-danger-soft text-destructive'
                    "
                    data-test="list-total"
                >
                    {{ transactions.total }} transaksi ·
                    {{ formatRupiah(total) }}
                </span>
            </SectionHeading>

            <DataTable
                v-if="transactions.data.length"
                :columns="columns"
                :data="transactions.data"
            >
                <template #card="{ row }">
                    <TransactionCard
                        :transaction="row"
                        @edit="record"
                        @delete="deleting = $event"
                    />
                </template>
            </DataTable>
            <EmptyState v-else :title="emptyText">
                <Button
                    v-if="!filters.category && formCategories.length"
                    type="button"
                    variant="outline"
                    @click="record(null)"
                    ><Plus /> Catat {{ noun }}</Button
                >
            </EmptyState>
            <PaginationBar :paginator="transactions" />
        </section>

        <TransactionFormDialog
            :open="formOpen"
            :kind="kind"
            :record="editing"
            :categories="formCategories"
            :today="today"
            @close="formOpen = false"
        />

        <ConfirmDialog
            :open="deleting !== null"
            title="Hapus entri ini?"
            :description="
                deleting
                    ? `${deleting.category} ${formatRupiah(deleting.amount)}, ${formatDate(deleting.date)} — ${deleting.description}`
                    : ''
            "
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
