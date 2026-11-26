<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Ban, MoreHorizontal, Pencil, Trash2, Wallet } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { h, reactive, ref } from 'vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import ReservationActionDialogs from '@/components/app/reservations/ReservationActionDialogs.vue';
import ReservationFormSheet from '@/components/app/reservations/ReservationFormSheet.vue';
import PaymentBadge from '@/components/app/reservations/PaymentBadge.vue';
import type {
    CourtOption,
    CoachingCoachOption,
    ReservationAbilities,
    ReservationAction,
    ReservationRow,
} from '@/components/app/reservations/types';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { useEnums } from '@/composables/useEnums';
import { useSettingsHours } from '@/composables/useSettingsHours';
import { useReservationAttendance } from '@/composables/useReservationAttendance';
import InputError from '@/components/InputError.vue';
import { formatDate, formatHour, formatRupiah } from '@/lib/format';
import { index } from '@/routes/reservations';
import type { Paginated } from '@/types';

const props = defineProps<{
    reservations: Paginated<ReservationRow>;
    filters: {
        mode: 'date' | 'month' | 'all';
        date: string;
        month: string;
        q?: string;
        status?: string;
    };
    summary: { count: number; revenue: number };
    courts: CourtOption[];
    coachingOptions: CoachingCoachOption[];
    communityOptions: { id: number; name: string }[];
    can: ReservationAbilities;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Reservasi', href: index() }],
    },
});

const { options, label } = useEnums();
const { openHour, closeHour } = useSettingsHours();
const { form: attendanceForm, setAttendance } = useReservationAttendance();

const filter = reactive({
    mode: props.filters.mode,
    date: props.filters.date,
    month: props.filters.month,
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
});

function apply(): void {
    const query: Record<string, string> = { mode: filter.mode };

    if (filter.mode === 'date') {
        query.date = filter.date;
    }

    if (filter.mode === 'month') {
        query.month = filter.month;
    }

    if (filter.q) {
        query.q = filter.q;
    }

    if (filter.status) {
        query.status = filter.status;
    }

    router.get(index().url, query, { preserveState: true, replace: true });
}

// Form & aksi
const sheetOpen = ref(false);
const editing = ref<ReservationRow | null>(null);
const action = ref<ReservationAction>(null);

function edit(r: ReservationRow): void {
    editing.value = r;
    sheetOpen.value = true;
}

// Set when "pay" was pressed inside the detail, so it can be shown again.
const payingFromDetail = ref(false);

function act(type: 'pay' | 'cancel' | 'delete', r: ReservationRow): void {
    payingFromDetail.value = type === 'pay' && sheetOpen.value;
    sheetOpen.value = false;
    action.value = { type, reservation: r };
}

function onPaid(id: number): void {
    if (!payingFromDetail.value) return;

    // A status filter may drop the booking from the list; then stay on the list.
    const fresh = props.reservations.data.find((row) => row.id === id);

    if (fresh) edit(fresh);
}

