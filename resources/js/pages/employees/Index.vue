<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    KeyRound,
    Link2,
    Pencil,
    ScanFace,
    Trash2,
    UserPlus,
} from '@lucide/vue';
import { computed, h, ref, watch } from 'vue';
import type { ColumnDef } from '@tanstack/vue-table';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import EmptyState from '@/components/app/EmptyState.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import InputError from '@/components/InputError.vue';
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
import {
    formatDate,
    formatDateTime,
    formatRupiah,
    MONTHS_ID,
} from '@/lib/format';
import { destroy, index, store, update } from '@/routes/employees';
import * as accountRoutes from '@/routes/employees/account';
import {
    photo as facePhoto,
    reset as resetFace,
} from '@/routes/attendance/faces';
import { store as postPayroll } from '@/routes/payroll';
import {
    toggleActive,
    update as updateUser,
    index as usersIndex,
} from '@/routes/users';

type Account = {
    id: number;
    name: string;
    username: string;
    email: string | null;
    phone: string | null;
    is_active: boolean;
    role: string | null;
    role_label: string | null;
    can_attend: boolean;
    can_team: boolean;
    is_self: boolean;
};
type Employee = {
    id: number;
    name: string;
    position: string;
    monthly_salary: number;
    start_date: string;
    is_active: boolean;
    account?: Account | null;
    face?: { enrolled_at: string | null; has_photo: boolean } | null;
};
type PayrollRun = {
    id: number;
    period: string;
    total_amount: number;
    employee_count: number;
    posted_by: string | null;
    details: { employee_id: number; name: string; salary: number }[];
};
type Option = { value: string; label: string };

const props = defineProps<{
    employees: Employee[];
    accountOptions: { id: number; label: string }[];
    roles: Option[];
    summary: { active_count: number; total_salary: number };
    payrollRuns: PayrollRun[];
    defaults: { period: string; start_date: string };
    can: {
        manage: boolean;
        runPayroll: boolean;
        seeAccounts: boolean;
        manageAccounts: boolean;
        manageUsers: boolean;
        manageFaces: boolean;
    };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Karyawan & Akun', href: index() }] },
});

const STAFF = 'staff';
const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
const linkedCount = computed(
    () => props.employees.filter((e) => e.account).length,
);

// ---------- Tambah / ubah karyawan (+ akun login opsional) ----------
const open = ref(false);
const editing = ref<Employee | null>(null);
const deleting = ref<Employee | null>(null);
const blankAccount = () => ({
    username: '',
    email: '',
    phone: '',
    password: '',
    role: STAFF,
});
const form = useForm({
    name: '',
    position: '',
    monthly_salary: null as number | null,
    start_date: '',
    is_active: true,
    create_account: false,
    account: blankAccount(),
});
const deleteForm = useForm({});

function openForm(employee: Employee | null = null): void {
    editing.value = employee;
    form.clearErrors();
    Object.assign(form, {
        name: employee?.name ?? '',
        position: employee?.position ?? '',
        monthly_salary: employee?.monthly_salary ?? null,
        start_date: employee?.start_date ?? props.defaults.start_date,
        is_active: employee?.is_active ?? true,
        create_account: false,
        account: blankAccount(),
    });
    open.value = true;
}
function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    if (editing.value) {
        form.transform(
            ({ create_account: _c, account: _a, ...rest }) => rest,
        ).put(update(editing.value.id).url, options);
    } else {
        form.transform((d) =>
            d.create_account ? d : { ...d, account: undefined },
        ).post(store().url, options);
    }
}
function remove(): void {
    if (!deleting.value || deleteForm.processing) return;
    deleteForm.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}

/** Usulan username dari kata pertama nama (BR-131); tetap bisa diubah. */
function usernameFrom(name: string): string {
    return (
        name
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim()
            .split(/\s+/)[0]
            ?.replace(/[^a-z0-9._-]/g, '')
            .slice(0, 50) ?? ''
    );
}
watch(
    () => form.create_account,
    (on) => {
        if (on && !form.account.username)
            form.account.username = usernameFrom(form.name);
    },
);

