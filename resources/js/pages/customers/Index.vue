<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, reactive, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import TopPlayers from '@/components/app/customers/TopPlayers.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import RecordLink from '@/components/app/RecordLink.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDuration } from '@/lib/format';
import { destroy, index, show, store, update } from '@/routes/customers';
import type { Paginated } from '@/types';
import type {
    CoachUsage,
    CustomerActivity,
    TopPlayer,
} from '@/types/customer-activity';

type Row = CustomerActivity & {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    notes: string | null;
    reservations_count: number;
    no_show_count: number;
    total_spent: number;
    last_booking: string | null;
    is_member: boolean;
    favorite_coach: CoachUsage | null;
};
type Sort = 'name' | 'visits' | 'play_minutes' | 'last_visit';
type Range = 'all' | '30' | '90' | '365';

const props = defineProps<{
    customers: Paginated<Row>;
    filters: {
        q: string | null;
        sort: Sort;
        range: Range;
        members: boolean;
    };
    topPlayers: TopPlayer[];
    canManage: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pelanggan', href: index() }] },
});

const filter = reactive({ ...props.filters, q: props.filters.q ?? '' });

function search(): void {
    router.get(
        index().url,
        {
            ...(filter.q ? { q: filter.q } : {}),
            ...(filter.sort !== 'name' ? { sort: filter.sort } : {}),
            ...(filter.range !== 'all' ? { range: filter.range } : {}),
            ...(filter.members ? { members: 1 } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const sorts: { value: Sort; label: string }[] = [
    { value: 'name', label: 'Nama A–Z' },
    { value: 'visits', label: 'Paling sering datang' },
    { value: 'play_minutes', label: 'Paling lama main' },
    { value: 'last_visit', label: 'Terakhir datang' },
];
const ranges: { value: Range; label: string }[] = [
    { value: 'all', label: 'Sepanjang waktu' },
    { value: '30', label: '30 hari terakhir' },
    { value: '90', label: '90 hari terakhir' },
    { value: '365', label: '1 tahun terakhir' },
];
const selectClass = 'h-9 rounded-md border border-input bg-card px-3 text-sm';

// ---------- Form ----------
const open = ref(false);
const editing = ref<Row | null>(null);
const form = useForm({ name: '', phone: '', email: '', notes: '' });

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    form.name = row?.name ?? '';
    form.phone = row?.phone ?? '';
    form.email = row?.email ?? '';
    form.notes = row?.notes ?? '';
    open.value = true;
}

function submit(): void {
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };

    if (editing.value) {
        form.put(update(editing.value.id).url, opts);
    } else {
        form.post(store().url, opts);
    }
}

const deleting = ref<Row | null>(null);
const deleteError = ref<string | null>(null);

function confirmDelete(): void {
    if (!deleting.value) {
        return;
    }

    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onError: (e) => (deleteError.value = e.customer ?? null),
        onFinish: () => (deleting.value = null),
    });
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Nama',
        cell: ({ row }) =>
            h('div', { class: 'flex flex-wrap items-center gap-1.5' }, [
                h(
                    RecordLink,
                    { href: show(row.original.id).url },
                    () => row.original.name,
                ),
                row.original.is_member
                    ? h(StatusBadge, { label: 'Member', color: 'success' })
                    : null,
            ]),
    },
    { header: 'No. HP', cell: ({ row }) => row.original.phone ?? '-' },
    {
        header: 'Datang',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                `${row.original.visits} kali`,
            ),
        meta: { align: 'right' },
    },
    {
        header: 'Lama main',
        cell: ({ row }) =>
            h('div', { class: 'whitespace-nowrap' }, [
                h('p', formatDuration(row.original.play_minutes)),
                row.original.visits
                    ? h(
                          'p',
                          { class: 'text-xs text-muted-foreground' },
                          `rata-rata ${formatDuration(row.original.average_minutes)}`,
                      )
                    : null,
            ]),
        meta: { align: 'right' },
    },
    {
        header: 'Coach tersering',
        cell: ({ row }) =>
            row.original.favorite_coach
                ? `${row.original.favorite_coach.name} (${row.original.favorite_coach.count}x)`
                : '—',
    },
    {
        header: 'Terakhir datang',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                formatDate(row.original.last_visit),
            ),
    },
    {
        header: 'Tidak hadir',
        cell: ({ row }) => row.original.no_show_count,
        meta: { align: 'right' },
    },
    {
        header: 'Total belanja',
        cell: ({ row }) => h(MoneyText, { value: row.original.total_spent }),
        meta: { align: 'right' },
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) =>
            props.canManage
                ? h('div', { class: 'flex justify-end gap-1' }, [
                      h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Ubah',
                              onClick: () => openForm(row.original),
                          },
                          () => h(Pencil),
                      ),
                      h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Hapus',
                              disabled: row.original.reservations_count > 0,
                              onClick: () => (deleting.value = row.original),
                          },
                          () => h(Trash2, { class: 'text-destructive' }),
                      ),
                  ])
                : null,
    },
];
</script>

