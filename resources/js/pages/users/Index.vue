<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    ChevronDown,
    KeyRound,
    Pencil,
    Plus,
    Power,
    RotateCcw,
    Search,
    Trash2,
} from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref, watch } from 'vue';
import AvatarInitials from '@/components/app/AvatarInitials.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { formatDateTime } from '@/lib/format';
import {
    defaultPassword as defaultPasswordRoute,
    destroy,
    index,
    resetPassword,
    store,
    toggleActive,
    update,
} from '@/routes/users';
import type { Paginated } from '@/types';

/** Kelola User (BR-130): satu daftar akun; peran = titik awal, modul dicentang per orang. */
type Row = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone: string | null;
    must_change_password: boolean;
    is_active: boolean;
    role: string | null;
    role_label: string | null;
    is_owner: boolean;
    permissions: string[];
    academy_label: string | null;
    academy_student: { id: number; name: string } | null;
    academy_classes: string[];
    custom: boolean;
    last_login_at: string | null;
    is_self: boolean;
    employee: string | null;
};
type RoleOption = {
    value: string;
    label: string;
    description: string | null;
    permissions: string[];
};
type Group = {
    key: string;
    label: string;
    permissions: { name: string; label: string }[];
};
type Status = 'active' | 'inactive' | 'all';
type Kind = 'all' | 'employees' | 'others' | 'academy';
type AcademyPreset = {
    key: string;
    label: string;
    hint: string;
    permissions: string[];
};
type AcademyStudentOption = {
    id: number;
    name: string;
    user_id: number | null;
};

const props = defineProps<{
    users: Paginated<Row>;
    filters: { q: string | null; status: Status; type: Kind };
    counts: { active: number; inactive: number; all: number };
    roles: RoleOption[];
    groups: Group[];
    academyPresets: AcademyPreset[];
    academyStudents: AcademyStudentOption[];
    defaultPassword: string | null;
    passwordRules: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Kelola User', href: index() }] },
});

// ---------- Daftar ----------
const q = ref(props.filters.q ?? '');
const status = ref<Status>(props.filters.status);
const kind = ref<Kind>(props.filters.type);

