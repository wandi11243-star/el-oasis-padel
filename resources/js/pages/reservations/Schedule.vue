<script setup lang="ts">
import { Head, router, usePoll } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    LayoutGrid,
    List,
    Map as MapIcon,
    Plus,
} from '@lucide/vue';
import { computed, ref, watch, onMounted } from 'vue';
import { provideScheduleClock } from '@/composables/useScheduleClock';
import type { ScheduleLive } from '@/lib/schedule-live';
import type { CourtBlockRow } from '@/types/court-block';
import PageHeader from '@/components/app/PageHeader.vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import CourtFloorPlan from '@/components/app/reservations/CourtFloorPlan.vue';
import { HATCH } from '@/components/app/reservations/floor-plan';
import ReservationActionDialogs from '@/components/app/reservations/ReservationActionDialogs.vue';
import ReservationFormSheet from '@/components/app/reservations/ReservationFormSheet.vue';
import ScheduleGrid from '@/components/app/reservations/ScheduleTimeline.vue';
import ScheduleCalendar from '@/components/app/reservations/ScheduleCalendar.vue';
import ScheduleTable from '@/components/app/reservations/ScheduleTable.vue';
import type {
    CourtOption,
    CoachingCoachOption,
    NewBookingPreset,
    ReservationAbilities,
    ReservationAction,
    ReservationRow,
    ScheduleDay,
    SchedulePeriod,
    ScheduleRange,
    ScheduleView,
} from '@/components/app/reservations/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { schedule } from '@/routes/reservations';
import type { Paginated } from '@/types';

const props = defineProps<{
    date: string;
    isWeekend: boolean;
    today: string;
    view: ScheduleView;
    range: ScheduleRange;
    days: ScheduleDay[];
    courts: CourtOption[];
    coachingOptions: CoachingCoachOption[];
    communityOptions: { id: number; name: string }[];
    openHour: number;
    closeHour: number;
    reservations: ReservationRow[];
    tableReservations: Paginated<ReservationRow> | null;
    blocks: CourtBlockRow[];
    summary: {
        bookings: number;
        hours_sold: number;
        capacity_hours: number;
        occupancy: number;
    };
    can: ReservationAbilities;
    live: ScheduleLive;
}>();

const clock = provideScheduleClock(() => props.live);
const clockLabel = computed(() =>
    new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    })
        .format(clock.now.value)
        .replaceAll('.', ':'),
);

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Jadwal Lapangan', href: schedule() }],
    },
});

const loading = ref(false);
const viewOptions = [
    { value: 'map' as const, label: 'Denah', icon: MapIcon },
    { value: 'grid' as const, label: 'Lapangan', icon: LayoutGrid },
    { value: 'table' as const, label: 'Tabel', icon: List },
];
const periodOptions: { value: SchedulePeriod; label: string }[] = [
    { value: 'daily', label: 'Hari' },
    { value: 'weekly', label: 'Minggu' },
    { value: 'monthly', label: 'Bulan' },
];

