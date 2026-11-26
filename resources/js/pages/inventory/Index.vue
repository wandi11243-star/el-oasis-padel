<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    History,
    LayoutGrid,
    List,
    Package,
    PackageX,
    Plus,
    Search,
    TriangleAlert,
    Wrench,
} from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, nextTick, ref, useTemplateRef } from 'vue';
import DataTable from '@/components/app/DataTable.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { categoryIcon } from '@/components/app/inventory/categoryIcon';
import InventoryItemCard from '@/components/app/inventory/InventoryItemCard.vue';
import ItemActions from '@/components/app/inventory/ItemActions.vue';
import MovementDialog from '@/components/app/inventory/MovementDialog.vue';
import MovementTimeline from '@/components/app/inventory/MovementTimeline.vue';
import StockAttention from '@/components/app/inventory/StockAttention.vue';
import { STOCK_LOOK } from '@/components/app/inventory/stock-look';
import type {
    InventoryItem as Item,
    InventoryMovement as Movement,
} from '@/components/app/inventory/types';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatNumber } from '@/lib/format';
import { index, store, update } from '@/routes/inventory';
import type { Paginated } from '@/types';

type Status = 'all' | 'low' | 'out' | 'damaged' | 'inactive';
type View = 'cards' | 'table';

const props = defineProps<{
    items: Paginated<Item>;
    movements: Paginated<Movement>;
    historyItem: Item | null;
    summary: { active: number; low: number; out: number; damaged: number };
    attention: Item[];
    filters: {
        search: string;
        status: Status;
        item: number | null;
        view: View;
    };
    kinds: Record<string, string>;
    today: string;
    can: { manage: boolean; move: boolean };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Inventaris', href: index() }] },
});
const search = ref(props.filters.search);
const editing = ref<Item | null>(null);
const open = ref(false);
const moving = ref<{ item: Item; kind: string } | null>(null);
const historySection = useTemplateRef<HTMLElement>('historySection');
const form = useForm({
    name: '',
    category: '',
    unit: 'buah',
    location: '',
    minimum_quantity: 0,
    notes: '',
    is_active: true,
});

const statusOptions: { value: Status; label: string }[] = [
    { value: 'all', label: 'Semua' },
    { value: 'low', label: 'Perlu diisi' },
    { value: 'out', label: 'Habis' },
    { value: 'damaged', label: 'Ada rusak' },
    { value: 'inactive', label: 'Nonaktif' },
];
const viewOptions = [
    { value: 'cards' as const, label: 'Kartu', icon: LayoutGrid },
    { value: 'table' as const, label: 'Tabel', icon: List },
];

/** Angka ringkasan sekaligus jalan pintas menyaring daftar. */
const kpiCards = computed(() => [
    {
        status: 'all' as const,
        label: 'Jenis barang aktif',
        value: props.summary.active,
        sub: 'jenis yang dipantau',
        icon: Package,
        tone: 'default' as const,
    },
    {
        status: 'low' as const,
        label: 'Perlu diisi',
        value: props.summary.low,
        sub: 'menipis dan habis',
        icon: TriangleAlert,
        tone: 'warning' as const,
    },
    {
        status: 'out' as const,
        label: 'Habis',
        value: props.summary.out,
        sub: 'tidak ada stok tersedia',
        icon: PackageX,
        tone: 'danger' as const,
    },
    {
        status: 'damaged' as const,
        label: 'Ada barang rusak',
        value: props.summary.damaged,
        sub: 'jenis dengan stok rusak',
        icon: Wrench,
        tone: 'info' as const,
    },
]);

