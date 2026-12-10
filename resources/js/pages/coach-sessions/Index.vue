<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Pencil, Plus, Trash2 } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, ref } from 'vue';
import CoachAnalytics from '@/components/app/coaching/CoachAnalytics.vue';
import ConfirmDialog from '@/components/app/ConfirmDialog.vue';
import CustomerCombobox from '@/components/app/CustomerCombobox.vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import { schedule as reservationSchedule } from '@/routes/reservations';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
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
import { Textarea } from '@/components/ui/textarea';
import { useEnums } from '@/composables/useEnums';
import { useSettingsHours } from '@/composables/useSettingsHours';
import { useCoachSessionQuote } from '@/composables/useCoachSessionQuote';
import { MONTHS_ID, formatDate, formatHour, formatRupiah } from '@/lib/format';
import {
    complete,
    destroy,
    index,
    store,
    update,
} from '@/routes/coach-sessions';
import type { Paginated } from '@/types';
import type { CoachAnalytics as CoachAnalyticsData } from '@/types/coach-analytics';

type Row = {
    id: number;
    date: string;
    start_hour: number;
    duration_minutes: number;
    coach_id: number;
    coach_name: string;
    customer_id: number | null;
    customer_name: string;
    court_id: number | null;
    court_name: string | null;
    reservation_code: string | null;
    reservation_status: App.Enums.ReservationStatus | null;
    status: App.Enums.CoachSessionStatus;
    notes: string | null;
    amount: number;
    booking_managed: boolean;
    participant_count: number;
    participant_rate_snapshot: number | null;
    fee: number;
    can_complete: boolean;
};
type CoachOption = {
    id: number;
    name: string;
    rate_per_hour: number;
    fee_per_hour: number;
    is_active: boolean;
};

const props = defineProps<{
    sessions: Row[];
    /** Info halaman tabel (25 sesi per halaman). */
    pagination: Omit<Paginated<Row>, 'data'>;
    summary: { count: number; revenue: number; fee: number; margin: number };
    filters: {
        month: string;
        coach: number | null;
        analytics: 'month' | 'all';
    };
    analytics: CoachAnalyticsData;
    coaches: CoachOption[];
    courts: { id: number; name: string }[];
    canManage: boolean;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'Sesi Coach', href: index() }] },
});

const { options } = useEnums();
const { openHour, closeHour } = useSettingsHours();

