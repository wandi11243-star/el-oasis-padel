<script setup lang="ts">
import type { ColumnDef } from '@tanstack/vue-table';
import { h } from 'vue';
import DataTable from '@/components/app/DataTable.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatHour } from '@/lib/format';
import type { Paginated } from '@/types';
import type { CourtBlockRow } from '@/types/court-block';
import type { CourtOption, ReservationRow } from './types';
import ScheduleLiveBadge from './ScheduleLiveBadge.vue';
import ScheduleContact from './ScheduleContact.vue';
import PaymentBadge from './PaymentBadge.vue';
import TrialBadge from './TrialBadge.vue';

const props = defineProps<{
    reservations: Paginated<ReservationRow>;
    blocks: CourtBlockRow[];
    courts: CourtOption[];
}>();
const emit = defineEmits<{ open: [reservation: ReservationRow] }>();

const columns: ColumnDef<ReservationRow, unknown>[] = [
    { header: 'Tanggal', cell: ({ row }) => formatDate(row.original.date) },
    { header: 'Lapangan', accessorKey: 'court_name' },
    {
        header: 'Jam',
        cell: ({ row }) =>
            `${formatHour(row.original.start_hour)}–${formatHour(row.original.start_hour + row.original.duration_hours)}`,
    },
    {
        header: 'Pelanggan',
        cell: ({ row }) =>
            h('span', { class: 'inline-flex flex-wrap items-center gap-1.5' }, [
                row.original.customer_name,
                row.original.is_trial ? h(TrialBadge) : null,
            ]),
    },
    { header: 'Kode', accessorKey: 'code' },
    {
        header: 'Coaching',
        cell: ({ row }) =>
            row.original.coaching
                ? `${row.original.coaching.coach_name}${row.original.coaching.booking_managed ? ` · ${row.original.coaching.participant_count} peserta` : ''}`
                : 'Tanpa coaching',
    },
    {
        header: 'Waktu sesi',
        cell: ({ row }) =>
            h(ScheduleLiveBadge, { reservationId: row.original.id }),
    },
    {
        header: 'Follow-up',
        cell: ({ row }) =>
            h(ScheduleContact, { reservationId: row.original.id }),
    },
    {
        header: 'Total',
        cell: ({ row }) => h(MoneyText, { value: row.original.total_amount }),
        meta: { align: 'right' },
    },
    {
        header: 'Pembayaran',
        cell: ({ row }) =>
            h(PaymentBadge, { booking: row.original, amount: true }),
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
        id: 'detail',
        header: '',
        cell: ({ row }) =>
            h(
                Button,
                {
                    variant: 'outline',
                    size: 'sm',
                    onClick: () => emit('open', row.original),
                    'aria-label': `Lihat booking ${row.original.code}`,
                },
                () => 'Lihat',
            ),
    },
];

const blockColumns: ColumnDef<CourtBlockRow, unknown>[] = [
    { header: 'Tanggal', cell: ({ row }) => formatDate(row.original.date) },
    {
        header: 'Lapangan',
        cell: ({ row }) =>
            props.courts.find((court) => court.id === row.original.court_id)
                ?.name ?? 'Lapangan nonaktif',
    },
    {
        header: 'Jam',
        cell: ({ row }) =>
            `${formatHour(row.original.start_hour)}–${formatHour(row.original.end_hour)}`,
    },
    { header: 'Alasan', accessorKey: 'reason' },
];
</script>

<template>
    <div class="space-y-5" data-test="schedule-table">
        <div>
            <DataTable
                :columns="columns"
                :data="reservations.data"
                :row-action="(row) => emit('open', row)"
                empty-text="Tidak ada booking pada periode ini."
            />
            <PaginationBar :paginator="reservations" />
        </div>
        <section
            v-if="blocks.length"
            aria-label="Blokir lapangan pada periode ini"
        >
            <h3 class="mb-2 text-sm font-semibold">
                Blokir lapangan · {{ blocks.length }}
            </h3>
            <DataTable :columns="blockColumns" :data="blocks" />
        </section>
    </div>
</template>
