<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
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
import { formatDate } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/customers';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    notes: string | null;
    reservations_count: number;
    no_show_count: number;
    total_spent: number;
    last_booking: string | null;
};

const props = defineProps<{
    customers: Paginated<Row>;
    filters: { q?: string };
    canManage: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Pelanggan', href: index() }] },
});

const q = ref(props.filters.q ?? '');

function search(): void {
    router.get(index().url, q.value ? { q: q.value } : {}, {
        preserveState: true,
        replace: true,
    });
}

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
        cell: ({ row }) => h('b', row.original.name),
    },
    { header: 'No. HP', cell: ({ row }) => row.original.phone ?? '-' },
    {
        header: 'Booking',
        cell: ({ row }) => row.original.reservations_count,
        meta: { align: 'right' },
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
        header: 'Booking terakhir',
        cell: ({ row }) => formatDate(row.original.last_booking),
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
                              variant: 'ghost',
                              size: 'icon-sm',
                              'aria-label': 'Ubah',
                              onClick: () => openForm(row.original),
                          },
                          () => h(Pencil),
                      ),
                      h(
                          Button,
                          {
                              variant: 'ghost',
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
    <Head title="Pelanggan & Member" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Pelanggan"
            description="Data pemesan — otomatis tersimpan saat booking dengan no. HP."
        >
            <Button
                v-if="canManage"
                class="bg-brand-gradient"
                @click="openForm()"
            >
                <Plus /> Tambah pelanggan
            </Button> </PageHeader
        ><CustomerMembershipTabs active="customers" />

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <form class="mb-4 flex gap-2" @submit.prevent="search">
                <Input
                    v-model="q"
                    placeholder="Cari nama / no. HP…"
                    class="h-9 max-w-xs"
                />
                <Button type="submit" variant="outline">Cari</Button>
            </form>
            <p v-if="deleteError" class="mb-3 text-sm text-destructive">
                {{ deleteError }}
            </p>
            <DataTable
                :columns="columns"
                :data="customers.data"
                empty-text="Belum ada pelanggan."
            />
            <PaginationBar :paginator="customers" />
            <p class="mt-3 text-xs text-muted-foreground">
                Jumlah tidak hadir hanya menghitung reservasi yang tidak batal
                dan tidak dihapus.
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