// ---------- Filter ----------
const month = ref(props.filters.month);
const coachFilter = ref(props.filters.coach ? String(props.filters.coach) : '');
const analyticsScope = ref(props.filters.analytics);
const periodLabel = computed(() => {
    const [year, monthNumber] = month.value.split('-').map(Number);

    return analyticsScope.value === 'all'
        ? 'Semua waktu'
        : `${MONTHS_ID[(monthNumber || 1) - 1]} ${year}`;
});
const apply = () =>
    router.get(
        index().url,
        {
            month: month.value,
            ...(coachFilter.value ? { coach: coachFilter.value } : {}),
            ...(analyticsScope.value === 'all' ? { analytics: 'all' } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
function setScope(value: 'month' | 'all'): void {
    analyticsScope.value = value;
    apply();
}

// ---------- Form ----------
const open = ref(false);
const editing = ref<Row | null>(null);
const today = new Date();
const todayKey = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

const form = useForm({
    date: todayKey,
    start_hour: 16,
    duration_minutes: 60,
    coach_id: null as number | null,
    customer_id: null as number | null,
    customer_name: '',
    customer_phone: '',
    court_id: null as number | null,
    status: 'scheduled' as App.Enums.CoachSessionStatus,
    notes: '',
});

const activeCoaches = computed(() =>
    props.coaches.filter(
        (c) => c.is_active || c.id === editing.value?.coach_id,
    ),
);
const { quote: preview, error: quoteError } = useCoachSessionQuote(() => ({
    coach_id: form.coach_id,
    duration_minutes: form.duration_minutes,
    except_id: editing.value?.id ?? null,
}));
const hours = computed(() =>
    Array.from(
        { length: closeHour.value - openHour.value },
        (_, i) => openHour.value + i,
    ),
);

function openForm(row: Row | null = null): void {
    editing.value = row;
    form.clearErrors();
    Object.assign(form, {
        date: row?.date ?? todayKey,
        start_hour: row?.start_hour ?? 16,
        duration_minutes: row?.duration_minutes ?? 60,
        coach_id: row?.coach_id ?? activeCoaches.value[0]?.id ?? null,
        customer_id: row?.customer_id ?? null,
        customer_name: row?.customer_name ?? '',
        customer_phone: '',
        court_id: row?.court_id ?? null,
        status: row?.status ?? 'scheduled',
        notes: row?.notes ?? '',
    });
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

function markComplete(row: Row): void {
    router.post(complete(row.id).url, {}, { preserveScroll: true });
}

const deleting = ref<Row | null>(null);

function confirmDelete(): void {
    if (deleting.value) {
        router.delete(destroy(deleting.value.id).url, {
            preserveScroll: true,
            onFinish: () => (deleting.value = null),
        });
    }
}

const columns: ColumnDef<Row, unknown>[] = [
    {
        header: 'Jenis tarif',
        cell: ({ row }) =>
            row.original.booking_managed
                ? `${row.original.participant_count} peserta · per sesi`
                : 'Per jam',
    },
    {
        header: 'Tanggal',
        cell: ({ row }) =>
            h(
                'span',
                { class: 'whitespace-nowrap' },
                formatDate(row.original.date),
            ),
    },
    {
        header: 'Jam',
        cell: ({ row }) =>
            `${formatHour(row.original.start_hour)} · ${row.original.duration_minutes / 60} jam`,
    },
    { header: 'Coach', cell: ({ row }) => row.original.coach_name },
    { header: 'Murid', cell: ({ row }) => row.original.customer_name },
    {
        header: 'Lapangan',
        cell: ({ row }) =>
            row.original.court_name
                ? h('div', [
                      row.original.court_name,
                      h(
                          'div',
                          { class: 'text-xs text-muted-foreground' },
                          row.original.reservation_code ?? '',
                      ),
                  ])
                : '-',
    },
    {
        header: 'Tarif',
        cell: ({ row }) => h(MoneyText, { value: row.original.amount }),
        meta: { align: 'right' },
    },
    {
        header: 'Fee',
        cell: ({ row }) => h(MoneyText, { value: row.original.fee }),
        meta: { align: 'right' },
    },
    {
        header: 'Margin',
        cell: ({ row }) =>
            h(
                'b',
                h(MoneyText, { value: row.original.amount - row.original.fee }),
            ),
        meta: { align: 'right' },
    },
    {
        header: 'Status',
        cell: ({ row }) =>
            h(StatusBadge, {
                enumKey: 'coachSessionStatus',
                value: row.original.status,
            }),
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) =>
            h('div', { class: 'flex justify-end gap-1' }, [
                row.original.can_complete
                    ? h(
                          Button,
                          {
                              size: 'sm',
                              variant: 'outline',
                              onClick: () => markComplete(row.original),
                          },
                          () => [h(CheckCircle2), 'Selesai'],
                      )
                    : null,
                props.canManage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Ubah',
                              onClick: () => openForm(row.original),
                          },
                          () => h(Pencil),
                      )
                    : null,
                props.canManage
                    ? h(
                          Button,
                          {
                              variant: 'outline',
                              size: 'icon-sm',
                              'aria-label': 'Hapus',
                              onClick: () => (deleting.value = row.original),
                          },
                          () => h(Trash2, { class: 'text-destructive' }),
                      )
                    : null,
            ]),
    },
];

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head title="Sesi Coach" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Sesi Coach"
            description="Booking coaching dibuat dari Jadwal Lapangan dengan tarif per peserta per sesi. Daftar ini untuk pelaksanaan sesi dan pencatatan fee coach."
        >
            <Button
                v-if="canManage"
                class="bg-brand-gradient"
                :disabled="!activeCoaches.length"
                as-child
            >
                <a :href="reservationSchedule({ query: { coaching: 1 } }).url"
                    ><Plus /> Booking dengan coach</a
                >
            </Button>
        </PageHeader>

        <CoachAnalytics
            :data="analytics"
            :scope="analyticsScope"
            :period-label="periodLabel"
            @update:scope="setScope"
        />

        <section class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <Input
                    v-model="month"
                    type="month"
                    class="h-9 w-40"
                    @change="apply"
                />
                <select
                    v-if="coaches.length > 1"
                    v-model="coachFilter"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    @change="apply"
                >
                    <option value="">Semua coach</option>
                    <option
                        v-for="c in coaches"
                        :key="c.id"
                        :value="String(c.id)"
                    >
                        {{ c.name }}
                    </option>
                </select>
                <span
                    class="ml-auto rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                >
                    {{ summary.count }} sesi · omset
                    {{ formatRupiah(summary.revenue) }} · fee
                    {{ formatRupiah(summary.fee) }} · margin
                    {{ formatRupiah(summary.margin) }}
                </span>
            </div>
            <DataTable
                :columns="columns"
                :data="sessions"
                empty-text="Belum ada sesi coach bulan ini."
            />
            <PaginationBar :paginator="pagination" />
        </section>

        <Dialog v-model:open="open">
            <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>{{
                        editing ? 'Ubah sesi coach' : 'Sesi coach baru'
                    }}</DialogTitle>
                    <DialogDescription>
                        Bila memilih lapangan, reservasi lapangan dibuat
                        otomatis & ditagih terpisah dengan harga normal.
                    </DialogDescription>
                </DialogHeader>
                <form
                    id="session-form"
                    class="grid gap-3 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <p
                        v-if="editing?.booking_managed"
                        class="rounded-lg border bg-muted/30 p-3 text-sm sm:col-span-2"
                    >
                        Coaching terhubung booking
                        {{ editing.reservation_code }}. Coach, peserta dan
                        jadwal diubah melalui Reservasi; status dan catatan
                        dapat diubah di sini.
                    </p>
                    <div class="grid gap-1.5">
                        <Label for="s_date">Tanggal</Label>
                        <Input
                            id="s_date"
                            v-model="form.date"
                            type="date"
                            :disabled="editing?.booking_managed"
                        />
                        <InputError :message="form.errors.date" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="s_coach">Coach</Label>
                        <select
                            id="s_coach"
                            :disabled="editing?.booking_managed"
                            v-model.number="form.coach_id"
                            :class="selectClass"
                        >
                            <option
                                v-for="c in activeCoaches"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }} ({{
                                    formatRupiah(c.rate_per_hour)
                                }}/jam)
                            </option>
                        </select>
                        <InputError :message="form.errors.coach_id" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="s_start">Jam mulai</Label>
                        <select
                            id="s_start"
                            :disabled="editing?.booking_managed"
                            v-model.number="form.start_hour"
                            :class="selectClass"
                        >
                            <option v-for="h in hours" :key="h" :value="h">
                                {{ formatHour(h) }}
                            </option>
                        </select>
                        <InputError :message="form.errors.start_hour" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="s_dur">Durasi</Label>
                        <select
                            id="s_dur"
                            :disabled="editing?.booking_managed"
                            v-model.number="form.duration_minutes"
                            :class="selectClass"
                        >
                            <option :value="60">1 jam</option>
                            <option :value="90">1,5 jam</option>
                            <option :value="120">2 jam</option>
                            <option :value="180">3 jam</option>
                            <option :value="240">4 jam</option>
                        </select>
                        <InputError :message="form.errors.duration_minutes" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="s_customer">Murid</Label>
                        <CustomerCombobox
                            :disabled="editing?.booking_managed"
                            id="s_customer"
                            v-model:customer-id="form.customer_id"
                            v-model:name="form.customer_name"
                            v-model:phone="form.customer_phone"
                        />
                        <InputError :message="form.errors.customer_name" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="s_court">Lapangan</Label>
                        <select
                            id="s_court"
                            :disabled="editing?.booking_managed"
                            v-model="form.court_id"
                            :class="selectClass"
                        >
                            <option :value="null">— tanpa lapangan —</option>
                            <option
                                v-for="c in courts"
                                :key="c.id"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select>
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="s_status">Status</Label>
                        <select
                            id="s_status"
                            v-model="form.status"
                            :class="selectClass"
                        >
                            <option
                                v-for="o in options('coachSessionStatus')"
                                :key="o.value"
                                :value="o.value"
                            >
                                {{ o.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.status" />
                    </div>
                    <div class="grid gap-1.5 sm:col-span-2">
                        <Label for="s_notes">Catatan</Label>
                        <Textarea id="s_notes" v-model="form.notes" rows="2" />
                    </div>
                    <div
                        v-if="preview"
                        class="rounded-lg border-[1.5px] border-dashed border-success bg-success-soft px-4 py-2.5 text-sm text-brand-deep sm:col-span-2 dark:text-success-strong"
                    >
                        Customer bayar <b>{{ formatRupiah(preview.pay) }}</b> ·
                        fee coach <b>{{ formatRupiah(preview.fee) }}</b> ·
                        margin klub
                        <b>{{ formatRupiah(preview.margin) }}</b>
                    </div>
                    <p
                        v-if="quoteError"
                        class="text-sm text-destructive sm:col-span-2"
                    >
                        {{ quoteError }}
                    </p>
                </form>
                <DialogFooter>
                    <Button variant="outline" @click="open = false"
                        >Batal</Button
                    >
                    <Button
                        type="submit"
                        form="session-form"
                        :disabled="form.processing"
                        >Simpan sesi</Button
                    >
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <ConfirmDialog
            :open="deleting !== null"
            title="Hapus sesi ini?"
            :description="
                deleting?.booking_managed
                    ? 'Coaching dan entri keuangannya dihapus. Booking lapangan tetap tersimpan.'
                    : 'Entri keuangan sesi ikut dihapus dan reservasi lapangan terkait dibatalkan.'
            "
            confirm-text="Hapus"
            destructive
            @update:open="(v) => !v && (deleting = null)"
            @confirm="confirmDelete"
        />
    </div>
</template>
