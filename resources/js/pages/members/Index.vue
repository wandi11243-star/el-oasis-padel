<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { h, reactive, ref } from 'vue';
import { Banknote, Download, IdCard, Users } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import CustomerCombobox from '@/components/app/CustomerCombobox.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyInput from '@/components/app/MoneyInput.vue';
import RecordLink from '@/components/app/RecordLink.vue';
import CustomerMembershipTabs from '@/components/app/CustomerMembershipTabs.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import KpiCard from '@/components/app/KpiCard.vue';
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
import { usePermission } from '@/composables/usePermission';
import { formatDate, formatDuration, formatRupiah } from '@/lib/format';
import { show as showCustomer } from '@/routes/customers';
import {
    customerSearch,
    destroy,
    exportMethod as exportMembership,
    index,
    renew,
    store,
    update,
} from '@/routes/members';
import type { Paginated } from '@/types';
import type { CoachUsage, CustomerActivity } from '@/types/customer-activity';

type Period = {
    id: number;
    period_start: string;
    period_end: string;
    amount: number;
    kind: string;
    is_paid: boolean;
};
type Row = CustomerActivity & {
    favorite_coach: CoachUsage | null;
    id: number;
    customer_id: number;
    name: string;
    phone: string | null;
    monthly_fee: number;
    start_date: string;
    end_date: string;
    is_active: boolean;
    periods: Period[];
};
const props = defineProps<{
    members: Paginated<Row>;
    filters: { q: string | null; sort: Sort };
    summary: { active: number; total: number; potential: number };
    defaults: { monthly_fee: number; start_date: string };
    can: { manage: boolean; renew: boolean };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'Member', href: index() }] },
});
const { can: hasPermission } = usePermission();
type Sort = 'newest' | 'visits' | 'play_minutes' | 'last_visit';
const filter = reactive({ q: props.filters.q ?? '', sort: props.filters.sort });
const sorts: { value: Sort; label: string }[] = [
    { value: 'newest', label: 'Member terbaru' },
    { value: 'visits', label: 'Paling sering datang' },
    { value: 'play_minutes', label: 'Paling lama main' },
    { value: 'last_visit', label: 'Terakhir datang' },
];
/** Cari & urutkan di server; hanya satu halaman (25 member) yang dikirim. */
function search(): void {
    router.get(
        index().url,
        {
            ...(filter.q ? { q: filter.q } : {}),
            ...(filter.sort !== 'newest' ? { sort: filter.sort } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
const open = ref(false);
const editing = ref<Row | null>(null);
const history = ref<Row | null>(null);
const confirm = ref<{ type: 'renew' | 'delete'; row: Row } | null>(null);
const busy = ref(false);
const error = ref('');
const form = useForm({
    customer_id: null as number | null,
    customer_name: '',
    customer_phone: '',
    monthly_fee: null as number | null,
    start_date: '',
    end_date: '',
    record_first_payment: false,
});
function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    Object.assign(form, {
        customer_id: row?.customer_id ?? null,
        customer_name: row?.name ?? '',
        customer_phone: row?.phone ?? '',
        monthly_fee: row?.monthly_fee ?? props.defaults.monthly_fee,
        start_date: row?.start_date ?? props.defaults.start_date,
        end_date: row?.end_date ?? '',
        record_first_payment: false,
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
function runConfirm(): void {
    if (!confirm.value || busy.value) return;
    busy.value = true;
    const options = {
        preserveScroll: true,
        onError: (errors: Record<string, string>) => {
            error.value = Object.values(errors).join(' ');
        },
        onSuccess: () => {
            error.value = '';
        },
        onFinish: () => {
            busy.value = false;
            confirm.value = null;
        },
    };
    if (confirm.value.type === 'renew')
        router.post(renew(confirm.value.row.id).url, {}, options);
    else router.delete(destroy(confirm.value.row.id).url, options);
}
const openCustomer = hasPermission('customer.view')
    ? (row: Row) => router.visit(showCustomer(row.customer_id).url)
    : undefined;

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Nama',
        cell: ({ row }) =>
            hasPermission('customer.view')
                ? h(
                      RecordLink,
                      { href: showCustomer(row.original.customer_id).url },
                      () => row.original.name,
                  )
                : row.original.name,
    },
    { header: 'HP', cell: ({ row }) => row.original.phone ?? '—' },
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
        cell: ({ row }) => formatDate(row.original.last_visit),
    },
    {
        header: 'Biaya/Bulan',
        cell: ({ row }) => formatRupiah(row.original.monthly_fee),
        meta: { align: 'right' },
    },
    { header: 'Mulai', cell: ({ row }) => formatDate(row.original.start_date) },
    {
        header: 'Aktif sampai',
        cell: ({ row }) => formatDate(row.original.end_date),
    },
    {
        header: 'Status',
        cell: ({ row }) =>
            h(
                'span',
                {
                    class: row.original.is_active
                        ? 'rounded-full bg-success-soft px-2 py-1 text-success-strong'
                        : 'rounded-full bg-muted px-2 py-1 text-muted-foreground',
                },
                row.original.is_active ? 'Aktif' : 'Expired',
            ),
    },
    {
        id: 'actions',
        header: 'Aksi',
        cell: ({ row }) =>
            h('div', { class: 'flex justify-end gap-1' }, [
                h(
                    Button,
                    {
                        variant: 'outline',
                        size: 'sm',
                        onClick: () => (history.value = row.original),
                    },
                    () => 'Riwayat',
                ),
                props.can.renew
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              onClick: () =>
                                  (confirm.value = {
                                      type: 'renew',
                                      row: row.original,
                                  }),
                          },
                          () => 'Perpanjang',
                      )
                    : null,
                props.can.manage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              onClick: () => openForm(row.original),
                          },
                          () => 'Ubah',
                      )
                    : null,
                props.can.manage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'sm',
                              class: 'text-destructive',
                              onClick: () =>
                                  (confirm.value = {
                                      type: 'delete',
                                      row: row.original,
                                  }),
                          },
                          () => 'Hapus',
                      )
                    : null,
            ]),
    },
];
</script>

