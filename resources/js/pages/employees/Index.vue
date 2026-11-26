<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { ChevronRight, LayoutGrid, Table2 } from '@lucide/vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { useInitials } from '@/composables/useInitials';
import { computed, h, ref } from 'vue';
import type { ColumnDef } from '@tanstack/vue-table';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import PageHeader from '@/components/app/PageHeader.vue';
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
import { formatDate, formatRupiah, MONTHS_ID } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/employees';
import { store as postPayroll } from '@/routes/payroll';

type Employee = {
    id: number;
    name: string;
    position: string;
    monthly_salary: number;
    start_date: string;
    is_active: boolean;
};
type PayrollRun = {
    id: number;
    period: string;
    total_amount: number;
    employee_count: number;
    posted_by: string | null;
    posted_on: string | null;
    details: { employee_id: number; name: string; salary: number }[];
};
const props = defineProps<{
    employees: Employee[];
    summary: { active_count: number; total_salary: number };
    payrollRuns: PayrollRun[];
    defaults: { period: string; start_date: string };
    can: { manage: boolean; runPayroll: boolean };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Karyawan', href: index() }] },
});
const { getInitials } = useInitials();
const view = ref<'cards' | 'table'>('cards');
const lastRun = computed(() => props.payrollRuns[0]);
const open = ref(false);
const editing = ref<Employee | null>(null);
const deleting = ref<Employee | null>(null);
const detail = ref<PayrollRun | null>(null);
const confirmPayroll = ref(false);
const form = useForm({
    name: '',
    position: '',
    monthly_salary: null as number | null,
    start_date: '',
    is_active: true,
});
const deleteForm = useForm({});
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
function openForm(employee: Employee | null = null): void {
    editing.value = employee;
    form.clearErrors();
    Object.assign(form, {
        name: employee?.name ?? '',
        position: employee?.position ?? '',
        monthly_salary: employee?.monthly_salary ?? null,
        start_date: employee?.start_date ?? props.defaults.start_date,
        is_active: employee?.is_active ?? true,
    });
    open.value = true;
}
function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => (open.value = false),
    };
    if (editing.value) form.put(update(editing.value.id).url, options);
    else form.post(store().url, options);
}
function remove(): void {
    if (!deleting.value || deleteForm.processing) return;
    deleteForm.delete(destroy(deleting.value.id).url, {
        preserveScroll: true,
        onFinish: () => (deleting.value = null),
    });
}
function runPayroll(): void {
    if (payrollDisabled.value) return;
    payroll.post(postPayroll().url, {
        preserveScroll: true,
        onFinish: () => (confirmPayroll.value = false),
    });
}
const columns: ColumnDef<Employee, unknown>[] = [
    { header: 'Nama', accessorKey: 'name' },
    { header: 'Posisi', accessorKey: 'position' },
    {
        header: 'Gaji/Bulan',
        cell: ({ row }) => formatRupiah(row.original.monthly_salary),
        meta: { align: 'right' },
    },
    { header: 'Mulai', cell: ({ row }) => formatDate(row.original.start_date) },
    {
        header: 'Status',
        cell: ({ row }) => (row.original.is_active ? 'Aktif' : 'Nonaktif'),
    },
    {
        id: 'actions',
        header: 'Aksi',
        cell: ({ row }) =>
            props.can.manage
                ? h('div', { class: 'flex justify-end gap-1' }, [
                      h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              onClick: () => openForm(row.original),
                          },
                          () => 'Ubah',
                      ),
                      h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              class: 'text-destructive',
                              onClick: () => (deleting.value = row.original),
                          },
                          () => 'Hapus',
                      ),
                  ])
                : null,
    },
];
</script>