function visit(
    changes: { status?: Status; item?: number | null; view?: View },
    onSuccess?: () => void,
): void {
    const status = changes.status ?? props.filters.status;
    const view = changes.view ?? props.filters.view;

    router.get(
        index().url,
        {
            search: search.value || undefined,
            status: status === 'all' ? undefined : status,
            item:
                (changes.item === undefined
                    ? props.filters.item
                    : changes.item) ?? undefined,
            view: view === 'table' ? view : undefined,
            // Changing only the layout keeps the page being read.
            page:
                changes.view && props.items.current_page > 1
                    ? props.items.current_page
                    : undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true, onSuccess },
    );
}
function showHistory(item: Item): void {
    visit({ item: item.id }, () => {
        void nextTick(() =>
            historySection.value?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            }),
        );
    });
}
function clearFilters(): void {
    search.value = '';
    visit({ status: 'all' });
}
function edit(item: Item | null = null): void {
    editing.value = item;
    form.defaults({
        name: item?.name ?? '',
        category: item?.category ?? '',
        unit: item?.unit ?? 'buah',
        location: item?.location ?? '',
        minimum_quantity: item?.minimum_quantity ?? 0,
        notes: item?.notes ?? '',
        is_active: item?.is_active ?? true,
    });
    form.reset();
    form.clearErrors();
    open.value = true;
}
function save(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };
    if (editing.value) form.put(update(editing.value.id).url, options);
    else form.post(store().url, options);
}
function move(item: Item, kind = 'received'): void {
    moving.value = { item, kind };
}

const isFiltered = computed(
    () => props.filters.search !== '' || props.filters.status !== 'all',
);

const columns: ColumnDef<Item, unknown>[] = [
    {
        header: 'Barang',
        cell: ({ row }) =>
            h('div', { class: 'flex items-center gap-2' }, [
                h(categoryIcon(row.original.category, row.original.name), {
                    class: 'size-4 shrink-0 text-primary',
                    'aria-hidden': 'true',
                }),
                h('b', row.original.name),
            ]),
    },
    { header: 'Kategori', accessorKey: 'category' },
    { header: 'Lokasi', cell: ({ row }) => row.original.location || '—' },
    {
        header: 'Tersedia',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap tabular-nums' },
                `${formatNumber(row.original.available_quantity)} ${row.original.unit}`,
            ),
    },
    {
        header: 'Rusak',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap tabular-nums' },
                `${formatNumber(row.original.damaged_quantity)} ${row.original.unit}`,
            ),
    },
    {
        header: 'Status',
        cell: ({ row }) => {
            const look = STOCK_LOOK[row.original.stock_state];

            return h(
                IconBadge,
                { icon: look.icon, tone: look.tone },
                () => look.label,
            );
        },
    },
    {
        id: 'actions',
        header: 'Aksi',
        cell: ({ row }) =>
            h(ItemActions, {
                class: 'justify-end',
                item: row.original,
                canMove: props.can.move,
                canManage: props.can.manage,
                onMove: (item: Item) => move(item),
                onEdit: (item: Item) => edit(item),
                onHistory: (item: Item) => showHistory(item),
            }),
        meta: { align: 'right' },
    },
];
</script>

