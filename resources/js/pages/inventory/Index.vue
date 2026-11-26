<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { h, ref } from 'vue';
import type { ColumnDef } from '@tanstack/vue-table';
import DataTable from '@/components/app/DataTable.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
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
import { index, store, update, movement } from '@/routes/inventory';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types';

type Item = {
    id: number;
    name: string;
    category: string;
    unit: string;
    location: string | null;
    available_quantity: number;
    damaged_quantity: number;
    minimum_quantity: number;
    notes: string | null;
    is_active: boolean;
};
type Movement = {
    id: number;
    date: string;
    kind: string;
    quantity: number;
    available_after: number;
    damaged_after: number;
    notes: string;
    item: Pick<Item, 'name' | 'unit'>;
    creator: { name: string } | null;
};
const props = defineProps<{
    items: Paginated<Item>;
    movements: Paginated<Movement>;
    historyItem: Item | null;
    summary: { active: number; low: number; damaged: number };
    filters: { search: string; status: string; item: number | null };
    kinds: Record<string, string>;
    today: string;
    can: { manage: boolean; move: boolean };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Inventaris', href: index() }] },
});
const search = ref(props.filters.search);
const status = ref(props.filters.status);
const editing = ref<Item | null>(null);
const open = ref(false);
const moving = ref<Item | null>(null);
const form = useForm({
    name: '',
    category: '',
    unit: 'buah',
    location: '',
    minimum_quantity: 0,
    notes: '',
    is_active: true,
});
const stock = useForm({
    kind: 'received',
    quantity: 1,
    date: props.today,
    notes: '',
});
function filter(item = props.filters.item): void {
    router.get(
        index().url,
        { search: search.value, status: status.value, item },
        { preserveState: true, preserveScroll: true, replace: true },
    );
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
function move(item: Item): void {
    stock.reset();
    stock.clearErrors();
    moving.value = item;
}
function saveStock(): void {
    if (!moving.value) return;
    stock.post(movement(moving.value.id).url, {
        preserveScroll: true,
        onSuccess: () => {
            moving.value = null;
        },
    });
}
const columns: ColumnDef<Item, unknown>[] = [
    { header: 'Barang', accessorKey: 'name' },
    { header: 'Kategori', accessorKey: 'category' },
    { header: 'Lokasi', cell: ({ row }) => row.original.location || '—' },
    {
        header: 'Tersedia',
        cell: ({ row }) =>
            `${row.original.available_quantity} ${row.original.unit}`,
    },
    {
        header: 'Rusak',
        cell: ({ row }) =>
            `${row.original.damaged_quantity} ${row.original.unit}`,
    },
    {
        header: 'Status',
        cell: ({ row }) =>
            !row.original.is_active
                ? 'Nonaktif'
                : row.original.available_quantity <=
                    row.original.minimum_quantity
                  ? 'Stok rendah'
                  : 'Cukup',
    },
    {
        id: 'actions',
        header: 'Aksi',
        cell: ({ row }) =>
            h('div', { class: 'flex flex-wrap justify-end gap-1' }, [
                props.can.move && row.original.is_active
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              onClick: () => move(row.original),
                          },
                          () => 'Catat stok',
                      )
                    : null,
                props.can.manage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              onClick: () => edit(row.original),
                          },
                          () => 'Ubah',
                      )
                    : null,
                h(
                    Button,
                    {
                        variant: 'outline',
                        size: 'sm',
                        onClick: () => filter(row.original.id),
                    },
                    () => 'Riwayat',
                ),
            ]),
        meta: { align: 'right' },
    },
];
</script>

