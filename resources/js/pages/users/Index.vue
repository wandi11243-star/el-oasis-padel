<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Power } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, ref } from 'vue';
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
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import type { BadgeColor, Paginated } from '@/types';
import { formatDateTime } from '@/lib/format';
import { index, store, toggleActive, update } from '@/routes/users';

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
};

const props = defineProps<{
    users: Paginated<Row>;
    filters: { q?: string };
    roles: { value: string; label: string }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kelola User', href: index() }] },
});

const q = ref(props.filters.q ?? '');
const search = () =>
    router.get(index().url, q.value ? { q: q.value } : {}, {
        preserveState: true,
        replace: true,
    });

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

const roleColors: Record<string, BadgeColor> = {
    owner: 'warning',
    manager: 'info',
    cashier: 'success',
    investor: 'muted',
    coach: 'danger',
    student: 'info',
};
function roleColor(role: string | null): BadgeColor {
    return role ? (roleColors[role] ?? 'info') : 'muted';
}

const relativeTime = new Intl.RelativeTimeFormat('id-ID', { numeric: 'auto' });
function lastLogin(value: string | null): string {
    if (!value) return 'Belum pernah masuk';
    const minutes = Math.max(
        0,
        Math.floor((Date.now() - Date.parse(value)) / 60000),
    );
    if (minutes < 1) return 'Baru saja';
    if (minutes < 60) return relativeTime.format(-minutes, 'minute');
    if (minutes < 1440)
        return relativeTime.format(-Math.floor(minutes / 60), 'hour');
    if (minutes < 10080)
        return relativeTime.format(-Math.floor(minutes / 1440), 'day');
    return formatDateTime(value);
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Nama',
        cell: ({ row }) =>
            h('div', { class: 'flex items-center gap-3' }, [
                h(AvatarInitials, { name: row.original.name }),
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
            ]),
    },
    { header: 'No. HP', cell: ({ row }) => row.original.phone ?? '-' },
    {
        header: 'Peran',
        cell: ({ row }) =>
            h(StatusBadge, {
                label: row.original.role_label ?? 'Tanpa peran',
                color: roleColor(row.original.role),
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
        cell: ({ row }) =>
            h(
                'span',
                { title: formatDateTime(row.original.last_login_at) },
                lastLogin(row.original.last_login_at),
            ),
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
            description="Akun login per orang. User nonaktif tidak bisa masuk."
        >
            <Button class="bg-brand-gradient" @click="openForm()">
                <Plus /> Tambah user
            </Button>
        </PageHeader>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <form class="mb-4 flex gap-2" @submit.prevent="search">
                <Input
                    v-model="q"
                    placeholder="Cari nama / email…"
                    class="h-9 max-w-xs"
                />
                <Button type="submit" variant="outline">Cari</Button>
            </form>
            <p v-if="toggleError" class="mb-3 text-sm text-destructive">
                {{ toggleError }}
            </p>
            <div class="hidden md:block">
                <DataTable :columns="columns" :data="users.data" />
            </div>
            <div class="grid gap-3 md:hidden">
                <p
                    v-if="!users.data.length"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada user yang cocok.
                </p>
                <article
                    v-for="user in users.data"
                    :key="user.id"
                    class="rounded-lg border p-3"
                >
                    <div class="flex items-start gap-3">
                        <AvatarInitials :name="user.name" />
                        <div class="min-w-0">
                            <h2 class="font-semibold break-words">
                                {{ user.name
                                }}<span
                                    v-if="user.is_self"
                                    class="text-xs text-muted-foreground"
                                >
                                    (Anda)</span
                                >
                            </h2>
                            <p
                                class="text-sm break-words text-muted-foreground"
                            >
                                {{ user.email }}
                            </p>
                            <p
                                v-if="user.phone"
                                class="text-sm text-muted-foreground"
                            >
                                {{ user.phone }}
                            </p>
                        </div>
                    </div>
                    <div class="my-3 flex flex-wrap gap-2">
                        <StatusBadge
                            :label="user.role_label ?? 'Tanpa peran'"
                            :color="roleColor(user.role)"
                        /><StatusBadge
                            :label="user.is_active ? 'Aktif' : 'Nonaktif'"
                            :color="user.is_active ? 'success' : 'danger'"
                        />
                    </div>
                    <p
                        class="mb-3 text-sm text-muted-foreground"
                        :title="formatDateTime(user.last_login_at)"
                    >
                        Login terakhir · {{ lastLogin(user.last_login_at) }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="openForm(user)"
                            ><Pencil /> Ubah</Button
                        >
                        <Button
                            v-if="!user.is_self"
                            variant="outline"
                            size="sm"
                            @click="toggle(user)"
                            ><Power />
                            {{
                                user.is_active ? 'Nonaktifkan' : 'Aktifkan'
                            }}</Button
                        >
                    </div>
                </article>
            </div>
            <PaginationBar :paginator="users" />
        </section>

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