<template>
    <Head title="Inventaris" />
    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Inventaris"
            description="Pantau barang klub, kondisi, dan setiap perubahan stok."
        >
            <Button v-if="can.manage" class="bg-brand-gradient" @click="edit()"
                ><Plus /> Tambah barang</Button
            >
        </PageHeader>

        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <button
                v-for="card in kpiCards"
                :key="card.status"
                type="button"
                class="rounded-xl text-left transition hover:-translate-y-0.5 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring"
                :class="
                    filters.status === card.status && card.status !== 'all'
                        ? 'ring-2 ring-primary'
                        : ''
                "
                :aria-pressed="filters.status === card.status"
                :data-test="`inventory-kpi-${card.status}`"
                @click="visit({ status: card.status })"
            >
                <KpiCard
                    class="h-full"
                    :label="card.label"
                    :value="formatNumber(card.value)"
                    :sub="card.sub"
                    :icon="card.icon"
                    :tone="card.tone"
                />
            </button>
        </div>

        <StockAttention
            :items="attention"
            :total="summary.low"
            :can-move="can.move"
            @receive="(item) => move(item, 'received')"
            @show-all="visit({ status: 'low' })"
        />

        <section
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <form class="flex gap-2" @submit.prevent="visit({})">
                <Input
                    v-model="search"
                    class="min-w-0 sm:max-w-sm"
                    aria-label="Cari inventaris"
                    placeholder="Cari nama, kategori, atau lokasi…"
                />
                <Button variant="outline" type="submit"><Search /> Cari</Button>
            </form>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <ViewToggle
                    label="Filter stok"
                    :options="statusOptions"
                    :model-value="filters.status"
                    @update:model-value="visit({ status: $event })"
                />
                <ViewToggle
                    label="Tampilan barang"
                    :options="viewOptions"
                    :model-value="filters.view"
                    @update:model-value="visit({ view: $event })"
                />
            </div>
            <EmptyState
                v-if="!items.data.length"
                :icon="Package"
                :title="
                    isFiltered
                        ? 'Tidak ada barang yang sesuai'
                        : 'Belum ada barang'
                "
                :description="
                    isFiltered
                        ? 'Coba kata lain atau tampilkan semua barang.'
                        : 'Tambahkan bola, raket, perlengkapan latihan, atau barang lainnya.'
                "
            >
                <Button
                    v-if="isFiltered"
                    variant="outline"
                    @click="clearFilters"
                    >Tampilkan semua</Button
                >
            </EmptyState>
            <ul
                v-else-if="filters.view === 'cards'"
                class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4"
            >
                <InventoryItemCard
                    v-for="item in items.data"
                    :key="item.id"
                    :item="item"
                    :can-move="can.move"
                    :can-manage="can.manage"
                    @move="(row) => move(row)"
                    @edit="edit"
                    @history="showHistory"
                />
            </ul>
            <DataTable
                v-else
                :columns="columns"
                :data="items.data"
                :row-action="showHistory"
            />
            <PaginationBar :paginator="items" />
        </section>

        <section
            ref="historySection"
            class="scroll-mt-4 space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <SectionHeading
                :title="`Riwayat ${historyItem?.name ?? 'semua barang'}`"
                :icon="History"
                tone="info"
                description="Saldo menunjukkan urutan pencatatan. Setiap koreksi dicatat sebagai pergerakan baru."
            >
                <Button
                    v-if="historyItem"
                    size="sm"
                    variant="outline"
                    @click="visit({ item: null })"
                    >Semua barang</Button
                >
            </SectionHeading>
            <MovementTimeline :movements="movements.data" :kinds="kinds" />
            <PaginationBar :paginator="movements" />
        </section>
    </div>
    <Dialog v-model:open="open"
        ><DialogContent class="max-h-[90dvh] overflow-y-auto"
            ><DialogHeader
                ><DialogTitle>{{
                    editing ? 'Ubah barang' : 'Tambah barang'
                }}</DialogTitle></DialogHeader
            >
            <form class="grid gap-4" @submit.prevent="save">
                <div class="grid gap-1.5">
                    <Label for="item-name">Nama barang</Label
                    ><Input
                        id="item-name"
                        v-model="form.name"
                        placeholder="Contoh: Raket sewa / Bola latihan"
                        required
                    /><InputError :message="form.errors.name" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="item-category">Kategori</Label
                        ><Input
                            id="item-category"
                            v-model="form.category"
                            placeholder="Peralatan olahraga"
                            required
                        /><InputError :message="form.errors.category" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="item-unit">Satuan</Label
                        ><Input
                            id="item-unit"
                            v-model="form.unit"
                            placeholder="buah / tabung / set"
                            required
                        /><InputError :message="form.errors.unit" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="item-location">Lokasi penyimpanan</Label
                    ><Input
                        id="item-location"
                        v-model="form.location"
                    /><InputError :message="form.errors.location" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="item-min">Batas stok minimum</Label
                    ><Input
                        id="item-min"
                        v-model.number="form.minimum_quantity"
                        type="number"
                        min="0"
                        max="1000000"
                        required
                    /><InputError :message="form.errors.minimum_quantity" />
                </div>
                <div class="grid gap-1.5">
                    <Label for="item-notes">Catatan</Label
                    ><Textarea
                        id="item-notes"
                        v-model="form.notes"
                    /><InputError :message="form.errors.notes" />
                </div>
                <label class="flex items-center gap-2 text-sm"
                    ><input v-model="form.is_active" type="checkbox" />Barang
                    aktif</label
                >
                <Button :disabled="form.processing" class="bg-brand-gradient"
                    >Simpan barang</Button
                >
            </form>
        </DialogContent></Dialog
    >
    <MovementDialog
        :target="moving"
        :kinds="kinds"
        :today="today"
        @close="moving = null"
    />
</template>