<template>
    <Head title="Inventaris" />
    <div class="flex flex-col gap-6 p-4 lg:p-6">
        <PageHeader
            title="Inventaris"
            description="Pantau barang klub, kondisi, dan setiap perubahan stok."
        >
            <Button v-if="can.manage" class="bg-brand-gradient" @click="edit()"
                >Tambah barang</Button
            >
        </PageHeader>
        <div class="grid gap-3 sm:grid-cols-3">
            <KpiCard label="Jenis barang aktif" :value="summary.active" />
            <KpiCard
                label="Perlu diisi kembali"
                :value="summary.low"
                :tone="summary.low ? 'negative' : 'positive'"
            />
            <KpiCard label="Jenis barang rusak" :value="summary.damaged" />
        </div>
        <section class="rounded-xl border bg-card p-4">
            <form class="mb-4 flex flex-wrap gap-3" @submit.prevent="filter()">
                <Input
                    v-model="search"
                    class="max-w-sm"
                    aria-label="Cari inventaris"
                    placeholder="Cari nama, kategori, atau lokasi…"
                />
                <select
                    v-model="status"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                    aria-label="Filter stok"
                    @change="filter()"
                >
                    <option value="all">Semua barang</option>
                    <option value="low">Stok rendah</option>
                    <option value="damaged">Ada yang rusak</option>
                    <option value="inactive">Nonaktif</option>
                </select>
                <Button variant="outline" type="submit">Cari</Button>
            </form>
            <DataTable
                :columns="columns"
                :data="items.data"
                empty-text="Belum ada barang yang sesuai. Tambahkan bola, raket, perlengkapan latihan, atau barang lainnya."
            />
            <PaginationBar :paginator="items" />
        </section>
        <section class="rounded-xl border bg-card p-4">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="font-bold">
                    Riwayat {{ historyItem?.name ?? 'semua barang' }}
                </h2>
                <Button
                    v-if="historyItem"
                    size="sm"
                    variant="outline"
                    @click="filter(null)"
                    >Semua barang</Button
                >
            </div>
            <p class="mb-4 text-sm text-muted-foreground">
                Saldo menunjukkan urutan pencatatan. Setiap koreksi dicatat
                sebagai pergerakan baru.
            </p>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b text-muted-foreground">
                            <th class="p-2">Tanggal</th>
                            <th class="p-2">Barang / perubahan</th>
                            <th class="p-2">Jumlah</th>
                            <th class="p-2">Saldo tersedia / rusak</th>
                            <th class="p-2">Keterangan / petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="entry in movements.data"
                            :key="entry.id"
                            class="border-b last:border-0"
                        >
                            <td class="p-2 whitespace-nowrap">
                                {{ formatDate(entry.date.slice(0, 10)) }}
                            </td>
                            <td class="p-2">
                                {{ entry.item.name }}
                                <div class="text-xs text-muted-foreground">
                                    {{ kinds[entry.kind] }}
                                </div>
                            </td>
                            <td class="p-2">
                                {{ entry.quantity }} {{ entry.item.unit }}
                            </td>
                            <td class="p-2">
                                {{ entry.available_after }} /
                                {{ entry.damaged_after }}
                            </td>
                            <td class="p-2">
                                {{ entry.notes }}
                                <div class="text-xs text-muted-foreground">
                                    {{ entry.creator?.name ?? '—' }}
                                </div>
                            </td>
                        </tr>
                        <tr v-if="!movements.data.length">
                            <td
                                colspan="5"
                                class="p-6 text-center text-muted-foreground"
                            >
                                Belum ada pergerakan stok.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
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
    <Dialog
        :open="!!moving"
        @update:open="
            (value) => {
                if (!value) moving = null;
            }
        "
        ><DialogContent
            ><DialogHeader
                ><DialogTitle
                    >Catat stok · {{ moving?.name }}</DialogTitle
                ></DialogHeader
            >
            <p class="text-sm text-muted-foreground">
                Tersedia {{ moving?.available_quantity }} · Rusak
                {{ moving?.damaged_quantity }} {{ moving?.unit }}
            </p>
            <form class="grid gap-4" @submit.prevent="saveStock">
                <div class="grid gap-1.5">
                    <Label for="stock-kind">Jenis pergerakan</Label
                    ><select
                        id="stock-kind"
                        v-model="stock.kind"
                        class="h-9 rounded-md border bg-background px-3 text-sm"
                    >
                        <option
                            v-for="(label, key) in kinds"
                            :key="key"
                            :value="key"
                        >
                            {{ label }}
                        </option></select
                    ><InputError :message="stock.errors.kind" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="stock-qty"
                            >Jumlah ({{ moving?.unit }})</Label
                        ><Input
                            id="stock-qty"
                            v-model.number="stock.quantity"
                            type="number"
                            min="1"
                            max="1000000"
                            required
                        /><InputError :message="stock.errors.quantity" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="stock-date">Tanggal</Label
                        ><Input
                            id="stock-date"
                            v-model="stock.date"
                            type="date"
                            :max="today"
                            required
                        /><InputError :message="stock.errors.date" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="stock-notes">Keterangan</Label
                    ><Textarea
                        id="stock-notes"
                        v-model="stock.notes"
                        placeholder="Contoh: Stok awal / bola habis dipakai / raket retak"
                        required
                    /><InputError :message="stock.errors.notes" />
                </div>
                <Button :disabled="stock.processing" class="bg-brand-gradient"
                    >Catat pergerakan</Button
                >
            </form>
        </DialogContent></Dialog
    >
</template>