<template>
    <Head title="Member & Komunitas" />
    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Member & Komunitas"
            description="Membership: keanggotaan bulanan dan riwayat pembayarannya."
        >
            <Button
                v-if="hasPermission('report.export')"
                variant="outline"
                as-child
            >
                <a :href="exportMembership().url"><Download /> Ekspor Excel</a>
            </Button>
            <Button
                v-if="can.manage"
                class="bg-brand-gradient"
                @click="openForm()"
                >Daftar member</Button
            > </PageHeader
        ><CustomerMembershipTabs active="members" />
        <details class="rounded-xl border bg-card p-4 text-sm">
            <summary class="disclosure-button font-semibold">
                Cara kerja membership
            </summary>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-muted-foreground">
                <li>
                    Membership dibayar per bulan oleh setiap orang yang
                    terdaftar sebagai member.
                </li>
                <li>
                    Saat mendaftar, centang pencatatan pembayaran pertama jika
                    uangnya sudah diterima.
                </li>
                <li>
                    Setelah pembayaran berikutnya diterima, klik Perpanjang.
                    Sistem menambah satu bulan dan mencatat pembayaran ke
                    pendapatan.
                </li>
                <li>
                    Potensi membership adalah total biaya bulanan member aktif.
                    Pembayaran yang sudah tercatat bisa dicek di Riwayat
                    membership.
                </li>
            </ul>
        </details>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-3">
            <KpiCard
                :icon="IdCard"
                tone="success"
                label="Member aktif"
                :value="summary.active"
                sub="membership masih berlaku"
            />
            <KpiCard
                :icon="Users"
                label="Total data member"
                :value="summary.total"
                sub="termasuk yang berakhir"
            />
            <KpiCard
                :icon="Banknote"
                tone="info"
                label="Potensi membership"
                :value="formatRupiah(summary.potential)"
                sub="per bulan dari member aktif"
                class="col-span-2 lg:col-span-1"
            />
        </div>
        <section class="rounded-xl bg-card p-4 shadow-sm">
            <form
                class="mb-4 flex flex-wrap items-center gap-2 text-sm"
                @submit.prevent="search"
            >
                <Input
                    v-model="filter.q"
                    placeholder="Cari nama / no. HP…"
                    class="h-9 max-w-xs"
                    aria-label="Cari member"
                />
                <Button type="submit" variant="outline">Cari</Button>
                <select
                    v-model="filter.sort"
                    class="h-9 rounded-md border border-input bg-card px-3 text-sm sm:ml-auto"
                    aria-label="Urutkan"
                    @change="search"
                >
                    <option v-for="s in sorts" :key="s.value" :value="s.value">
                        {{ s.label }}
                    </option>
                </select>
            </form>
            <p v-if="error" role="alert" class="mb-3 text-sm text-destructive">
                {{ error }}
            </p>
            <DataTable
                :row-action="openCustomer"
                :columns="columns"
                :data="members.data"
                :empty-text="
                    filters.q
                        ? 'Tidak ada member yang cocok.'
                        : 'Belum ada member terdaftar.'
                "
            />
            <PaginationBar :paginator="members" />
        </section>
        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto">
                <DialogHeader
                    ><DialogTitle>{{
                        editing ? 'Ubah member' : 'Daftar member'
                    }}</DialogTitle></DialogHeader
                >
                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="grid gap-1.5">
                        <Label for="member_customer">Pelanggan</Label>
                        <CustomerCombobox
                            :search-url="customerSearch().url"
                            id="member_customer"
                            v-model:customer-id="form.customer_id"
                            v-model:name="form.customer_name"
                            v-model:phone="form.customer_phone"
                        />
                        <InputError
                            :message="
                                form.errors.customer_id ??
                                form.errors.customer_name
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="member_phone">No. HP</Label>
                        <Input
                            id="member_phone"
                            v-model="form.customer_phone"
                            :disabled="form.customer_id !== null"
                        />
                        <InputError :message="form.errors.customer_phone" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="member_fee"
                            >Biaya membership per bulan</Label
                        >
                        <MoneyInput
                            id="member_fee"
                            v-model="form.monthly_fee"
                        />
                        <InputError :message="form.errors.monthly_fee" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="member_start">Mulai</Label>
                        <Input
                            id="member_start"
                            v-model="form.start_date"
                            type="date"
                        />
                        <InputError :message="form.errors.start_date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="member_end">Aktif sampai</Label>
                        <Input
                            id="member_end"
                            v-model="form.end_date"
                            type="date"
                        />
                        <p
                            v-if="!editing"
                            class="text-xs text-muted-foreground"
                        >
                            Kosongkan untuk satu bulan sejak tanggal mulai.
                        </p>
                        <InputError :message="form.errors.end_date" />
                    </div>
                    <label
                        v-if="!editing"
                        class="flex items-center gap-2 text-sm"
                        ><input
                            v-model="form.record_first_payment"
                            type="checkbox"
                        />
                        Catat pembayaran bulan pertama ke pendapatan</label
                    >
                    <InputError :message="form.errors.record_first_payment" />
                    <p v-if="editing" class="text-sm text-muted-foreground">
                        Perubahan tidak mengubah riwayat periode dan pendapatan
                        yang sudah tercatat.
                    </p>
                    <div class="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="open = false"
                            >Batal</Button
                        ><Button :disabled="form.processing"
                            >Simpan member</Button
                        >
                    </div>
                </form>
            </DialogContent>
        </Dialog>
        <Dialog
            :open="history !== null"
            @update:open="(value) => !value && (history = null)"
        >
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader
                    ><DialogTitle
                        >Riwayat membership · {{ history?.name }}</DialogTitle
                    ></DialogHeader
                >
                <div
                    v-for="period in history?.periods"
                    :key="period.id"
                    class="rounded-lg border p-3 text-sm"
                >
                    <b>{{
                        period.kind === 'registration'
                            ? 'Pendaftaran'
                            : 'Perpanjangan'
                    }}</b>
                    <p>
                        {{ formatDate(period.period_start) }} –
                        {{ formatDate(period.period_end) }}
                    </p>
                    <p>
                        {{ formatRupiah(period.amount) }} ·
                        {{ period.is_paid ? 'Lunas' : 'Belum dicatat' }}
                    </p>
                </div>
                <p
                    v-if="!history?.periods.length"
                    class="text-sm text-muted-foreground"
                >
                    Belum ada riwayat membership.
                </p>
            </DialogContent>
        </Dialog>
        <ConfirmDialog
            :open="confirm !== null"
            :title="
                confirm?.type === 'renew'
                    ? `Perpanjang ${confirm.row.name}?`
                    : `Hapus ${confirm?.row.name}?`
            "
            :description="
                confirm?.type === 'renew'
                    ? `Perpanjang satu bulan dan catat pendapatan ${formatRupiah(confirm.row.monthly_fee)} hari ini.`
                    : 'Riwayat periode dan entri keuangan terkait juga dihapus.'
            "
            :confirm-text="confirm?.type === 'renew' ? 'Perpanjang' : 'Hapus'"
            :destructive="confirm?.type === 'delete'"
            :processing="busy"
            @update:open="(value) => !value && !busy && (confirm = null)"
            @confirm="runConfirm"
        />
    </div>
</template>