<template>
    <Head title="Karyawan & Payroll" />
    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Karyawan & Payroll"
            description="Data karyawan, gaji bulanan, dan riwayat pencatatan gaji."
        >
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
                >Tambah karyawan</Button
            >
        </PageHeader>
        <dl class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-xl border bg-card p-4">
                <dt class="text-sm text-muted-foreground">Karyawan aktif</dt>
                <dd class="mt-1 text-xl font-bold">
                    {{ summary.active_count }}
                </dd>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <dt class="text-sm text-muted-foreground">
                    Total gaji aktif per bulan
                </dt>
                <dd class="mt-1 text-xl font-bold">
                    {{ formatRupiah(summary.total_salary) }}
                </dd>
            </div>
            <div class="rounded-xl border bg-card p-4">
                <dt class="text-sm text-muted-foreground">
                    Gaji terakhir dicatat
                </dt>
                <dd class="mt-1 text-xl font-bold">
                    {{
                        lastRun ? periodLabel(lastRun.period) : 'Belum dicatat'
                    }}
                </dd>
                <dd
                    v-if="lastRun?.posted_on"
                    class="text-sm text-muted-foreground"
                >
                    {{ formatDate(lastRun.posted_on) }}
                </dd>
            </div>
        </dl>
        <section class="min-w-0 space-y-4 rounded-xl border bg-card p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-bold">Daftar karyawan</h2>
                <div
                    v-if="employees.length"
                    class="flex gap-1"
                    role="group"
                    aria-label="Tampilan karyawan"
                >
                    <Button
                        size="sm"
                        :variant="view === 'cards' ? 'secondary' : 'ghost'"
                        :aria-pressed="view === 'cards'"
                        @click="view = 'cards'"
                        ><LayoutGrid /> Kartu</Button
                    >
                    <Button
                        size="sm"
                        :variant="view === 'table' ? 'secondary' : 'ghost'"
                        :aria-pressed="view === 'table'"
                        @click="view = 'table'"
                        ><Table2 /> Tabel</Button
                    >
                </div>
            </div>
            <p
                v-if="!employees.length"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                Belum ada karyawan.
            </p>
            <DataTable
                v-else-if="view === 'table'"
                :columns="columns"
                :data="employees"
            />
            <div v-else class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="employee in employees"
                    :key="employee.id"
                    class="flex min-w-0 flex-col gap-3 rounded-lg border p-4"
                >
                    <header class="flex items-start gap-3">
                        <span
                            class="grid size-11 shrink-0 place-items-center rounded-full bg-info-soft font-bold text-info"
                            aria-hidden="true"
                            >{{ getInitials(employee.name) }}</span
                        >
                        <div class="min-w-0">
                            <h3 class="font-bold break-words">
                                {{ employee.name }}
                            </h3>
                            <p
                                class="text-sm break-words text-muted-foreground"
                            >
                                {{ employee.position }}
                            </p>
                        </div>
                    </header>
                    <dl
                        class="grid grid-cols-2 gap-2 rounded-lg bg-muted/60 p-3 text-sm"
                    >
                        <div class="min-w-0">
                            <dt class="text-xs text-muted-foreground">
                                Gaji/bulan
                            </dt>
                            <dd class="font-semibold break-words">
                                {{ formatRupiah(employee.monthly_salary) }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-muted-foreground">
                                Mulai kerja
                            </dt>
                            <dd class="font-semibold">
                                {{ formatDate(employee.start_date) }}
                            </dd>
                        </div>
                    </dl>
                    <div class="mt-auto flex flex-wrap items-center gap-2">
                        <StatusBadge
                            :label="employee.is_active ? 'Aktif' : 'Nonaktif'"
                            :color="employee.is_active ? 'success' : 'muted'"
                        />
                        <div v-if="can.manage" class="ml-auto flex gap-1">
                            <Button
                                size="sm"
                                variant="outline"
                                @click="openForm(employee)"
                                >Ubah</Button
                            >
                            <Button
                                size="sm"
                                variant="outline"
                                class="text-destructive"
                                @click="deleting = employee"
                                >Hapus</Button
                            >
                        </div>
                    </div>
                </article>
            </div>
        </section>
        <section
            v-if="can.runPayroll"
            class="space-y-4 rounded-xl border bg-card p-4"
        >
            <h2 class="font-bold">Catat gaji ke Pengeluaran</h2>
            <div class="grid items-start gap-3 md:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="payroll_period">Periode gaji</Label>
                    <Input
                        id="payroll_period"
                        v-model="payroll.period"
                        type="month"
                        class="max-w-56"
                        :disabled="payroll.processing"
                        @update:model-value="payroll.clearErrors()"
                    />
                    <InputError :message="payroll.errors.period" />
                    <p
                        v-if="alreadyPosted"
                        role="status"
                        class="text-sm text-success-strong"
                    >
                        Gaji {{ periodLabel(payroll.period) }} sudah dicatat.
                    </p>
                </div>
                <div
                    v-if="payroll.period && !alreadyPosted"
                    class="rounded-lg bg-muted/60 p-3"
                >
                    <p class="text-xs text-muted-foreground">
                        Pratinjau {{ periodLabel(payroll.period) }}
                    </p>
                    <p class="mt-1 font-bold">
                        {{ formatRupiah(summary.total_salary) }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ summary.active_count }} karyawan aktif
                    </p>
                </div>
            </div>
            <p
                v-if="!alreadyPosted && summary.total_salary === 0"
                class="text-sm text-muted-foreground"
            >
                Tambahkan karyawan aktif dengan gaji untuk mencatat pengeluaran.
            </p>
            <p v-else-if="!alreadyPosted" class="text-sm text-muted-foreground">
                Pratinjau memakai gaji karyawan yang aktif saat ini. Pengeluaran
                akan dicatat dengan tanggal hari ini.
            </p>
            <Button :disabled="payrollDisabled" @click="confirmPayroll = true"
                >Catat gaji ke Pengeluaran</Button
            >
        </section>
        <section class="space-y-4 rounded-xl border bg-card p-4">
            <h2 class="font-bold">Riwayat pencatatan gaji</h2>
            <p
                v-if="!payrollRuns.length"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                Belum ada gaji yang dicatat.
            </p>
            <ol v-else class="ml-2 space-y-3 border-l pl-4">
                <li v-for="run in payrollRuns" :key="run.id" class="relative">
                    <span
                        class="absolute top-5 -left-[21px] size-2.5 rounded-full border-2 border-card bg-info"
                        aria-hidden="true"
                    />
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-lg border p-3 text-left hover:bg-muted/40 focus-visible:outline-2 focus-visible:outline-ring"
                        @click="detail = run"
                    >
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold">{{
                                periodLabel(run.period)
                            }}</span>
                            <span
                                class="block text-sm break-words text-muted-foreground"
                                >{{ formatDate(run.posted_on)
                                }}<template v-if="run.posted_by">
                                    · {{ run.posted_by }}</template
                                ></span
                            >
                            <span class="block text-xs text-muted-foreground"
                                >{{ run.employee_count }} karyawan</span
                            >
                        </span>
                        <span class="text-sm font-semibold break-words">{{
                            formatRupiah(run.total_amount)
                        }}</span>
                        <ChevronRight
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </button>
                </li>
            </ol>
        </section>
        <Dialog v-model:open="open">
            <DialogContent>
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
            description="Data karyawan dihapus. Riwayat gaji dan pengeluaran yang sudah dicatat tetap tersimpan."
            destructive
            confirm-text="Hapus"
            :processing="deleteForm.processing"
            @update:open="(value) => !value && (deleting = null)"
            @confirm="remove"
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
