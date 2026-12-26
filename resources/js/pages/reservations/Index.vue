<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Ban, CalendarCheck, Clock, Search, Wallet } from '@lucide/vue';
import type { ColumnDef } from '@tanstack/vue-table';
import { computed, h, reactive, ref, watch } from 'vue';
import DataTable from '@/components/app/DataTable.vue';
import KpiCard from '@/components/app/KpiCard.vue';
import MoneyText from '@/components/app/MoneyText.vue';
import PageHeader from '@/components/app/PageHeader.vue';
import PaginationBar from '@/components/app/PaginationBar.vue';
import { hourRange } from '@/components/app/reservations/floor-state';
import PaymentBadge from '@/components/app/reservations/PaymentBadge.vue';
import ReservationActionDialogs from '@/components/app/reservations/ReservationActionDialogs.vue';
import ReservationCard from '@/components/app/reservations/ReservationCard.vue';
import ReservationFormSheet from '@/components/app/reservations/ReservationFormSheet.vue';
import ReservationRowMenu from '@/components/app/reservations/ReservationRowMenu.vue';
import type {
    CourtOption,
    CoachingCoachOption,
    ReservationAbilities,
    ReservationAction,
    ReservationRow,
} from '@/components/app/reservations/types';
import TrialBadge from '@/components/app/reservations/TrialBadge.vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useEnums } from '@/composables/useEnums';
import { useReservationAttendance } from '@/composables/useReservationAttendance';
import { useSettingsHours } from '@/composables/useSettingsHours';
import { formatDate, formatNumber, formatRupiah } from '@/lib/format';
import { index } from '@/routes/reservations';
import type { Paginated } from '@/types';

type Mode = 'date' | 'month' | 'all';
type Payment = 'outstanding' | 'unpaid' | 'partial' | 'paid' | 'cancelled';

const props = defineProps<{
    reservations: Paginated<ReservationRow>;
    filters: {
        mode: Mode;
        date: string;
        month: string;
        q?: string;
        payment: Payment | null;
    };
    summary: { count: number; revenue: number };
    /** Periode + pencarian, sebelum filter pembayaran (BR-118). */
    overview: {
        bookings: number;
        revenue: number;
        outstanding: number;
        outstanding_amount: number;
        unpaid: number;
        partial: number;
        paid: number;
        cancelled: number;
    };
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

const { label } = useEnums();
const { openHour, closeHour } = useSettingsHours();
const { form: attendanceForm, setAttendance } = useReservationAttendance();

const filter = reactive({
    mode: props.filters.mode,
    date: props.filters.date,
    month: props.filters.month,
    q: props.filters.q ?? '',
});
// Notification links change the filters while this page stays mounted.
watch(
    () => props.filters,
    (next) => {
        Object.assign(filter, {
            mode: next.mode,
            date: next.date,
            month: next.month,
            q: next.q ?? '',
        });
    },
);

function apply(payment: Payment | null = props.filters.payment): void {
    const query: Record<string, string> = { mode: filter.mode };

    if (filter.mode === 'date') query.date = filter.date;
    if (filter.mode === 'month') query.month = filter.month;
    if (filter.q) query.q = filter.q;
    if (payment) query.payment = payment;

    router.get(index().url, query, { preserveState: true, replace: true });
}

/**
 * Take the value from the event itself: the shared Input updates v-model after
 * the native change event, so reading the model there can be one step behind.
 */
function choosePeriod(key: 'date' | 'month', value: string | number): void {
    const shape = key === 'date' ? /^20\d{2}-\d{2}-\d{2}$/ : /^20\d{2}-\d{2}$/;

    if (shape.test(String(value))) {
        filter[key] = String(value);
        apply();
    }
}

function chooseMode(mode: Mode): void {
    filter.mode = mode;
    apply();
}

const modeOptions: { value: Mode; label: string }[] = [
    { value: 'date', label: 'Per tanggal' },
    { value: 'month', label: 'Per bulan' },
    { value: 'all', label: 'Semua tanggal' },
];
const paymentOptions = computed<{ value: Payment | 'any'; label: string }[]>(
    () => [
        { value: 'any', label: 'Semua' },
        {
            value: 'outstanding',
            label: `Belum lunas (${props.overview.outstanding})`,
        },
        { value: 'unpaid', label: `Belum bayar (${props.overview.unpaid})` },
        { value: 'partial', label: `DP (${props.overview.partial})` },
        { value: 'paid', label: `Lunas (${props.overview.paid})` },
        { value: 'cancelled', label: `Batal (${props.overview.cancelled})` },
    ],
);

/** Angka ringkasan sekaligus jalan pintas menyaring daftar. */
const kpiCards = computed(() => [
    {
        key: 'bookings',
        payment: null,
        label: 'Booking',
        value: formatNumber(props.overview.bookings),
        sub: `omset ${formatRupiah(props.overview.revenue)}`,
        icon: CalendarCheck,
        tone: 'default' as const,
        marks: false,
    },
    {
        key: 'outstanding',
        payment: 'outstanding' as const,
        label: 'Belum lunas',
        value: formatNumber(props.overview.outstanding),
        sub: `${props.overview.unpaid} belum bayar · ${props.overview.partial} DP`,
        icon: Clock,
        tone: 'warning' as const,
        marks: true,
    },
    {
        key: 'amount',
        payment: 'outstanding' as const,
        label: 'Sisa tagihan',
        value: formatRupiah(props.overview.outstanding_amount),
        sub: 'belum diterima, di luar coaching',
        icon: Wallet,
        tone:
            props.overview.outstanding_amount > 0
                ? ('danger' as const)
                : ('success' as const),
        marks: false,
    },
    {
        key: 'cancelled',
        payment: 'cancelled' as const,
        label: 'Batal',
        value: formatNumber(props.overview.cancelled),
        sub: 'booking dibatalkan',
        icon: Ban,
        tone: 'info' as const,
        marks: true,
    },
]);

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

    // A payment filter may drop the booking from the list; then stay on the list.
    const fresh = props.reservations.data.find((row) => row.id === id);

    if (fresh) edit(fresh);
}

