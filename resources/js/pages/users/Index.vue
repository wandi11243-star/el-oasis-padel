<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Power, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTime } from '@/lib/format';
import { index as employeesIndex } from '@/routes/employees';
import { destroy, index, store, toggleActive, update } from '@/routes/users';
import type { Paginated } from '@/types';

type Row = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    role: string | null;
    role_label: string | null;
    last_login_at: string | null;
    is_self: boolean;
    employee: string | null;
};

const props = defineProps<{
    users: Paginated<Row>;
    filters: { q?: string; show: 'others' | 'employees' | 'all' };
    roles: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kelola User', href: index() }] },
});

const q = ref(props.filters.q ?? '');
const show = ref(props.filters.show);
const search = () =>
    router.get(
        index().url,
        {
            ...(q.value ? { q: q.value } : {}),
            ...(show.value !== 'others' ? { show: show.value } : {}),
        },
        { preserveState: true, replace: true },
    );
const SHOW_OPTIONS = [
    { value: 'others', label: 'Akun non-karyawan' },
    { value: 'employees', label: 'Akun karyawan' },
    { value: 'all', label: 'Semua akun' },
] as const;

const open = ref(false);
const editing = ref<Row | null>(null);
const form = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'cashier',
    password: '',
});

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    form.name = row?.name ?? '';
    form.email = row?.email ?? '';
    form.phone = row?.phone ?? '';
    form.role = row?.role ?? 'cashier';
    form.password = '';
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

const toggleError = ref<string | null>(null);

function toggle(row: Row): void {
    router.post(
        toggleActive(row.id).url,
        {},
        {
            preserveScroll: true,
            onError: (e) => (toggleError.value = e.user ?? e.role ?? null),
            onSuccess: () => (toggleError.value = null),
        },
    );
}