// ---------- Akun login ----------
const accountDialog = ref<{
    employee: Employee;
    mode: 'create' | 'link' | 'edit';
} | null>(null);
const createForm = useForm(blankAccount());
const linkForm = useForm({ user_id: null as number | null });
const editForm = useForm({
    name: '',
    username: '',
    email: '',
    phone: '',
    role: '',
    password: '',
});

function openAccount(
    employee: Employee,
    mode: 'create' | 'link' | 'edit',
): void {
    createForm.reset();
    createForm.clearErrors();
    linkForm.reset();
    linkForm.clearErrors();
    editForm.clearErrors();
    if (mode === 'create') createForm.username = usernameFrom(employee.name);
    if (mode === 'edit' && employee.account) {
        Object.assign(editForm, {
            name: employee.account.name,
            username: employee.account.username,
            email: employee.account.email ?? '',
            phone: employee.account.phone ?? '',
            role: employee.account.role ?? STAFF,
            password: '',
        });
    }
    accountDialog.value = { employee, mode };
}
function submitAccount(): void {
    const current = accountDialog.value;
    if (!current) return;
    const options = {
        preserveScroll: true,
        onSuccess: () => (accountDialog.value = null),
    };
    if (current.mode === 'create') {
        createForm.post(accountRoutes.create(current.employee.id).url, options);
    } else if (current.mode === 'link') {
        linkForm.put(accountRoutes.link(current.employee.id).url, options);
    } else if (current.employee.account) {
        editForm.put(updateUser(current.employee.account.id).url, options);
    }
}
const accountProcessing = computed(
    () => createForm.processing || linkForm.processing || editForm.processing,
);

const confirming = ref<{
    employee: Employee;
    type: 'unlink' | 'face' | 'toggle';
} | null>(null);
const busy = ref(false);
const actionError = ref<string | null>(null);
function runConfirm(): void {
    const current = confirming.value;
    if (!current) return;
    busy.value = true;
    const options = {
        preserveScroll: true,
        onError: (e: Record<string, string>) =>
            (actionError.value = e.user ?? e.role ?? null),
        onSuccess: () => (actionError.value = null),
        onFinish: () => {
            busy.value = false;
            confirming.value = null;
        },
    };
    if (current.type === 'unlink') {
        router.delete(accountRoutes.unlink(current.employee.id).url, options);
    } else if (current.type === 'face') {
        router.delete(resetFace(current.employee.id).url, options);
    } else if (current.employee.account) {
        router.post(toggleActive(current.employee.account.id).url, {}, options);
    }
}
const confirmText = computed(() => {
    const c = confirming.value;
    if (!c) return { title: '', description: '', action: '' };
    const name = c.employee.name;
    if (c.type === 'unlink') {
        return {
            title: `Lepas akun dari ${name}?`,
            description:
                'Karyawan tidak bisa absen sampai ditautkan lagi. Akunnya tetap ada di Kelola User.',
            action: 'Lepas akun',
        };
    }
    if (c.type === 'face') {
        return {
            title: `Reset wajah ${name}?`,
            description:
                'Sidik dan foto wajahnya dihapus. Ia harus mendaftar ulang di HRIS sebelum bisa absen.',
            action: 'Reset wajah',
        };
    }
    const active = c.employee.account?.is_active;
    return {
        title: `${active ? 'Nonaktifkan' : 'Aktifkan'} akun ${name}?`,
        description: active
            ? 'Akun tidak bisa login ke Team maupun HRIS sampai diaktifkan lagi.'
            : 'Akun bisa login lagi sesuai perannya.',
        action: active ? 'Nonaktifkan' : 'Aktifkan',
    };
});

function accountHint(account: Account): string {
    if (account.can_team && account.can_attend)
        return 'Bisa buka Team dan absen di HRIS';
    if (account.can_team) return 'Bisa buka Team, tidak bisa absen';
    if (account.can_attend) return 'Hanya absen di HRIS, tidak bisa buka Team';
    return 'Peran ini tidak punya izin apa pun';
}