const wrapping = 'max-w-44 min-w-28 break-words whitespace-normal';

const stacked = (top: string, bottom: string | null) =>
    h('div', [
        h('div', { class: 'whitespace-nowrap' }, top),
        bottom
            ? h('div', { class: 'text-xs text-muted-foreground' }, bottom)
            : null,
    ]);

const columns: ColumnDef<ReservationRow, unknown>[] = [
    {
        header: 'Kode',
        cell: ({ row }) =>
            h(
                Button,
                {
                    variant: 'outline',
                    size: 'sm',
                    class: 'h-auto min-h-8 py-1 font-mono text-xs font-semibold',
                    onClick: () => edit(row.original),
                },
                () => row.original.code,
            ),
    },
    {
        header: 'Jadwal',
        cell: ({ row }) =>
            stacked(
                formatDate(row.original.date),
                hourRange(
                    row.original.start_hour,
                    row.original.start_hour + row.original.duration_hours,
                ),
            ),
    },
    {
        header: 'Lapangan',
        cell: ({ row }) => {
            const coaching = row.original.coaching;

            return h('div', [
                h(
                    'div',
                    { class: 'whitespace-nowrap' },
                    row.original.court_name,
                ),
                coaching
                    ? h(
                          'div',
                          {
                              class: [
                                  wrapping,
                                  'text-xs text-muted-foreground',
                              ],
                          },
                          `${coaching.coach_name}${coaching.booking_managed ? ` · ${coaching.participant_count} peserta` : ''}`,
                      )
                    : null,
            ]);
        },
    },
    {
        header: 'Pelanggan',
        cell: ({ row }) =>
            h('div', { class: wrapping }, [
                h('div', { class: 'flex flex-wrap items-center gap-1.5' }, [
                    h(
                        'span',
                        { class: 'font-medium' },
                        row.original.customer_name,
                    ),
                    row.original.is_trial ? h(TrialBadge) : null,
                ]),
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
        header: 'Pembayaran',
        cell: ({ row }) =>
            h(PaymentBadge, { booking: row.original, amount: true }),
    },
    {
        header: 'Total',
        cell: ({ row }) =>
            h('b', h(MoneyText, { value: row.original.total_amount })),
        meta: { align: 'right' },
    },
    {
        header: 'Sumber',
        cell: ({ row }) =>
            stacked(
                label('bookingSource', row.original.source),
                row.original.racket_qty
                    ? `${row.original.racket_qty} raket`
                    : null,
            ),
    },
    {
        header: 'Kehadiran',
        cell: ({ row }) =>
            row.original.attendance
                ? h(StatusBadge, {
                      enumKey: 'attendance',
                      value: row.original.attendance,
                  })
                : h('span', { class: 'text-muted-foreground' }, '—'),
    },
    {
        id: 'actions',
        header: '',
        cell: ({ row }) =>
            h(ReservationRowMenu, {
                reservation: row.original,
                can: props.can,
                busy: attendanceForm.processing,
                onOpen: (r: ReservationRow) => edit(r),
                onPay: (r: ReservationRow) => act('pay', r),
                onCancel: (r: ReservationRow) => act('cancel', r),
                onDelete: (r: ReservationRow) => act('delete', r),
                onAttendance: setAttendance,
            }),
        meta: { align: 'right' },
    },
];

const isFiltered = computed(
    () => !!props.filters.q || props.filters.payment !== null,
);
const emptyText = computed(() =>
    isFiltered.value
        ? 'Tidak ada booking yang sesuai filter.'
        : 'Belum ada booking pada periode ini.',
);

function clearFilters(): void {
    filter.q = '';
    apply(null);
}
</script>

<template>
    <Head title="Reservasi" />

    <div class="space-y-4 p-4 sm:p-6">
        <PageHeader
            title="Daftar Reservasi"
            description="Semua booking lapangan — cari, filter, bayar, atau batalkan."
        />

        <!-- Narrow cards use a smaller figure so Rupiah never breaks in two. -->
        <div
            class="grid grid-cols-2 gap-3 xl:grid-cols-4 max-sm:[&_.text-xl]:text-base xl:max-[1339px]:[&_[data-kpi-icon]]:hidden"
            data-test="reservation-kpis"
        >
            <button
                v-for="card in kpiCards"
                :key="card.key"
                type="button"
                class="rounded-xl text-left transition hover:-translate-y-0.5 hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring"
                :class="
                    card.marks && filters.payment === card.payment
                        ? 'ring-2 ring-primary'
                        : ''
                "
                :data-test="`reservation-kpi-${card.key}`"
                @click="apply(card.payment)"
            >
                <KpiCard
                    class="h-full"
                    :label="card.label"
                    :value="card.value"
                    :sub="card.sub"
                    :icon="card.icon"
                    :tone="card.tone"
                />
            </button>
        </div>

        <section
            class="space-y-4 rounded-xl border bg-card p-4 shadow-sm sm:p-5"
        >
            <form
                class="flex flex-wrap items-center gap-2"
                @submit.prevent="apply()"
            >
                <ViewToggle
                    label="Rentang daftar"
                    :options="modeOptions"
                    :model-value="filter.mode"
                    @update:model-value="chooseMode"
                />
                <Input
                    v-if="filter.mode === 'date'"
                    :model-value="filter.date"
                    type="date"
                    class="h-10 w-44"
                    aria-label="Tanggal booking"
                    @update:model-value="(v) => choosePeriod('date', v)"
                />
                <Input
                    v-if="filter.mode === 'month'"
                    :model-value="filter.month"
                    type="month"
                    class="h-10 w-48"
                    aria-label="Bulan booking"
                    @update:model-value="(v) => choosePeriod('month', v)"
                />
                <div class="flex min-w-0 flex-1 basis-64 gap-2">
                    <Input
                        v-model="filter.q"
                        placeholder="Cari nama / kode…"
                        aria-label="Cari nama atau kode booking"
                        class="h-10 min-w-0"
                    />
                    <Button type="submit" variant="outline" class="h-10"
                        ><Search /> Cari</Button
                    >
                </div>
            </form>
            <ViewToggle
                label="Filter pembayaran"
                :options="paymentOptions"
                :model-value="filters.payment ?? 'any'"
                @update:model-value="
                    (value) => apply(value === 'any' ? null : value)
                "
            />
            <div
                class="flex flex-wrap items-center justify-between gap-2 text-sm text-muted-foreground"
            >
                <p data-test="reservation-shown">
                    {{ formatNumber(summary.count) }} booking ditampilkan ·
                    omset
                    {{ formatRupiah(summary.revenue) }}
                </p>
                <Button
                    v-if="isFiltered"
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="clearFilters"
                    >Hapus filter</Button
                >
            </div>

            <DataTable
                :row-action="edit"
                :columns="columns"
                :data="reservations.data"
                :empty-text="emptyText"
            >
                <template #card="{ row }">
                    <ReservationCard
                        :reservation="row"
                        :can="can"
                        :busy="attendanceForm.processing"
                        @open="edit"
                        @pay="(r) => act('pay', r)"
                        @cancel="(r) => act('cancel', r)"
                        @delete="(r) => act('delete', r)"
                        @attendance="setAttendance"
                    />
                </template>
            </DataTable>
            <InputError :message="attendanceForm.errors.attendance" />
            <PaginationBar :paginator="reservations" />
        </section>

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
