<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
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
import { TableCell, TableFooter, TableRow } from '@/components/ui/table';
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
        <section class="rounded-xl bg-card p-4 shadow-sm">
            <DataTable
                :columns="columns"
                :data="employees"
                empty-text="Belum ada karyawan."
            >
                <template #footer>
                    <TableFooter>
                        <TableRow>
                            <TableCell :colspan="2"
                                >TOTAL GAJI ({{ summary.active_count }} karyawan
                                aktif)</TableCell
                            >
                            <TableCell class="text-right">{{
                                formatRupiah(summary.total_salary)
                            }}</TableCell>
                            <TableCell :colspan="3" />
                        </TableRow>
                    </TableFooter>
                </template>
            </DataTable>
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