// ---------- Payroll ----------
const detail = ref<PayrollRun | null>(null);
const confirmPayroll = ref(false);
const payroll = useForm({ period: props.defaults.period });
const alreadyPosted = computed(() =>
    props.payrollRuns.some((run) => run.period === payroll.period),
);
const payrollDisabled = computed(
    () =>
        payroll.processing ||
        alreadyPosted.value ||
        props.summary.total_salary === 0 ||
        !payroll.period,
);
function periodLabel(period: string): string {
    const [year, month] = period.split('-');
    return `${MONTHS_ID[Number(month) - 1]} ${year}`;
}
function runPayroll(): void {
    if (payrollDisabled.value) return;
    payroll.post(postPayroll().url, {
        preserveScroll: true,
        onFinish: () => (confirmPayroll.value = false),
    });
}
const historyColumns: ColumnDef<PayrollRun, unknown>[] = [
    { header: 'Periode', cell: ({ row }) => periodLabel(row.original.period) },
    {
        header: 'Karyawan',
        accessorKey: 'employee_count',
        meta: { align: 'right' },
    },
    {
        header: 'Total gaji',
        cell: ({ row }) => formatRupiah(row.original.total_amount),
        meta: { align: 'right' },
    },
    {
        header: 'Dicatat oleh',
        cell: ({ row }) => row.original.posted_by ?? '—',
    },
    {
        id: 'details',
        header: '',
        cell: ({ row }) =>
            h(
                Button,
                {
                    variant: 'outline',
                    size: 'sm',
                    onClick: () => (detail.value = row.original),
                },
                () => 'Rincian',
            ),
    },
];
</script>

