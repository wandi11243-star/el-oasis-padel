<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Link2, Pencil, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { formatDate, formatRupiahShort } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/finance';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    date: string;
    category_id: number;
    category: string;
    description: string;
    amount: number;
    automatic: boolean;
    source_label: string | null;
    can_edit: boolean;
};
type Option = { id: number; name: string };

const props = defineProps<{
    kind: 'income' | 'expenses';
    transactions: Paginated<Row>;
    filters: { month: string; category?: number };
    total: number;
    filterCategories: Option[];
    formCategories: Option[];
}>();

const isIncome = computed(() => props.kind === 'income');
const title = computed(() => (isIncome.value ? 'Pendapatan' : 'Pengeluaran'));

// ---------- Filter ----------
const month = ref(props.filters.month);
const category = ref(
    props.filters.category ? String(props.filters.category) : '',
);

function applyFilter(): void {
    router.get(
        index(props.kind).url,
        {
            month: month.value,
            ...(category.value ? { category: category.value } : {}),
        },
        { preserveState: true, replace: true },
    );
}

// ---------- Form ----------
const editingId = ref<number | null>(null);
const today = new Date();
const todayKey = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

const form = useForm({
    date: todayKey,
    category_id: (props.formCategories[0]?.id ?? null) as number | null,
    description: '',
    amount: null as number | null,
});

function submit(): void {
    const opts = {
        preserveScroll: true,
        onSuccess: () => cancelEdit(),
    };
    const payload = form.transform((d) => ({ ...d, amount: d.amount ?? 0 }));

    if (editingId.value) {
        payload.put(
            update({ kind: props.kind, transaction: editingId.value }).url,
            opts,
        );
    } else {
        payload.post(store(props.kind).url, opts);
    }
}

function edit(row: Row): void {
    editingId.value = row.id;
    form.date = row.date;
    form.category_id = row.category_id;
    form.description = row.description === '-' ? '' : row.description;
    form.amount = row.amount;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cancelEdit(): void {
    editingId.value = null;
    form.reset('description', 'amount');
    form.clearErrors();
}

const deleting = ref<Row | null>(null);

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
const columns: ColumnDef<Row, unknown>[] = [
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
        header: 'Kategori',
        cell: ({ row }) =>
            h('span', { class: 'flex items-center gap-1.5' }, [
                h(
                    'span',
                    {
                        class: 'rounded-full bg-info-soft px-2.5 py-0.5 text-xs font-bold text-info',
                    },
                    row.original.category,
                ),
                row.original.automatic
                    ? h(Tooltip, () => [
                          h(TooltipTrigger, { asChild: true }, () =>
                              h(Link2, {
                                  class: 'size-3.5 text-muted-foreground',
                                  'aria-label': 'Otomatis',
                              }),
                          ),
                          h(
                              TooltipContent,
                              () =>
                                  `Otomatis dari ${row.original.source_label ?? 'modul lain'} — ubah dari modul sumbernya`,
                          ),
                      ])
                    : null,
            ]),
    },
    { header: 'Deskripsi', cell: ({ row }) => row.original.description },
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
                              variant: 'ghost',
                              size: 'icon-sm',
                              'aria-label': 'Ubah',
                              onClick: () => edit(row.original),
                          },
                          () => h(Pencil),
                      ),
                      h(
                          Button,
                          {
                              variant: 'ghost',
                              size: 'icon-sm',
                              'aria-label': 'Hapus',
                              onClick: () => (deleting.value = row.original),
                          },
                          () => h(Trash2, { class: 'text-destructive' }),
                      ),
                  ])
                : null,
    },
];

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head :title="title" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            :title="title"
            :description="
                isIncome
                    ? 'F&B/kiosk, pro shop & pendapatan manual lainnya. Reservasi, coach, event, promo & member tercatat otomatis dari modulnya (🔗).'
                    : 'Semua biaya operasional & non-operasional. Fee coach, biaya event & gaji tercatat otomatis dari modulnya (🔗).'
            "
        />

        <section
            v-if="formCategories.length"
            class="rounded-xl bg-card p-5 shadow-sm"
        >
            <h2
                class="mb-4 text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
            >
                {{ editingId ? `Ubah ${title}` : `Input ${title}` }}
            </h2>
            <form
                class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[10rem_14rem_1fr_12rem_auto]"
                @submit.prevent="submit"
            >
                <div class="grid gap-1.5">
                    <Label for="date">Tanggal</Label>
                    <Input id="date" v-model="form.date" type="date" />
                    <InputError :message="form.errors.date" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="category_id">Kategori</Label>
                    <select
                        id="category_id"
                        v-model.number="form.category_id"
                        :class="selectClass"
                    >
                        <option
                            v-for="c in formCategories"
                            :key="c.id"
                            :value="c.id"
                        >
                            {{ c.name }}
                        </option>
                    </select>
                    <InputError :message="form.errors.category_id" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="description">Deskripsi</Label>
                    <Input
                        id="description"
                        v-model="form.description"
                        :placeholder="
                            isIncome
                                ? 'cth: Penjualan kiosk harian'
                                : 'cth: Tagihan listrik Juli'
                        "
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="amount">Jumlah</Label>
                    <MoneyInput id="amount" v-model="form.amount" />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="flex items-end gap-2">
                    <Button
                        type="submit"
                        class="bg-brand-gradient"
                        :disabled="form.processing"
                    >
                        {{ editingId ? 'Simpan' : 'Tambah' }}
                    </Button>
                    <Button
                        v-if="editingId"
                        type="button"
                        variant="outline"
                        @click="cancelEdit"
                    >
                        Batal
                    </Button>
                </div>
            </form>
        </section>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <Input
                    v-model="month"
                    type="month"
                    class="h-9 w-40"
                    @change="applyFilter"
                />
                <select
                    v-model="category"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="applyFilter"
                >
                    <option value="">Semua kategori</option>
                    <option
                        v-for="c in filterCategories"
                        :key="c.id"
                        :value="String(c.id)"
                    >
                        {{ c.name }}
                    </option>
                </select>
                <span
                    class="ml-auto rounded-full px-3 py-0.5 text-xs font-bold"
                    :class="
                        isIncome
                            ? 'bg-success-soft text-success-strong'
                            : 'bg-danger-soft text-destructive'
                    "
                >
                    Total: {{ formatRupiahShort(total) }}
                </span>
            </div>

            <DataTable
                :columns="columns"
                :data="transactions.data"
                empty-text="Belum ada data bulan ini."
            />
            <PaginationBar :paginator="transactions" />
        </section>

        <ConfirmDialog
            :open="deleting !== null"
            title="Hapus entri ini?"
            :description="
                deleting ? `${deleting.category} — ${deleting.description}` : ''
            "
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