const columns: ColumnDef<ReservationRow, unknown>[] = [
    {
        header: 'Kode',
        cell: ({ row }) =>
            h(
                Button,
                {
                    variant: 'outline',
                    size: 'sm',
                    class: 'font-mono text-xs font-semibold',
                    onClick: () => edit(row.original),
                },
                () => row.original.code,
            ),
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
    { header: 'Lap', cell: ({ row }) => row.original.court_name },
    {
        header: 'Coaching',
        cell: ({ row }) =>
            row.original.coaching
                ? `${row.original.coaching.coach_name}${row.original.coaching.booking_managed ? ` · ${row.original.coaching.participant_count} peserta` : ''}`
                : 'Tanpa coaching',
    },
    {
        header: 'Jam',
        cell: ({ row }) =>
            `${formatHour(row.original.start_hour)} · ${row.original.duration_hours} jam`,
    },
    {
        header: 'Pelanggan',
        cell: ({ row }) =>
            h('div', [
                h('div', { class: 'font-medium' }, row.original.customer_name),
                row.original.customer_phone
                    ? h(
                          'div',
                          { class: 'text-xs text-muted-foreground' },
                          row.original.customer_phone,
                      )
                    : null,
            ]),
    },
    {
        header: 'Sisa',
        cell: ({ row }) =>
            row.original.status === 'cancelled'
                ? '-'
                : h(MoneyText, {
                      value: row.original.remaining_amount,
                      class:
                          row.original.remaining_amount > 0
                              ? 'font-bold text-warning-strong'
                              : '',
                  }),
        meta: { align: 'right' },
    },
    {
        header: 'Pembayaran',
        cell: ({ row }) => h(PaymentBadge, { booking: row.original }),
    },
    {
        header: 'Sumber',
        cell: ({ row }) => label('bookingSource', row.original.source),
    },
    {
        header: 'Raket',
        cell: ({ row }) => row.original.racket_qty || '-',
        meta: { align: 'right' },
    },
    {
        header: 'Total',
        cell: ({ row }) =>
            h('b', h(MoneyText, { value: row.original.total_amount })),
        meta: { align: 'right' },
    },
    {
        header: 'Kehadiran',
        cell: ({ row }) =>
            row.original.attendance
                ? h(StatusBadge, {
                      enumKey: 'attendance',
                      value: row.original.attendance,
                  })
                : 'Belum dicatat',
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) => {
            const r = row.original;
            const active = r.status !== 'cancelled';

            return h(DropdownMenu, () => [
                h(DropdownMenuTrigger, { asChild: true }, () =>
                    h(
                        Button,
                        {
                            variant: 'outline',
                            size: 'icon-sm',
                            'aria-label': 'Aksi',
                        },
                        () => h(MoreHorizontal),
                    ),
                ),
                h(DropdownMenuContent, { align: 'end' }, () =>
                    [
                        h(DropdownMenuItem, { onClick: () => edit(r) }, () => [
                            h(Pencil),
                            props.can.update && active ? 'Ubah' : 'Lihat',
                        ]),
                        ...(props.can.update && active
                            ? (['checked_in', 'no_show'] as const).map(
                                  (value) =>
                                      h(
                                          DropdownMenuItem,
                                          {
                                              disabled:
                                                  attendanceForm.processing ||
                                                  r.attendance === value,
                                              onClick: () =>
                                                  setAttendance(r.id, value),
                                          },
                                          () => label('attendance', value),
                                      ),
                              )
                            : []),
                        props.can.update && active && r.attendance
                            ? h(
                                  DropdownMenuItem,
                                  {
                                      disabled: attendanceForm.processing,
                                      onClick: () => setAttendance(r.id, null),
                                  },
                                  () => 'Reset kehadiran',
                              )
                            : null,
                        props.can.update && active && r.remaining_amount > 0
                            ? h(
                                  DropdownMenuItem,
                                  { onClick: () => act('pay', r) },
                                  () => [h(Wallet), 'Bayar'],
                              )
                            : null,
                        props.can.cancel && active
                            ? h(
                                  DropdownMenuItem,
                                  { onClick: () => act('cancel', r) },
                                  () => [h(Ban), 'Batalkan'],
                              )
                            : null,
                        props.can.delete
                            ? h(
                                  DropdownMenuItem,
                                  {
                                      class: 'text-destructive',
                                      onClick: () => act('delete', r),
                                  },
                                  () => [h(Trash2), 'Hapus'],
                              )
                            : null,
                    ].filter(Boolean),
                ),
            ]);
        },
    },
];

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';
</script>

<template>
    <Head title="Reservasi" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Daftar Reservasi"
            description="Semua booking lapangan — cari, filter, bayar, atau batalkan."
        />

        <div class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <form
                class="mb-4 flex flex-wrap items-center gap-2"
                @submit.prevent="apply"
            >
                <select
                    v-model="filter.mode"
                    :class="selectClass"
                    @change="apply"
                >
                    <option value="date">Per tanggal</option>
                    <option value="month">Per bulan</option>
                    <option value="all">Semua</option>
                </select>
                <Input
                    v-if="filter.mode === 'date'"
                    v-model="filter.date"
                    type="date"
                    class="h-9 w-40"
                    @change="apply"
                />
                <Input
                    v-if="filter.mode === 'month'"
                    v-model="filter.month"
                    type="month"
                    class="h-9 w-40"
                    @change="apply"
                />
                <select
                    v-model="filter.status"
                    :class="selectClass"
                    @change="apply"
                >
                    <option value="">Semua status</option>
                    <option
                        v-for="o in options('reservationStatus')"
                        :key="o.value"
                        :value="o.value"
                    >
                        {{ o.label }}
                    </option>
                </select>
                <Input
                    v-model="filter.q"
                    placeholder="Cari nama / kode…"
                    class="h-9 w-52"
                />
                <Button type="submit" variant="outline">Cari</Button>
                <span
                    class="ml-auto rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                >
                    {{ summary.count }} booking · omset
                    {{ formatRupiah(summary.revenue) }}
                </span>
            </form>

            <DataTable
                :row-action="edit"
                :columns="columns"
                :data="reservations.data"
                empty-text="Belum ada booking pada periode ini."
            />
            <InputError
                :message="attendanceForm.errors.attendance"
                class="mt-2"
            />
            <PaginationBar :paginator="reservations" />
        </div>

        <ReservationFormSheet
            :coaching-options="coachingOptions"
            :community-options="communityOptions"
            v-model:open="sheetOpen"
            :courts="courts"
            :open-hour="openHour"
            :close-hour="closeHour"
            :reservation="editing"
            :can="can"
            @pay="(r) => act('pay', r)"
            @cancel="(r) => act('cancel', r)"
            @delete="(r) => act('delete', r)"
        />

        <ReservationActionDialogs v-model:action="action" @paid="onPaid" />
    </div>
</template>