<template>
    <Head title="Member & Komunitas" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Member & Komunitas"
            description="Data pelanggan personal — otomatis tersimpan saat booking dengan no. HP."
        >
            <Button
                v-if="canManage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Tambah pelanggan
            </Button> </PageHeader
        ><CustomerMembershipTabs active="customers" />

        <TopPlayers
            :rows="topPlayers"
            :range-label="ranges.find((r) => r.value === filters.range)?.label"
        />

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <form
                class="mb-4 flex flex-wrap items-center gap-2"
                @submit.prevent="search"
            >
                <Input
                    v-model="filter.q"
                    placeholder="Cari nama / no. HP…"
                    class="h-9 max-w-xs"
                />
                <Button type="submit" variant="outline">Cari</Button>
                <select
                    v-model="filter.sort"
                    :class="selectClass"
                    aria-label="Urutkan"
                    @change="search"
                >
                    <option v-for="s in sorts" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
                <select
                    v-model="filter.range"
                    :class="selectClass"
                    aria-label="Rentang kunjungan"
                    @change="search"
                >
                    <option v-for="r in ranges" :key="r.value" :value="r.value">
                        {{ r.label }}
                    </option>
                </select>
                <label class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="filter.members"
                        type="checkbox"
                        @change="search"
                    />
                    Member aktif saja</label
                >
            </form>
            <p v-if="deleteError" class="mb-3 text-sm text-destructive">
                {{ deleteError }}
            </p>
            <DataTable
                :row-action="(row) => router.visit(show(row.id).url)"
                :columns="columns"
                :data="customers.data"
                empty-text="Belum ada pelanggan."
            />
            <PaginationBar :paginator="customers" />
            <p class="mt-3 text-xs text-muted-foreground">
                Datang dihitung per tanggal: beberapa booking sehari tetap satu
                kali. Booking batal, belum mulai, atau tidak hadir tidak
                dihitung. Kolom Datang, Lama main, Coach tersering, dan Terakhir
                datang mengikuti rentang yang dipilih. Tidak hadir dan Total
                belanja selalu sepanjang waktu.
            </p>
        </section>

        <Dialog v-model:open="open">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah pelanggan' : 'Tambah pelanggan'
                    }}</DialogTitle>
                </DialogHeader>
                <form
                    id="customer-form"
                    class="grid gap-3"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5">
                        <Label for="c_name">Nama</Label>
                        <Input id="c_name" v-model="form.name" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_phone">No. HP / WA</Label>
                        <Input
                            id="c_phone"
                            v-model="form.phone"
                            inputmode="tel"
                            placeholder="08xx"
                        />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_email">Email</Label>
                        <Input id="c_email" v-model="form.email" type="email" />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="c_notes">Catatan</Label>
                        <Textarea id="c_notes" v-model="form.notes" rows="2" />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="customer-form"
                        :disabled="form.processing"
                        >Simpan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus ${deleting?.name}?`"
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