// BR-129: hapus akun permanen dengan konfirmasi.
const deleting = ref<Row | null>(null);
const deletingBusy = ref(false);
function remove(): void {
    if (!deleting.value) return;
    deletingBusy.value = true;
    router.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onError: (e) => (toggleError.value = e.user ?? e.role ?? null),
        onSuccess: () => (toggleError.value = null),
        onFinish: () => {
            deletingBusy.value = false;
            deleting.value = null;
        },
    });
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Nama',
        cell: ({ row }) =>
            h('div', [
                h('b', row.original.name),
                row.original.is_self
                    ? h(
                          'span',
                          { class: 'ml-2 text-xs text-muted-foreground' },
                          '(Anda)',
                      )
                    : null,
                h(
                    'div',
                    { class: 'text-xs text-muted-foreground' },
                    row.original.email,
                ),
            ]),
    },
    { header: 'No. HP', cell: ({ row }) => row.original.phone ?? '-' },
    {
        header: 'Karyawan',
        cell: ({ row }) =>
            row.original.employee
                ? h(StatusBadge, {
                      label: row.original.employee,
                      color: 'info',
                  })
                : h('span', { class: 'text-muted-foreground' }, '-'),
    },
    {
        header: 'Peran',
        cell: ({ row }) =>
            h(StatusBadge, {
                label: row.original.role_label ?? 'Tanpa peran',
                color: row.original.role ? 'info' : 'muted',
            }),
    },
    {
        header: 'Status',
        cell: ({ row }) =>
            h(StatusBadge, {
                label: row.original.is_active ? 'Aktif' : 'Nonaktif',
                color: row.original.is_active ? 'success' : 'danger',
            }),
    },
    {
        header: 'Login terakhir',
        cell: ({ row }) => formatDateTime(row.original.last_login_at),
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) =>
            h('div', { class: 'flex justify-end gap-1' }, [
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
                row.original.is_self
                    ? null
                    : h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': row.original.is_active
                                  ? 'Nonaktifkan'
                                  : 'Aktifkan',
                              title: row.original.is_active
                                  ? 'Nonaktifkan'
                                  : 'Aktifkan',
                              onClick: () => toggle(row.original),
                          },
                          () =>
                              h(Power, {
                                  class: row.original.is_active
                                      ? 'text-destructive'
                                      : 'text-success',
                              }),
                      ),
                row.original.is_self
                    ? null
                    : h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': `Hapus akun ${row.original.name}`,
                              title: 'Hapus akun',
                              onClick: () => (deleting.value = row.original),
                          },
                          () => h(Trash2, { class: 'text-destructive' }),
                      ),
            ]),
    },
];

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head title="Kelola User" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Kelola User"
            description="Akun login untuk Owner, Investor, Coach, murid Academy, dan akun lain yang bukan karyawan. User nonaktif tidak bisa masuk."
        >
            <Button class="bg-brand-gradient" @click="openForm()">
                <Plus /> Tambah user
            </Button>
        </PageHeader>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <form class="mb-4 flex flex-wrap gap-2" @submit.prevent="search">
                <select
                    v-model="show"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    aria-label="Tampilkan akun"
                    @change="search"
                >
                    <option
                        v-for="o in SHOW_OPTIONS"
                        :key="o.value"
                        :value="o.value"
                    >
                        {{ o.label }}
                    </option>
                </select>
                <Input
                    v-model="q"
                    placeholder="Cari nama / email…"
                    class="h-9 max-w-xs"
                />
                <Button type="submit" variant="outline">Cari</Button>
            </form>
            <div
                v-if="show === 'others'"
                class="mb-3 flex flex-wrap items-center gap-2 text-sm text-muted-foreground"
            >
                <span
                    >Akun karyawan (kasir, staf, dan lainnya) dikelola bersama
                    data karyawannya.</span
                >
                <Button as-child variant="outline" size="sm">
                    <Link :href="employeesIndex()">Buka Karyawan & Akun</Link>
                </Button>
            </div>
            <p v-if="toggleError" class="mb-3 text-sm text-destructive">
                {{ toggleError }}
            </p>
            <DataTable :columns="columns" :data="users.data" />
            <PaginationBar :paginator="users" />
        </section>

        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus akun ${deleting?.name}?`"
            :description="
                deleting?.employee
                    ? `Akun ini tertaut ke karyawan ${deleting.employee}; tautannya dilepas dan karyawan itu tidak bisa absen sampai diberi akun lagi. Data yang pernah dibuat akun ini tetap ada, tetapi nama pembuatnya menjadi kosong. Tidak bisa dibatalkan.`
                    : 'Akun dihapus permanen dan tidak bisa login lagi. Data yang pernah dibuat akun ini tetap ada, tetapi nama pembuatnya menjadi kosong. Bila hanya ingin menghentikan akses, pakai Nonaktifkan. Tidak bisa dibatalkan.'
            "
            confirm-text="Hapus akun"
            destructive
            :processing="deletingBusy"
            @update:open="(v) => !v && !deletingBusy && (deleting = null)"
            @confirm="remove"
        />

        <Dialog v-model:open="open">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? `Ubah ${editing.name}` : 'Tambah user'
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            editing
                                ? 'Kosongkan password bila tidak ingin mengganti.'
                                : 'Berikan email & password awal ke pemilik akun.'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <form
                    id="user-form"
                    class="grid gap-3"
                    @submit.prevent="submit"
                >
                    <div class="grid gap-1.5">
                        <Label for="u_name">Nama</Label>
                        <Input id="u_name" v-model="form.name" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="u_email">Email</Label>
                        <Input id="u_email" v-model="form.email" type="email" />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="u_phone">No. HP</Label>
                        <Input
                            id="u_phone"
                            v-model="form.phone"
                            inputmode="tel"
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="u_role">Peran</Label>
                        <select
                            id="u_role"
                            v-model="form.role"
                            :class="selectClass"
                            :disabled="editing?.is_self"
                        >
                            <option
                                v-for="r in roles"
                                :key="r.value"
                                :value="r.value"
                            >
                                {{ r.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.role" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="u_password">{{
                            editing
                                ? 'Password baru (opsional)'
                                : 'Password awal'
                        }}</Label>
                        <PasswordInput
                            id="u_password"
                            v-model="form.password"
                            autocomplete="new-password"
                        />
                        <InputError :message="form.errors.password" />
                    </div>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="user-form"
                        :disabled="form.processing"
                        >Simpan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