function goTo(
    date: string,
    period: SchedulePeriod = props.range.type,
    view: ScheduleView = props.view,
): void {
    sheetOpen.value = false;
    router.get(
        schedule().url,
        // The floor plan shows a single day (BR-18).
        { date, period: view === 'map' ? 'daily' : period, view },
        {
            preserveState: true,
            preserveScroll: false,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
}

// Form booking
const sheetOpen = ref(false);
const editing = ref<ReservationRow | null>(null);
const preset = ref<NewBookingPreset | null>(null);

function openCreate(
    courtId?: number,
    hour?: number,
    bookingDate = props.date,
): void {
    editing.value = null;
    preset.value = {
        date: bookingDate,
        court_id: courtId ?? props.courts[0]?.id ?? 0,
        start_hour: hour ?? props.openHour,
    };
    sheetOpen.value = true;
}

onMounted(() => {
    if (
        new URL(window.location.href).searchParams.get('coaching') === '1' &&
        props.coachingOptions.length
    ) {
        openCreate();
        if (preset.value) preset.value.coaching_enabled = true;
    }
});

function openEdit(r: ReservationRow): void {
    editing.value = r;
    preset.value = null;
    sheetOpen.value = true;
}

// Dialog aksi
const action = ref<ReservationAction>(null);
const polling = usePoll(30000, {
    only: [
        'reservations',
        'tableReservations',
        'blocks',
        'summary',
        'live',
        'days',
        'today',
        'coachingOptions',
        'communityOptions',
        'can',
    ],
});
watch(
    () => sheetOpen.value || action.value !== null,
    (editing) => {
        if (editing) polling.stop();
        else polling.start();
    },
);

function onAction(type: 'pay' | 'cancel' | 'delete', r: ReservationRow): void {
    sheetOpen.value = false;
    action.value = { type, reservation: r };
}

// A payment started from the detail returns to it, showing the refreshed row
// (never the copy taken before the money was recorded).
function onPaid(id: number): void {
    const rows =
        props.view === 'table'
            ? (props.tableReservations?.data ?? [])
            : props.reservations;
    const fresh = rows.find((row) => row.id === id);

    if (fresh) openEdit(fresh);
}
</script>

<template>
    <Head title="Jadwal Lapangan" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Jadwal Lapangan"
            description="Pilih tampilan jadwal. Klik lapangan atau booking untuk melihat atau mengubah."
        >
            <Button
                v-if="can.create"
                :disabled="loading"
                class="bg-brand-gradient"
                @click="openCreate()"
            >
                <Plus /> Booking baru
            </Button>
        </PageHeader>

        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-xl border bg-card px-4 py-3"
            data-test="schedule-live-clock"
        >
            <div>
                <p class="text-xs font-medium text-muted-foreground">
                    Waktu sekarang · WIB
                </p>
                <time class="text-2xl font-bold tracking-wide tabular-nums">{{
                    clockLabel
                }}</time>
            </div>
            <p class="max-w-lg text-xs text-muted-foreground">
                Penanda muncul 15 menit sebelum mulai/selesai. Data diperbarui
                tiap 30 detik, dijeda saat form dibuka. Tombol WhatsApp membuka
                draf chat; staf tetap menekan Kirim.
            </p>
        </div>

        <div
            class="min-w-0 rounded-xl bg-card p-4 shadow-sm md:p-5"
            :aria-busy="loading"
        >
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <ViewToggle
                    label="Tampilan jadwal"
                    :options="viewOptions"
                    :model-value="view"
                    :disabled="loading"
                    @update:model-value="goTo(date, range.type, $event)"
                />
                <div
                    v-if="view !== 'map'"
                    role="group"
                    aria-label="Periode jadwal"
                    class="flex gap-1 rounded-lg border p-1"
                >
                    <Button
                        v-for="option in periodOptions"
                        :key="option.value"
                        :variant="
                            range.type === option.value ? 'default' : 'ghost'
                        "
                        size="sm"
                        :aria-pressed="range.type === option.value"
                        :disabled="loading"
                        @click="goTo(date, option.value)"
                        >{{ option.label }}</Button
                    >
                </div>
            </div>
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <Button
                    variant="outline"
                    size="icon-sm"
                    aria-label="Periode sebelumnya"
                    :disabled="loading"
                    @click="goTo(range.previous_date)"
                >
                    <ChevronLeft />
                </Button>
                <Input
                    :type="range.type === 'monthly' ? 'month' : 'date'"
                    class="h-8 w-40"
                    aria-label="Pilih tanggal jadwal"
                    :disabled="loading"
                    :model-value="
                        range.type === 'monthly' ? date.slice(0, 7) : date
                    "
                    @update:model-value="
                        (v) =>
                            v &&
                            goTo(
                                range.type === 'monthly'
                                    ? `${v}-01`
                                    : String(v),
                            )
                    "
                />
                <Button
                    variant="outline"
                    size="icon-sm"
                    aria-label="Periode berikutnya"
                    :disabled="loading"
                    @click="goTo(range.next_date)"
                >
                    <ChevronRight />
                </Button>
                <Button
                    v-if="date !== today"
                    variant="outline"
                    size="sm"
                    :disabled="loading"
                    @click="goTo(today)"
                >
                    Hari ini
                </Button>
                <h2
                    class="ml-2 text-sm font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
                >
                    {{ range.label }}
                    <span
                        v-if="range.type === 'daily'"
                        class="font-semibold text-muted-foreground normal-case"
                    >
                        ({{ isWeekend ? 'Weekend / libur' : 'Weekday' }})
                    </span>
                </h2>
                <span
                    class="ml-auto rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                >
                    {{ summary.bookings }} booking ·
                    {{ summary.hours_sold }} dari
                    {{ summary.capacity_hours }} jam · okupansi
                    {{ summary.occupancy }}%
                </span>
            </div>

            <CourtFloorPlan
                v-if="view === 'map'"
                :courts="courts"
                :open-hour="openHour"
                :close-hour="closeHour"
                :reservations="reservations"
                :blocks="blocks"
                :date="date"
                :today="today"
                :can-create="can.create"
                @create="openCreate"
                @open="openEdit"
                @grid="goTo(date, 'daily', 'grid')"
            />

            <ScheduleTable
                v-else-if="view === 'table' && tableReservations"
                :reservations="tableReservations"
                :blocks="blocks"
                :courts="courts"
                @open="openEdit"
            />

            <ScheduleGrid
                v-else-if="range.type === 'daily'"
                :courts="courts"
                :open-hour="openHour"
                :close-hour="closeHour"
                :reservations="reservations"
                :blocks="blocks"
                :can-create="can.create"
                @create="openCreate"
                @open="openEdit"
            />

            <ScheduleCalendar
                v-else
                :period="range.type"
                :days="days"
                :courts="courts"
                :reservations="reservations"
                :blocks="blocks"
                :can-create="can.create"
                @open="openEdit"
                @day="(day) => goTo(day, 'daily', 'grid')"
                @create="(day, courtId) => openCreate(courtId, openHour, day)"
            />

            <p
                v-if="view !== 'table'"
                class="mt-3 flex flex-wrap gap-4 text-xs text-muted-foreground"
            >
                <span v-if="view === 'map'" class="flex items-center gap-1.5"
                    ><span class="size-3 rounded border-2 border-sky-500" />
                    Sedang main</span
                >
                <span class="flex items-center gap-1.5"
                    ><span
                        class="size-3 rounded bg-muted"
                        :style="
                            view === 'map' ? { backgroundImage: HATCH } : {}
                        "
                    />
                    Diblokir</span
                >
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-brand-gradient" />
                    Lunas</span
                >
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-warning" /> DP, belum
                    lunas</span
                >
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-destructive" /> Belum
                    bayar</span
                >
                <span
                    v-if="range.type === 'daily'"
                    class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-success-soft" />
                    Kosong</span
                >
            </p>
            <p
                v-if="view === 'grid'"
                class="mt-2 text-xs text-muted-foreground md:hidden"
            >
                Geser jadwal ke samping untuk melihat seluruh lapangan atau
                hari.
            </p>
            <p class="mt-3 text-xs text-muted-foreground">
                Ringkasan mengikuti periode terpilih. Booking batal dapat
                dilihat melalui menu Reservasi.
            </p>
        </div>

        <ReservationFormSheet
            v-model:open="sheetOpen"
            :courts="courts"
            :open-hour="openHour"
            :close-hour="closeHour"
            :reservation="editing"
            :preset="preset"
            :can="can"
            :coaching-options="coachingOptions"
            :community-options="communityOptions"
            @pay="(r) => onAction('pay', r)"
            @cancel="(r) => onAction('cancel', r)"
            @delete="(r) => onAction('delete', r)"
        />

        <ReservationActionDialogs v-model:action="action" @paid="onPaid" />
    </div>
</template>