<template>
    <Head title="Karyawan & Akun" />
    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Karyawan & Akun"
            description="Data karyawan, akun login (Team dan HRIS), wajah absensi, dan gaji dalam satu tempat."
        >
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
                ><UserPlus /> Tambah karyawan</Button
            >
        </PageHeader>

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div
                class="mb-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground"
            >
                <span
                    ><b class="text-foreground">{{ summary.active_count }}</b>
                    karyawan aktif · total gaji
                    <b class="text-foreground">{{
                        formatRupiah(summary.total_salary)
                    }}</b>
                    / bulan</span
                >
                <span v-if="can.seeAccounts"
                    >{{ linkedCount }} dari {{ employees.length }} sudah punya
                    akun login</span
                >
                <Button
                    v-if="can.manageUsers"
                    as-child
                    variant="outline"
                    size="sm"
                    class="ml-auto"
                >
                    <Link :href="usersIndex()">Atur akses di Kelola User</Link>
                </Button>
            </div>

            <EmptyState
                v-if="!employees.length"
                title="Belum ada karyawan"
                :description="
                    can.manage
                        ? 'Tekan Tambah karyawan. Akun loginnya bisa dibuat sekaligus.'
                        : undefined
                "
            />
            <ul v-else class="divide-y">
                <li
                    v-for="e in employees"
                    :key="e.id"
                    class="grid gap-3 py-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1.2fr)_auto] md:items-start"
                    data-test="employee-row"
                >
                    <div class="min-w-0">
                        <p class="font-semibold">
                            {{ e.name }}
                            <StatusBadge
                                v-if="!e.is_active"
                                label="Nonaktif"
                                color="muted"
                                class="ml-1"
                            />
                        </p>
                        <p class="text-sm text-muted-foreground">
                            {{ e.position }} ·
                            {{ formatRupiah(e.monthly_salary) }}
                            / bulan
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Mulai {{ formatDate(e.start_date) }}
                        </p>
                    </div>

                    <div v-if="can.seeAccounts" class="min-w-0 text-sm">
                        <template v-if="e.account">
                            <p class="break-all">
                                <KeyRound
                                    class="mr-1 inline size-3.5 text-muted-foreground"
                                />@{{ e.account.username
                                }}<template v-if="e.account.email">
                                    · {{ e.account.email }}</template
                                >
                            </p>
                            <p class="mt-1 flex flex-wrap items-center gap-1">
                                <StatusBadge
                                    :label="
                                        e.account.role_label ?? 'Tanpa peran'
                                    "
                                    :color="e.account.role ? 'info' : 'muted'"
                                />
                                <StatusBadge
                                    v-if="!e.account.is_active"
                                    label="Akun nonaktif"
                                    color="danger"
                                />
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ accountHint(e.account) }}
                            </p>
                            <p
                                v-if="e.face !== undefined"
                                class="mt-1 flex flex-wrap items-center gap-1.5 text-xs"
                                :class="
                                    e.face
                                        ? 'text-success-strong'
                                        : 'text-muted-foreground'
                                "
                            >
                                <ScanFace class="size-3.5" />
                                <template v-if="e.face"
                                    >Wajah terdaftar
                                    {{ formatDateTime(e.face.enrolled_at) }}
                                </template>
                                <template v-else
                                    >Belum mendaftarkan wajah di HRIS</template
                                >
                            </p>
                        </template>
                        <p v-else class="text-muted-foreground">
                            Belum punya akun login
                        </p>
                    </div>

                    <div class="flex flex-wrap gap-1.5 md:justify-end">
                        <template v-if="can.manageAccounts && !e.account">
                            <Button
                                size="sm"
                                class="bg-brand-gradient"
                                @click="openAccount(e, 'create')"
                                ><UserPlus /> Buat akun</Button
                            >
                            <Button
                                v-if="accountOptions.length"
                                variant="outline"
                                size="sm"
                                @click="openAccount(e, 'link')"
                                ><Link2 /> Pakai akun yang ada</Button
                            >
                        </template>
                        <template v-if="e.account">
                            <Button
                                v-if="can.manageUsers"
                                variant="outline"
                                size="sm"
                                @click="openAccount(e, 'edit')"
                                >Ubah akun</Button
                            >
                            <Button
                                v-if="can.manageUsers && !e.account.is_self"
                                variant="outline"
                                size="sm"
                                @click="
                                    confirming = { employee: e, type: 'toggle' }
                                "
                                >{{
                                    e.account.is_active
                                        ? 'Nonaktifkan akun'
                                        : 'Aktifkan akun'
                                }}</Button
                            >
                            <Button
                                v-if="e.face?.has_photo"
                                as-child
                                variant="outline"
                                size="sm"
                            >
                                <a
                                    :href="facePhoto(e.id).url"
                                    target="_blank"
                                    rel="noopener"
                                    >Foto wajah</a
                                >
                            </Button>
                            <Button
                                v-if="can.manageFaces && e.face"
                                variant="outline"
                                size="sm"
                                @click="
                                    confirming = { employee: e, type: 'face' }
                                "
                                >Reset wajah</Button
                            >
                            <Button
                                v-if="can.manageAccounts"
                                variant="outline"
                                size="sm"
                                @click="
                                    confirming = { employee: e, type: 'unlink' }
                                "
                                >Lepas akun</Button
                            >
                        </template>
                        <template v-if="can.manage">
                            <Button
                                variant="outline"
                                size="icon-sm"
                                :aria-label="`Ubah data ${e.name}`"
                                @click="openForm(e)"
                                ><Pencil
                            /></Button>
                            <Button
                                variant="outline"
                                size="icon-sm"
                                :aria-label="`Hapus ${e.name}`"
                                @click="deleting = e"
                                ><Trash2 class="text-destructive"
                            /></Button>
                        </template>
                    </div>
                </li>
            </ul>
            <p v-if="actionError" class="mt-2 text-sm text-destructive">
                {{ actionError }}
            </p>
            <p
                v-if="can.seeAccounts"
                class="mt-3 text-xs text-muted-foreground"
            >
                Peran Karyawan hanya bisa absen di HRIS. Untuk membuka Team
                (misalnya Admin atau HRD), atur peran dan centang modulnya di
                <Link :href="usersIndex()" class="text-primary hover:underline"
                    >Kelola User</Link
                >.
            </p>
        </section>

        <section
            v-if="can.runPayroll"
            class="grid gap-3 rounded-xl bg-card p-4 shadow-sm"
        >
            <h2 class="font-bold">Catat gaji ke Pengeluaran</h2>
            <div class="flex flex-wrap items-end gap-3">
                <div class="grid gap-1.5">
                    <Label for="payroll_period">Periode gaji</Label
                    ><Input
                        id="payroll_period"
                        v-model="payroll.period"
                        type="month"
                        :disabled="payroll.processing"
                        @update:model-value="payroll.clearErrors()"
                    />
                </div>
                <Button
                    :disabled="payrollDisabled"
                    @click="confirmPayroll = true"
                    >{{
                        payroll.period === defaults.period
                            ? 'Catat gaji bulan ini ke Pengeluaran'
                            : 'Catat gaji periode ini ke Pengeluaran'
                    }}</Button
                >
            </div>
            <p
                v-if="alreadyPosted"
                role="status"
                class="text-sm text-success-strong"
            >
                Gaji {{ periodLabel(payroll.period) }} sudah dicatat. Posting
                ganda tidak diperbolehkan.
            </p>
            <p
                v-else-if="summary.total_salary === 0"
                class="text-sm text-muted-foreground"
            >
                Total gaji karyawan aktif masih nol. Tambahkan karyawan aktif
                dengan gaji terlebih dahulu.
            </p>
            <p class="text-sm text-muted-foreground">
                Seluruh gaji karyawan aktif saat pencatatan dimasukkan ke
                pengeluaran bertanggal hari ini. Riwayat menyimpan rincian gaji
                saat dicatat.
            </p>
            <InputError :message="payroll.errors.period" />
        </section>
        <section class="rounded-xl bg-card p-4 shadow-sm">
            <h2 class="mb-3 font-bold">Riwayat pencatatan gaji</h2>
            <DataTable
                :columns="historyColumns"
                :data="payrollRuns"
                :row-action="(run) => (detail = run)"
                empty-text="Belum ada gaji yang dicatat."
            />
        </section>

        <!-- Tambah / ubah karyawan -->
        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto">
                <DialogHeader
                    ><DialogTitle>{{
                        editing ? 'Ubah karyawan' : 'Tambah karyawan'
                    }}</DialogTitle></DialogHeader
                >
                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="employee_name">Nama</Label
                        ><Input
                            id="employee_name"
                            v-model="form.name"
                        /><InputError :message="form.errors.name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="employee_position">Posisi</Label
                        ><Input
                            id="employee_position"
                            v-model="form.position"
                        /><InputError :message="form.errors.position" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="employee_salary">Gaji per bulan</Label
                        ><MoneyInput
                            id="employee_salary"
                            v-model="form.monthly_salary"
                        /><InputError :message="form.errors.monthly_salary" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="employee_start">Mulai bekerja</Label
                        ><Input
                            id="employee_start"
                            v-model="form.start_date"
                            type="date"
                        /><InputError :message="form.errors.start_date" />
                    </div>
                    <label class="flex items-center gap-2 text-sm"
                        ><input v-model="form.is_active" type="checkbox" />
                        Karyawan aktif</label
                    ><InputError :message="form.errors.is_active" />

                    <fieldset
                        v-if="!editing && can.manageAccounts"
                        class="grid gap-3 rounded-lg border p-3"
                    >
                        <label
                            class="flex items-center gap-2 text-sm font-medium"
                            ><input
                                v-model="form.create_account"
                                type="checkbox"
                            />
                            Buatkan akun login sekarang</label
                        >
                        <template v-if="form.create_account">
                            <div class="grid gap-1.5">
                                <Label for="new_acc_username"
                                    >Username (untuk login)</Label
                                >
                                <Input
                                    id="new_acc_username"
                                    v-model="form.account.username"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    autocomplete="off"
                                    placeholder="contoh: rizki"
                                />
                                <InputError
                                    :message="form.errors['account.username']"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="new_acc_email"
                                    >Email (opsional)</Label
                                >
                                <Input
                                    id="new_acc_email"
                                    v-model="form.account.email"
                                    type="email"
                                    autocomplete="off"
                                />
                                <InputError
                                    :message="form.errors['account.email']"
                                />
                            </div>
                            <div v-if="can.manageUsers" class="grid gap-1.5">
                                <Label for="new_acc_role">Peran</Label>
                                <select
                                    id="new_acc_role"
                                    v-model="form.account.role"
                                    :class="selectClass"
                                >
                                    <option
                                        v-for="r in roles"
                                        :key="r.value"
                                        :value="r.value"
                                    >
                                        {{ r.label }}
                                    </option>
                                </select>
                                <InputError
                                    :message="form.errors['account.role']"
                                />
                            </div>
                            <p v-else class="text-xs text-muted-foreground">
                                Akun dibuat dengan peran Karyawan (hanya absen).
                                Peran lain diatur oleh pemilik izin Kelola User.
                            </p>
                            <div class="grid gap-1.5">
                                <Label for="new_acc_phone"
                                    >No. HP (opsional)</Label
                                >
                                <Input
                                    id="new_acc_phone"
                                    v-model="form.account.phone"
                                    inputmode="tel"
                                />
                                <InputError
                                    :message="form.errors['account.phone']"
                                />
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="new_acc_password"
                                    >Password awal (opsional)</Label
                                >
                                <Input
                                    id="new_acc_password"
                                    v-model="form.account.password"
                                    type="password"
                                    autocomplete="new-password"
                                    placeholder="Kosongkan = password default"
                                />
                                <p class="text-xs text-muted-foreground">
                                    Wajib diganti karyawan saat login pertama.
                                </p>
                                <InputError
                                    :message="form.errors['account.password']"
                                />
                            </div>
                        </template>
                    </fieldset>

                    <div class="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="open = false"
                            >Batal</Button
                        ><Button :disabled="form.processing"
                            >Simpan karyawan</Button
                        >
                    </div>
                </form>
            </DialogContent>
        </Dialog>

        <!-- Akun login -->
        <Dialog
            :open="accountDialog !== null"
            @update:open="(v) => !v && (accountDialog = null)"
        >
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>{{
                        accountDialog?.mode === 'create'
                            ? `Buat akun · ${accountDialog?.employee.name}`
                            : accountDialog?.mode === 'link'
                              ? `Pakai akun yang ada · ${accountDialog?.employee.name}`
                              : `Ubah akun · ${accountDialog?.employee.name}`
                    }}</DialogTitle>
                    <DialogDescription>
                        {{
                            accountDialog?.mode === 'link'
                                ? 'Peran akun tidak diubah. Akun yang sudah tertaut ke karyawan lain tidak muncul.'
                                : 'Peran menentukan akses: Karyawan hanya absen, peran lain bisa membuka Team.'
                        }}
                    </DialogDescription>
                </DialogHeader>
                <form
                    id="account-form"
                    class="grid gap-3"
                    @submit.prevent="submitAccount"
                >
                    <template v-if="accountDialog?.mode === 'create'">
                        <div class="grid gap-1.5">
                            <Label for="acc_username"
                                >Username (untuk login)</Label
                            >
                            <Input
                                id="acc_username"
                                v-model="createForm.username"
                                autocapitalize="none"
                                spellcheck="false"
                                autocomplete="off"
                                placeholder="contoh: rizki"
                            />
                            <InputError :message="createForm.errors.username" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="acc_email">Email (opsional)</Label>
                            <Input
                                id="acc_email"
                                v-model="createForm.email"
                                type="email"
                                autocomplete="off"
                            />
                            <InputError :message="createForm.errors.email" />
                        </div>
                        <div v-if="can.manageUsers" class="grid gap-1.5">
                            <Label for="acc_role">Peran</Label>
                            <select
                                id="acc_role"
                                v-model="createForm.role"
                                :class="selectClass"
                            >
                                <option
                                    v-for="r in roles"
                                    :key="r.value"
                                    :value="r.value"
                                >
                                    {{ r.label }}
                                </option>
                            </select>
                            <InputError :message="createForm.errors.role" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="acc_phone">No. HP (opsional)</Label>
                            <Input
                                id="acc_phone"
                                v-model="createForm.phone"
                                inputmode="tel"
                            />
                            <InputError :message="createForm.errors.phone" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="acc_password"
                                >Password awal (opsional)</Label
                            >
                            <Input
                                id="acc_password"
                                v-model="createForm.password"
                                type="password"
                                autocomplete="new-password"
                                placeholder="Kosongkan = password default"
                            />
                            <p class="text-xs text-muted-foreground">
                                Berikan username dan password ini ke karyawan.
                                Ia wajib membuat password baru saat login
                                pertama.
                            </p>
                            <InputError :message="createForm.errors.password" />
                        </div>
                    </template>
                    <div
                        v-else-if="accountDialog?.mode === 'link'"
                        class="grid gap-1.5"
                    >
                        <Label for="acc_user">Akun</Label>
                        <select
                            id="acc_user"
                            v-model.number="linkForm.user_id"
                            :class="selectClass"
                        >
                            <option :value="null" disabled>Pilih akun</option>
                            <option
                                v-for="a in accountOptions"
                                :key="a.id"
                                :value="a.id"
                            >
                                {{ a.label }}
                            </option>
                        </select>
                        <InputError :message="linkForm.errors.user_id" />
                    </div>
                    <template v-else>
                        <div class="grid gap-1.5">
                            <Label for="edit_acc_username"
                                >Username (untuk login)</Label
                            >
                            <Input
                                id="edit_acc_username"
                                v-model="editForm.username"
                                autocapitalize="none"
                                spellcheck="false"
                                autocomplete="off"
                                placeholder="contoh: rizki"
                            />
                            <InputError :message="editForm.errors.username" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="edit_acc_email">Email (opsional)</Label>
                            <Input
                                id="edit_acc_email"
                                v-model="editForm.email"
                                type="email"
                            />
                            <InputError :message="editForm.errors.email" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="edit_acc_role">Peran</Label>
                            <select
                                id="edit_acc_role"
                                v-model="editForm.role"
                                :class="selectClass"
                                :disabled="
                                    accountDialog?.employee.account?.is_self
                                "
                            >
                                <option
                                    v-for="r in roles"
                                    :key="r.value"
                                    :value="r.value"
                                >
                                    {{ r.label }}
                                </option>
                            </select>
                            <InputError :message="editForm.errors.role" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="edit_acc_phone"
                                >No. HP (opsional)</Label
                            >
                            <Input
                                id="edit_acc_phone"
                                v-model="editForm.phone"
                                inputmode="tel"
                            />
                            <InputError :message="editForm.errors.phone" />
                        </div>
                        <div class="grid gap-1.5">
                            <Label for="edit_acc_password"
                                >Password baru (kosongkan bila tidak
                                diganti)</Label
                            >
                            <Input
                                id="edit_acc_password"
                                v-model="editForm.password"
                                type="password"
                                autocomplete="new-password"
                            />
                            <InputError :message="editForm.errors.password" />
                        </div>
                    </template>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="accountDialog = null"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="account-form"
                        :disabled="
                            accountProcessing ||
                            (accountDialog?.mode === 'link' &&
                                !linkForm.user_id)
                        "
                        >Simpan</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="detail !== null"
            @update:open="(value) => !value && (detail = null)"
        >
            <DialogContent class="max-h-[90vh] overflow-y-auto">
                <DialogHeader
                    ><DialogTitle
                        >Rincian gaji
                        {{
                            detail ? periodLabel(detail.period) : ''
                        }}</DialogTitle
                    ></DialogHeader
                >
                <div
                    v-for="employee in detail?.details"
                    :key="employee.employee_id"
                    class="flex justify-between gap-3 border-b py-2 text-sm"
                >
                    <span>{{ employee.name }}</span
                    ><span>{{ formatRupiah(employee.salary) }}</span>
                </div>
                <p class="text-right font-bold">
                    Total {{ formatRupiah(detail?.total_amount ?? 0) }}
                </p>
            </DialogContent>
        </Dialog>
        <ConfirmDialog
            :open="deleting !== null"
            :title="`Hapus ${deleting?.name}?`"
            description="Data karyawan dihapus. Akun loginnya tetap ada di Kelola User. Riwayat gaji dan pengeluaran yang sudah dicatat tetap tersimpan."
            destructive
            confirm-text="Hapus"
            :processing="deleteForm.processing"
            @update:open="(value) => !value && (deleting = null)"
            @confirm="remove"
        />
        <ConfirmDialog
            :open="confirming !== null"
            :title="confirmText.title"
            :description="confirmText.description"
            :confirm-text="confirmText.action"
            :destructive="
                confirming?.type !== 'toggle' ||
                !!confirming?.employee.account?.is_active
            "
            :processing="busy"
            @update:open="(v) => !v && !busy && (confirming = null)"
            @confirm="runConfirm"
        />
        <ConfirmDialog
            v-model:open="confirmPayroll"
            :title="`Catat gaji ${periodLabel(payroll.period)}?`"
            :description="`${summary.active_count} karyawan aktif · ${formatRupiah(summary.total_salary)} akan dicatat sebagai pengeluaran hari ini. Periode ini hanya bisa dicatat sekali.`"
            confirm-text="Catat gaji"
            :processing="payroll.processing"
            @confirm="runPayroll"
        />
    </div>
</template>
