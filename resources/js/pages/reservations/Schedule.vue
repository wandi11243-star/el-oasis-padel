<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus } from '@lucide/vue';
import { ref } from 'vue';
import type { CourtBlockRow } from '@/types/court-block';
import PageHeader from '@/components/app/PageHeader.vue';
import ReservationActionDialogs from '@/components/app/reservations/ReservationActionDialogs.vue';
import ReservationFormSheet from '@/components/app/reservations/ReservationFormSheet.vue';
import ScheduleGrid from '@/components/app/reservations/ScheduleGrid.vue';
import type {
    CourtOption,
    NewBookingPreset,
    ReservationAbilities,
    ReservationAction,
    ReservationRow,
} from '@/components/app/reservations/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';
import { schedule } from '@/routes/reservations';

const props = defineProps<{
    date: string;
    isWeekend: boolean;
    courts: CourtOption[];
    openHour: number;
    closeHour: number;
    reservations: ReservationRow[];
    blocks: CourtBlockRow[];
    summary: {
        bookings: number;
        hours_sold: number;
        capacity_hours: number;
        occupancy: number;
    };
    can: ReservationAbilities;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Jadwal Lapangan', href: schedule() }],
    },
});

function goTo(date: string): void {
    router.get(
        schedule().url,
        { date },
        { preserveState: true, replace: true },
    );
}

function shift(days: number): void {
    const [y, m, d] = props.date.split('-').map(Number);
    const next = new Date(y, m - 1, d + days);
    goTo(
        `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}-${String(next.getDate()).padStart(2, '0')}`,
    );
}

const today = new Date();
const todayKey = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

// Form booking
const sheetOpen = ref(false);
const editing = ref<ReservationRow | null>(null);
const preset = ref<NewBookingPreset | null>(null);

function openCreate(courtId?: number, hour?: number): void {
    editing.value = null;
    preset.value = {
        date: props.date,
        court_id: courtId ?? props.courts[0]?.id ?? 0,
        start_hour: hour ?? props.openHour,
    };
    sheetOpen.value = true;
}

function openEdit(r: ReservationRow): void {
    editing.value = r;
    preset.value = null;
    sheetOpen.value = true;
}

// Dialog aksi
const action = ref<ReservationAction>(null);

function onAction(type: 'pay' | 'cancel' | 'delete', r: ReservationRow): void {
    sheetOpen.value = false;
    action.value = { type, reservation: r };
}
</script>

<template>
    <Head title="Jadwal Lapangan" />

    <div class="flex flex-1 flex-col gap-4 p-4 md:p-6">
        <PageHeader
            title="Jadwal Lapangan"
            description="Klik sel kosong untuk booking baru, klik booking untuk melihat/mengubah."
        >
            <Button
                v-if="can.create"
                class="bg-brand-gradient"
                @click="openCreate()"
            >
                <Plus /> Booking baru
            </Button>
        </PageHeader>

        <div class="rounded-xl bg-card p-4 shadow-sm md:p-5">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <Button
                    variant="outline"
                    size="icon-sm"
                    aria-label="Hari sebelumnya"
                    @click="shift(-1)"
                >
                    <ChevronLeft />
                </Button>
                <Input
                    type="date"
                    class="h-8 w-40"
                    :model-value="date"
                    @update:model-value="(v) => v && goTo(String(v))"
                />
                <Button
                    variant="outline"
                    size="icon-sm"
                    aria-label="Hari berikutnya"
                    @click="shift(1)"
                >
                    <ChevronRight />
                </Button>
                <Button
                    v-if="date !== todayKey"
                    variant="ghost"
                    size="sm"
                    @click="goTo(todayKey)"
                >
                    Hari ini
                </Button>
                <h2
                    class="ml-2 text-sm font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
                >
                    {{ formatDate(date) }}
                    <span
                        class="font-semibold text-muted-foreground normal-case"
                    >
                        ({{ isWeekend ? 'Weekend / libur' : 'Weekday' }})
                    </span>
                </h2>
                <span
                    class="ml-auto rounded-full bg-info-soft px-3 py-0.5 text-xs font-bold text-info"
                >
                    {{ summary.bookings }} booking ·
                    {{ summary.hours_sold }} jam · okupansi
                    {{ summary.occupancy }}%
                </span>
            </div>

            <ScheduleGrid
                :courts="courts"
                :open-hour="openHour"
                :close-hour="closeHour"
                :reservations="reservations"
                :blocks="blocks"
                :can-create="can.create"
                @create="openCreate"
                @open="openEdit"
            />

            <p class="mt-3 flex flex-wrap gap-4 text-xs text-muted-foreground">
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-muted" /> Diblokir (abu
                    bergaris)</span
                >
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-brand-gradient" />
                    Lunas</span
                >
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-warning" /> DP / belum
                    lunas</span
                >
                <span class="flex items-center gap-1.5"
                    ><span class="size-3 rounded bg-success-soft" />
                    Kosong</span
                >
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
            @pay="(r) => onAction('pay', r)"
            @cancel="(r) => onAction('cancel', r)"
            @delete="(r) => onAction('delete', r)"
        />

        <ReservationActionDialogs v-model:action="action" />
    </div>
</template>