function search(): void {
    router.get(
        index().url,
        {
            ...(q.value ? { q: q.value } : {}),
            ...(status.value !== 'active' ? { status: status.value } : {}),
            ...(kind.value !== 'all' ? { type: kind.value } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
function setStatus(s: Status): void {
    status.value = s;
    search();
}

const STATUS_TABS = computed(() => [
    { value: 'active' as Status, label: 'Aktif', n: props.counts.active },
    {
        value: 'inactive' as Status,
        label: 'Nonaktif',
        n: props.counts.inactive,
    },
    { value: 'all' as Status, label: 'Semua', n: props.counts.all },
]);
const KINDS = [
    { value: 'all', label: 'Semua akun' },
    { value: 'employees', label: 'Akun karyawan' },
    { value: 'others', label: 'Bukan karyawan' },
    { value: 'academy', label: 'Akun Academy' },
] as const;

/** Modul (grup) yang bisa dibuka akun ini, urut katalog. */
function modulesOf(perms: string[]): string[] {
    const set = new Set(perms);
    return props.groups
        .filter((g) => g.permissions.some((p) => set.has(p.name)))
        .map((g) => g.label);
}

const NOT_TEAM = ['attendance.self', 'academy.access', 'academy.portal'];
/** Situs yang bisa dibuka: Team, HRIS (absen), Academy. */
function portalsOf(perms: string[]): string[] {
    const out: string[] = [];
    if (perms.some((p) => !NOT_TEAM.includes(p))) out.push('Team');
    if (perms.includes('attendance.self')) out.push('Absen HRIS');
    if (perms.includes('academy.access')) out.push('Academy');
    return out;
}

const actionError = ref<string | null>(null);

function toggle(row: Row): void {
    router.post(
        toggleActive(row.id).url,
        {},
        {
            preserveScroll: true,
            onError: (e) => (actionError.value = e.user ?? e.role ?? null),
            onSuccess: () => (actionError.value = null),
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
        onError: (e) => (actionError.value = e.user ?? e.role ?? null),
        onSuccess: () => (actionError.value = null),
        onFinish: () => {
            deletingBusy.value = false;
            deleting.value = null;
        },
    });
}

// BR-131: reset ke password default (wajib diganti saat login).
const resetting = ref<Row | null>(null);
const resettingBusy = ref(false);
function doReset(): void {
    if (!resetting.value) return;
    resettingBusy.value = true;
    router.post(
        resetPassword(resetting.value.id).url,
        {},
        {
            preserveScroll: true,
            onError: (e) => (actionError.value = e.user ?? null),
            onSuccess: () => (actionError.value = null),
            onFinish: () => {
                resettingBusy.value = false;
                resetting.value = null;
            },
        },
    );
}

const defaultForm = useForm({ default_password: props.defaultPassword ?? '' });
const editingDefault = ref(!props.defaultPassword);
const showDefault = ref(false);
function saveDefault(): void {
    defaultForm.put(defaultPasswordRoute().url, {
        preserveScroll: true,
        onSuccess: () => (editingDefault.value = false),
    });
}

// ---------- Editor ----------
const open = ref(false);
const editing = ref<Row | null>(null);
const DEFAULT_ROLE = 'cashier';
const form = useForm({
    name: '',
    username: '',
    email: '',
    phone: '',
    role: DEFAULT_ROLE,
    password: '',
    permissions: [] as string[],
    academy_student_id: null as number | null,
});
const expanded = ref<Set<string>>(new Set());
const saveErrors = computed(() =>
    [...new Set(Object.values(form.errors))].filter(Boolean),
);

const roleOf = (name: string): RoleOption | undefined =>
    props.roles.find((r) => r.value === name);
const rolePerms = computed(() => new Set(roleOf(form.role)?.permissions ?? []));
const isOwnerRole = computed(() => form.role === 'owner');
const locked = computed(() => isOwnerRole.value || !!editing.value?.is_self);

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    form.name = row?.name ?? '';
    form.username = row?.username ?? '';
    usernameTouched.value = !!row;
    form.email = row?.email ?? '';
    form.phone = row?.phone ?? '';
    form.role = row?.role ?? DEFAULT_ROLE;
    form.password = '';
    form.permissions = row
        ? [...row.permissions]
        : [...(roleOf(DEFAULT_ROLE)?.permissions ?? [])];
    form.academy_student_id = row?.academy_student?.id ?? null;
    expanded.value = new Set();
    open.value = true;
}

// Usulan username dari nama untuk akun baru, sampai admin mengetiknya sendiri.
const usernameTouched = ref(false);
const suggestUsername = (name: string): string =>
    name
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .split(/\s+/)[0]
        ?.replace(/[^a-z0-9._-]/g, '')
        .slice(0, 50) ?? '';
watch(
    () => form.name,
    (name) => {
        if (!usernameTouched.value) form.username = suggestUsername(name);
    },
);

/** Ganti peran = mulai lagi dari modul bawaan peran itu. */
function changeRole(): void {
    resetToRole();
}
function resetToRole(): void {
    form.permissions = [...(roleOf(form.role)?.permissions ?? [])];
}

const has = (p: string): boolean => form.permissions.includes(p);
function togglePermission(p: string): void {
    form.permissions = has(p)
        ? form.permissions.filter((x) => x !== p)
        : [...form.permissions, p];
}
function groupState(g: Group): 'all' | 'some' | 'none' {
    const n = g.permissions.filter((p) => has(p.name)).length;
    return n === 0 ? 'none' : n === g.permissions.length ? 'all' : 'some';
}
function toggleGroup(g: Group): void {
    const names = g.permissions.map((p) => p.name);
    form.permissions =
        groupState(g) === 'all'
            ? form.permissions.filter((p) => !names.includes(p))
            : [...new Set([...form.permissions, ...names])];
}
function toggleExpand(key: string): void {
    const s = new Set(expanded.value);
    if (s.has(key)) s.delete(key);
    else s.add(key);
    expanded.value = s;
}

const extra = computed(() =>
    form.permissions.filter((p) => !rolePerms.value.has(p)),
);
const removed = computed(() =>
    [...rolePerms.value].filter((p) => !form.permissions.includes(p)),
);
const formPortals = computed(() => portalsOf(form.permissions));

// ---------- Academy (BR-132) ----------
const academyGroup = computed(() =>
    props.groups.find((g) => g.key === 'academy'),
);
const academyPerms = computed(
    () => academyGroup.value?.permissions.map((p) => p.name) ?? [],
);
/** Preset mengganti hanya centang grup Academy; grup lain tidak disentuh. */
function applyPreset(preset: AcademyPreset): void {
    form.permissions = [
        ...form.permissions.filter((p) => !academyPerms.value.includes(p)),
        ...preset.permissions,
    ];
    if (!preset.permissions.includes('academy.portal'))
        form.academy_student_id = null;
}
function clearAcademy(): void {
    form.permissions = form.permissions.filter(
        (p) => !academyPerms.value.includes(p),
    );
    form.academy_student_id = null;
}
const hasPortal = computed(
    () => isOwnerRole.value === false && has('academy.portal'),
);
const studentChoices = computed(() =>
    props.academyStudents.filter(
        (s) => s.user_id === null || s.user_id === editing.value?.id,
    ),
);
const academyLabelNow = computed(() => {
    const ps = isOwnerRole.value ? academyPerms.value : form.permissions;
    return (
        props.academyPresets.find(
            (x) =>
                x.permissions.length ===
                    academyPerms.value.filter((n) => ps.includes(n)).length &&
                x.permissions.every((n) => ps.includes(n)),
        )?.label ?? null
    );
});
// Murid baru: nama kosong terisi dari murid yang dipilih.
watch(
    () => form.academy_student_id,
    (id) => {
        if (!id || editing.value || form.name) return;
        form.name =
            props.academyStudents.find((x) => x.id === id)?.name ?? form.name;
    },
);

function submit(): void {
    const opts = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    form.transform((d) => (locked.value ? { ...d, permissions: null } : d));
    if (editing.value) form.put(update(editing.value.id).url, opts);
    else form.post(store().url, opts);
}

// ---------- Tabel ----------
const chip = (text: string, cls = '') =>
    h(
        'span',
        {
            class: `rounded-full border px-2 py-0.5 text-[11px] whitespace-nowrap text-muted-foreground ${cls}`,
        },
        text,
    );

function modulesCell(row: Row) {
    if (row.is_owner) return chip('Semua modul', 'font-semibold');
    const mods = modulesOf(row.permissions);
    if (!mods.length) return h('span', { class: 'text-muted-foreground' }, '—');
    return h('div', { class: 'flex flex-wrap gap-1' }, [
        ...mods.slice(0, 3).map((m) => chip(m)),
        mods.length > 3 ? chip(`+${mods.length - 3}`, 'font-semibold') : null,
    ]);
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Nama',
        cell: ({ row }) =>
            h('div', { class: 'flex items-center gap-3' }, [
                h(AvatarInitials, { name: row.original.name }),
                h('div', { class: 'min-w-0' }, [
                    h('div', { class: 'flex items-center gap-2' }, [
                        h('b', { class: 'truncate' }, row.original.name),
                        row.original.is_self
                            ? h(StatusBadge, { label: 'Anda', color: 'info' })
                            : null,
                    ]),
                    h(
                        'div',
                        { class: 'truncate text-xs text-muted-foreground' },
                        accountLine(row.original),
                    ),
                    row.original.employee
                        ? h(
                              'div',
                              { class: 'text-xs text-muted-foreground' },
                              `Karyawan: ${row.original.employee}`,
                          )
                        : null,
                    studentLine(row.original)
                        ? h(
                              'div',
                              { class: 'text-xs text-muted-foreground' },
                              studentLine(row.original),
                          )
                        : null,
                ]),
            ]),
    },
    {
        header: 'Peran',
        cell: ({ row }) =>
            h('div', { class: 'grid justify-items-start gap-1' }, [
                h(StatusBadge, {
                    label: row.original.role_label ?? 'Tanpa peran',
                    color: row.original.role ? 'info' : 'muted',
                }),
                row.original.academy_label
                    ? h(StatusBadge, {
                          label: row.original.academy_label,
                          color: 'success',
                      })
                    : null,
                row.original.custom
                    ? h(StatusBadge, { label: 'Disesuaikan', color: 'warning' })
                    : null,
            ]),
    },
    {
        header: 'Bisa buka',
        cell: ({ row }) => {
            const p = portalsOf(row.original.permissions);
            return p.length
                ? h(
                      'div',
                      { class: 'flex flex-wrap gap-1' },
                      p.map((x) => chip(x, 'border-primary/30 text-primary')),
                  )
                : h('span', { class: 'text-muted-foreground' }, 'Tidak ada');
        },
    },
    { header: 'Modul', cell: ({ row }) => modulesCell(row.original) },
    {
        header: 'Status',
        cell: ({ row }) =>
            h('div', { class: 'grid justify-items-start gap-0.5' }, [
                h(StatusBadge, {
                    label: row.original.is_active ? 'Aktif' : 'Nonaktif',
                    color: row.original.is_active ? 'success' : 'danger',
                }),
                row.original.must_change_password
                    ? h(StatusBadge, {
                          label: 'Password sementara',
                          color: 'warning',
                      })
                    : null,
                h(
                    'span',
                    { class: 'text-[11px] text-muted-foreground' },
                    row.original.last_login_at
                        ? `Login ${formatDateTime(row.original.last_login_at)}`
                        : 'Belum pernah login',
                ),
            ]),
    },
    { id: 'actions', header: '', cell: ({ row }) => actions(row.original) },
];

const studentLine = (u: Row): string =>
    u.academy_student ? `Murid: ${u.academy_student.name}` : '';

const accountLine = (u: Row): string =>
    `@${u.username}${u.email ? ` · ${u.email}` : ''}`;

function actions(row: Row) {
    return h('div', { class: 'flex justify-end gap-1' }, [
        h(
            Button,
            {
                variant: 'outline',
                size: 'icon-sm',
                'aria-label': `Ubah ${row.name}`,
                title: 'Ubah akun dan modul',
                onClick: () => openForm(row),
            },
            () => h(Pencil),
        ),
        row.is_self
            ? null
            : h(
                  Button,
                  {
                      variant: 'outline',
                      size: 'icon-sm',
                      'aria-label': `${row.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.name}`,
                      title: row.is_active ? 'Nonaktifkan' : 'Aktifkan',
                      onClick: () => toggle(row),
                  },
                  () =>
                      h(Power, {
                          class: row.is_active
                              ? 'text-destructive'
                              : 'text-success',
                      }),
              ),
        row.is_self
            ? null
            : h(
                  Button,
                  {
                      variant: 'outline',
                      size: 'icon-sm',
                      'aria-label': `Reset password ${row.name}`,
                      title: 'Reset ke password default',
                      onClick: () => (resetting.value = row),
                  },
                  () => h(KeyRound),
              ),
        row.is_self
            ? null
            : h(
                  Button,
                  {
                      variant: 'outline',
                      size: 'icon-sm',
                      'aria-label': `Hapus akun ${row.name}`,
                      title: 'Hapus akun',
                      onClick: () => (deleting.value = row),
                  },
                  () => h(Trash2, { class: 'text-destructive' }),
              ),
    ]);
}

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head title="Kelola User" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Kelola User"
            description="Semua akun login, termasuk akun karyawan. Peran adalah titik awal; centang modul untuk menambah atau mencabut akses per orang."
        >
            <Button class="bg-brand-gradient" @click="openForm()">
                <Plus /> Tambah user
            </Button>
        </PageHeader>

        <section
            class="flex flex-wrap items-center gap-3 rounded-xl bg-card p-4 shadow-sm md:p-5"
            aria-labelledby="default-password-title"
        >
            <KeyRound class="size-5 text-muted-foreground" />
            <div class="min-w-48 flex-1">
                <h2 id="default-password-title" class="text-sm font-bold">
                    Password default akun baru
                </h2>
                <p class="text-xs text-muted-foreground">
                    Dipakai saat membuat akun tanpa password dan saat reset
                    password. Pemilik akun wajib menggantinya saat login
                    pertama.
                </p>
            </div>
            <template v-if="!editingDefault">
                <code class="rounded-md bg-muted px-2 py-1 text-sm">{{
                    showDefault ? defaultPassword : '••••••••'
                }}</code>
                <Button
                    variant="ghost"
                    size="sm"
                    @click="showDefault = !showDefault"
                    >{{ showDefault ? 'Sembunyikan' : 'Lihat' }}</Button
                >
                <Button
                    variant="outline"
                    size="sm"
                    @click="editingDefault = true"
                    >Ubah</Button
                >
            </template>
            <form
                v-else
                class="flex w-full flex-wrap items-start gap-2 sm:w-auto"
                @submit.prevent="saveDefault"
            >
                <div class="grid flex-1 gap-1 sm:w-64">
                    <PasswordInput
                        v-model="defaultForm.default_password"
                        aria-label="Password default"
                        autocomplete="off"
                        placeholder="Minimal 8 karakter"
                        :passwordrules="passwordRules"
                    />
                    <InputError
                        :message="defaultForm.errors.default_password"
                    />
                </div>
                <Button
                    type="submit"
                    class="bg-brand-gradient"
                    :disabled="defaultForm.processing"
                    >Simpan</Button
                >
                <Button
                    v-if="defaultPassword"
                    type="button"
                    variant="outline"
                    @click="editingDefault = false"
                    >Batal</Button
                >
            </form>
        </section>

        <section
            class="grid grid-cols-[minmax(0,1fr)] gap-4 rounded-xl bg-card p-4 shadow-sm md:p-5"
        >
            <div class="flex flex-wrap items-center gap-2">
                <form class="relative w-full sm:w-72" @submit.prevent="search">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="q"
                        type="search"
                        placeholder="Cari nama, username, email"
                        class="h-9 pl-8"
                        aria-label="Cari akun"
                        @search="search"
                    />
                </form>
                <div
                    class="inline-flex rounded-lg bg-muted p-0.5"
                    role="tablist"
                    aria-label="Status akun"
                >
                    <button
                        v-for="t in STATUS_TABS"
                        :key="t.value"
                        type="button"
                        role="tab"
                        :aria-selected="status === t.value"
                        class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                        :class="
                            status === t.value
                                ? 'bg-background text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="setStatus(t.value)"
                    >
                        {{ t.label }} · {{ t.n }}
                    </button>
                </div>
                <select
                    v-model="kind"
                    :class="selectClass"
                    aria-label="Jenis akun"
                    @change="search"
                >
                    <option v-for="o in KINDS" :key="o.value" :value="o.value">
                        {{ o.label }}
                    </option>
                </select>
            </div>

            <p v-if="actionError" class="text-sm text-destructive">
                {{ actionError }}
            </p>

            <EmptyState
                v-if="!users.data.length"
                title="Tidak ada akun yang cocok"
                :description="
                    q
                        ? `Tidak ada akun yang cocok dengan “${q}”. Coba filter Semua.`
                        : 'Belum ada akun di filter ini.'
                "
            />
            <template v-else>
                <div class="hidden lg:block">
                    <DataTable :columns="columns" :data="users.data" />
                </div>
                <ul class="divide-y lg:hidden">
                    <li
                        v-for="u in users.data"
                        :key="u.id"
                        class="flex flex-wrap items-start gap-x-3 gap-y-2 py-3"
                    >
                        <AvatarInitials :name="u.name" />
                        <div class="grid min-w-0 flex-1 gap-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <b class="truncate">{{ u.name }}</b>
                                <StatusBadge
                                    v-if="u.is_self"
                                    label="Anda"
                                    color="info"
                                />
                            </div>
                            <span
                                class="truncate text-xs text-muted-foreground"
                                >{{ accountLine(u) }}</span
                            >
                            <div class="flex flex-wrap gap-1">
                                <StatusBadge
                                    :label="u.role_label ?? 'Tanpa peran'"
                                    :color="u.role ? 'info' : 'muted'"
                                />
                                <StatusBadge
                                    v-if="u.academy_label"
                                    :label="u.academy_label"
                                    color="success"
                                />
                                <StatusBadge
                                    v-if="u.custom"
                                    label="Disesuaikan"
                                    color="warning"
                                />
                                <StatusBadge
                                    :label="u.is_active ? 'Aktif' : 'Nonaktif'"
                                    :color="u.is_active ? 'success' : 'danger'"
                                />
                                <StatusBadge
                                    v-if="u.must_change_password"
                                    label="Password sementara"
                                    color="warning"
                                />
                            </div>
                            <span class="text-xs text-muted-foreground">
                                Bisa buka:
                                {{
                                    portalsOf(u.permissions).join(', ') ||
                                    'tidak ada'
                                }}
                                <template v-if="u.employee">
                                    · Karyawan {{ u.employee }}</template
                                >
                            </span>
                        </div>
                        <div class="w-full"><component :is="actions(u)" /></div>
                    </li>
                </ul>
            </template>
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

        <ConfirmDialog
            :open="resetting !== null"
            :title="`Reset password ${resetting?.name}?`"
            :description="
                defaultPassword
                    ? 'Password akun ini diganti dengan password default. Saat login berikutnya ia wajib membuat password baru.'
                    : 'Password default belum diatur. Atur dulu di kartu Password default di atas.'
            "
            confirm-text="Reset password"
            :processing="resettingBusy"
            @update:open="(v) => !v && !resettingBusy && (resetting = null)"
            @confirm="doReset"
        />

        <Sheet v-model:open="open">
            <SheetContent class="w-full overflow-y-auto sm:max-w-2xl">
                <SheetHeader>
                    <SheetTitle>{{
                        editing ? `Ubah ${editing.name}` : 'Tambah user'
                    }}</SheetTitle>
                    <SheetDescription>
                        Identitas akun, peran, dan modul yang boleh dibuka.
                    </SheetDescription>
                </SheetHeader>

                <form
                    id="user-form"
                    class="grid gap-5 px-4"
                    novalidate
                    @submit.prevent="submit"
                >
                    <fieldset class="grid gap-3 sm:grid-cols-2">
                        <legend class="mb-2 text-sm font-bold">
                            Identitas dan login
                        </legend>
                        <div class="grid gap-1.5">
                            <Label for="u_name">Nama</Label>
                            <Input id="u_name" v-model="form.name" />
                            <InputError :message="form.errors.name" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="u_username"
                                >Username (untuk login)</Label
                            >
                            <Input
                                id="u_username"
                                v-model="form.username"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="contoh: rizki"
                                @input="usernameTouched = true"
                            />
                            <p class="text-xs text-muted-foreground">
                                Huruf kecil, angka, titik, minus, atau garis
                                bawah; 3–50 karakter.
                            </p>
                            <InputError :message="form.errors.username" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="u_email">Email (opsional)</Label>
                            <Input
                                id="u_email"
                                v-model="form.email"
                                type="email"
                            />
                            <InputError :message="form.errors.email" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="u_phone">No. HP</Label>
                            <Input
                                id="u_phone"
                                v-model="form.phone"
                                inputmode="tel"
                            />
                            <InputError :message="form.errors.phone" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="u_password">{{
                                editing
                                    ? 'Password baru (opsional)'
                                    : 'Password awal (opsional)'
                            }}</Label>
                            <PasswordInput
                                id="u_password"
                                v-model="form.password"
                                autocomplete="new-password"
                                :placeholder="
                                    editing
                                        ? 'Kosongkan bila tidak diganti'
                                        : 'Kosongkan = password default'
                                "
                            />
                            <p
                                v-if="!editing?.is_self"
                                class="text-xs text-muted-foreground"
                            >
                                Password dari admin bersifat sementara; pemilik
                                akun wajib menggantinya saat login.
                            </p>
                            <InputError :message="form.errors.password" />
                        </div>
                    </fieldset>

                    <fieldset class="grid gap-3">
                        <legend class="mb-2 text-sm font-bold">
                            Peran dan modul
                        </legend>
                        <div class="grid gap-1.5">
                            <Label for="u_role">Peran (titik awal)</Label>
                            <select
                                id="u_role"
                                v-model="form.role"
                                :class="[selectClass, 'w-full']"
                                :disabled="editing?.is_self"
                                @change="changeRole"
                            >
                                <option
                                    v-for="r in roles"
                                    :key="r.value"
                                    :value="r.value"
                                >
                                    {{ r.label }}
                                </option>
                            </select>
                            <p class="text-xs text-muted-foreground">
                                {{ roleOf(form.role)?.description }}
                                Mengganti peran mengisi ulang centang modul
                                dengan bawaan peran itu.
                            </p>
                            <InputError :message="form.errors.role" />
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-2 rounded-lg bg-muted/60 p-3 text-sm"
                        >
                            <span class="font-semibold">Bisa buka:</span>
                            <span
                                v-for="p in formPortals"
                                :key="p"
                                class="rounded-full border border-primary/30 px-2 py-0.5 text-xs text-primary"
                                >{{ p }}</span
                            >
                            <span
                                v-if="!formPortals.length"
                                class="text-muted-foreground"
                                >Tidak ada (akun tidak bisa membuka apa
                                pun)</span
                            >
                            <span
                                v-if="
                                    !locked && (extra.length || removed.length)
                                "
                                class="text-xs text-warning-strong"
                            >
                                · {{ extra.length }} izin tambahan,
                                {{ removed.length }} dicabut dari bawaan
                            </span>
                        </div>

                        <p
                            v-if="isOwnerRole"
                            class="text-sm text-muted-foreground"
                        >
                            Owner selalu bisa membuka semua modul.
                        </p>
                        <p
                            v-else-if="editing?.is_self"
                            class="text-sm text-muted-foreground"
                        >
                            Anda tidak bisa mengubah peran dan modul akun
                            sendiri. Minta Owner lain untuk mengubahnya.
                        </p>
                        <div v-else class="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                :disabled="!extra.length && !removed.length"
                                @click="resetToRole"
                            >
                                <RotateCcw /> Kembalikan ke bawaan peran
                            </Button>
                        </div>

                        <ul class="grid gap-2">
                            <li
                                v-for="g in groups"
                                :key="g.key"
                                class="rounded-lg border"
                            >
                                <div class="flex items-center gap-2 p-2.5">
                                    <input
                                        :id="`g_${g.key}`"
                                        type="checkbox"
                                        class="size-4 accent-primary"
                                        :checked="
                                            isOwnerRole ||
                                            groupState(g) === 'all'
                                        "
                                        :indeterminate="
                                            !isOwnerRole &&
                                            groupState(g) === 'some'
                                        "
                                        :disabled="locked"
                                        @change="toggleGroup(g)"
                                    />
                                    <label
                                        :for="`g_${g.key}`"
                                        class="flex-1 text-sm font-semibold"
                                        >{{ g.label }}</label
                                    >
                                    <span class="text-xs text-muted-foreground"
                                        >{{
                                            isOwnerRole
                                                ? g.permissions.length
                                                : g.permissions.filter((p) =>
                                                      has(p.name),
                                                  ).length
                                        }}/{{ g.permissions.length }}</span
                                    >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        :aria-label="`Rincian izin ${g.label}`"
                                        :aria-expanded="expanded.has(g.key)"
                                        @click="toggleExpand(g.key)"
                                    >
                                        <ChevronDown
                                            class="transition-transform"
                                            :class="
                                                expanded.has(g.key) &&
                                                'rotate-180'
                                            "
                                        />
                                    </Button>
                                </div>
                                <div
                                    v-if="expanded.has(g.key)"
                                    class="grid gap-1.5 border-t p-2.5 pl-8 sm:grid-cols-2"
                                >
                                    <label
                                        v-for="p in g.permissions"
                                        :key="p.name"
                                        class="flex items-start gap-2 text-sm"
                                    >
                                        <input
                                            type="checkbox"
                                            class="mt-0.5 accent-primary"
                                            :checked="
                                                isOwnerRole || has(p.name)
                                            "
                                            :disabled="locked"
                                            @change="togglePermission(p.name)"
                                        />
                                        <span>
                                            {{ p.label }}
                                            <span
                                                v-if="
                                                    !locked &&
                                                    has(p.name) &&
                                                    !rolePerms.has(p.name)
                                                "
                                                class="text-xs text-primary"
                                                >· tambahan</span
                                            >
                                            <span
                                                v-if="
                                                    !locked &&
                                                    !has(p.name) &&
                                                    rolePerms.has(p.name)
                                                "
                                                class="text-xs text-destructive"
                                                >· dicabut</span
                                            >
                                        </span>
                                    </label>
                                </div>
                            </li>
                        </ul>
                        <InputError :message="form.errors.permissions" />

                        <section
                            v-if="!isOwnerRole && academyGroup"
                            class="grid gap-3 rounded-lg border p-3"
                            aria-labelledby="academy-block"
                        >
                            <div>
                                <h3
                                    id="academy-block"
                                    class="text-sm font-bold"
                                >
                                    Akses Academy
                                    <span
                                        v-if="academyLabelNow"
                                        class="ml-1 rounded-full bg-success/15 px-2 py-0.5 text-xs font-semibold text-success"
                                        >{{ academyLabelNow }}</span
                                    >
                                </h3>
                                <p class="text-xs text-muted-foreground">
                                    Pilih peran cepat; hanya centang grup
                                    Academy yang berubah. Rincian izin ada di
                                    grup Academy di atas.
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <Button
                                    v-for="pr in academyPresets"
                                    :key="pr.key"
                                    type="button"
                                    size="sm"
                                    :variant="
                                        academyLabelNow === pr.label
                                            ? 'default'
                                            : 'outline'
                                    "
                                    :disabled="locked"
                                    :title="pr.hint"
                                    @click="applyPreset(pr)"
                                    >{{ pr.label }}</Button
                                >
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    :disabled="locked || !has('academy.access')"
                                    @click="clearAcademy"
                                    >Tanpa Academy</Button
                                >
                            </div>
                            <p
                                v-if="academyLabelNow"
                                class="text-xs text-muted-foreground"
                            >
                                {{
                                    academyPresets.find(
                                        (x) => x.label === academyLabelNow,
                                    )?.hint
                                }}
                            </p>

                            <div v-if="hasPortal" class="grid gap-1.5">
                                <Label for="u_student"
                                    >Tautkan ke data murid</Label
                                >
                                <select
                                    id="u_student"
                                    v-model.number="form.academy_student_id"
                                    :class="[selectClass, 'w-full']"
                                >
                                    <option :value="null">
                                        Belum ditautkan
                                    </option>
                                    <option
                                        v-for="st in studentChoices"
                                        :key="st.id"
                                        :value="st.id"
                                    >
                                        {{ st.name }}
                                    </option>
                                </select>
                                <p class="text-xs text-muted-foreground">
                                    Hanya murid yang belum punya akun yang
                                    tampil. Data murid baru dibuat di Academy.
                                </p>
                                <InputError
                                    :message="form.errors.academy_student_id"
                                />
                            </div>

                            <div
                                v-if="editing?.academy_classes.length"
                                class="text-xs text-muted-foreground"
                            >
                                <b class="text-foreground"
                                    >Kelas yang diajar:</b
                                >
                                {{ editing.academy_classes.join(', ') }}.
                                Pengajar kelas diganti di Academy.
                            </div>
                        </section>
                    </fieldset>

                    <div
                        class="sticky bottom-0 -mx-4 space-y-2 border-t bg-background px-4 py-3"
                    >
                        <div
                            v-if="saveErrors.length"
                            role="alert"
                            class="max-h-32 overflow-y-auto text-sm text-destructive"
                        >
                            <p class="font-semibold">Akun belum tersimpan.</p>
                            <ul class="list-disc pl-5">
                                <li
                                    v-for="message in saveErrors"
                                    :key="message"
                                >
                                    {{ message }}
                                </li>
                            </ul>
                        </div>
                        <div class="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                :disabled="form.processing"
                                @click="open = false"
                                >Batal</Button
                            >
                            <Button
                                type="submit"
                                class="bg-brand-gradient"
                                :disabled="form.processing"
                            >
                                {{ form.processing ? 'Menyimpan…' : 'Simpan' }}
                            </Button>
                        </div>
                    </div>
                </form>
            </SheetContent>
        </Sheet>
    </div>
</template>
