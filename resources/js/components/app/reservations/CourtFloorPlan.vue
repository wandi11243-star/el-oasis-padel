<script setup lang="ts">
import { ChevronLeft, ChevronRight, LayoutGrid, Radio } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { Button } from '@/components/ui/button';
import { useScheduleClock } from '@/composables/useScheduleClock';
import { formatHour } from '@/lib/format';
import { PAYMENT_LOOK } from '@/lib/payment-state';
import type { CourtBlockRow } from '@/types/court-block';
import CourtFloorArt from './CourtFloorArt.vue';
import CourtHourStrip from './CourtHourStrip.vue';
import CourtMomentDetails from './CourtMomentDetails.vue';
import {
    COURT_SLOTS,
    HATCH,
    PLAN,
    PLAN_MAX_WIDTH,
    slotStyle,
} from './floor-plan';
import { courtMoment, courtSpans, courtSummary } from './floor-state';
import type { CourtMoment } from './floor-state';
import ScheduleContact from './ScheduleContact.vue';
import type { CourtOption, ReservationRow } from './types';

/**
 * Jadwal satu hari sebagai denah. Wide containers show the plan with a plate on
 * each court; narrow ones show a small plan plus one card per court.
 */
const props = defineProps<{
    courts: CourtOption[];
    openHour: number;
    closeHour: number;
    reservations: ReservationRow[];
    blocks: CourtBlockRow[];
    date: string;
    today: string;
    canCreate: boolean;
}>();
const emit = defineEmits<{
    create: [courtId: number, hour: number];
    open: [reservation: ReservationRow];
    grid: [];
}>();

const clock = useScheduleClock();
const isToday = computed(() => props.date === props.today);

/** null: follow the current time (today) or show opening hour (other days). */
const chosen = ref<number | null>(null);
watch(
    () => props.date,
    () => {
        chosen.value = null;
    },
);
const following = computed(() => isToday.value && chosen.value === null);
const liveHour = computed(() =>
    clock
        ? (clock.now.value - clock.live.value.day_start) / 3_600_000
        : props.openHour,
);
const pointer = computed(
    () => chosen.value ?? (isToday.value ? liveHour.value : props.openHour),
);
const outsideHours = computed(
    () =>
        following.value &&
        (pointer.value < props.openHour || pointer.value >= props.closeHour),
);
const pointerLabel = computed(() => {
    const minutes = Math.floor((pointer.value % 1) * 60);

    return `${String(Math.floor(pointer.value) % 24).padStart(2, '0')}:${String(minutes).padStart(2, '0')}`;
});
const sliderHour = computed(() =>
    Math.min(
        props.closeHour - 1,
        Math.max(props.openHour, Math.floor(pointer.value)),
    ),
);

function chooseHour(hour: number): void {
    chosen.value = Math.min(
        props.closeHour - 1,
        Math.max(props.openHour, hour),
    );
}

const views = computed(() =>
    props.courts.slice(0, COURT_SLOTS.length).map((court, index) => {
        const spans = courtSpans(court.id, props.reservations, props.blocks);
        const phaseOf = following.value ? clock?.phase : undefined;
        const moment = courtMoment(spans, pointer.value, phaseOf);
        const subject =
            moment.kind === 'booked'
                ? moment.booking
                : moment.kind === 'empty'
                  ? moment.next
                  : null;
        const phase = subject ? phaseOf?.(subject.id) : undefined;
        // A later booking's phase only matters once it is about to start.
        const shownPhase =
            moment.kind === 'empty' && phase?.key !== 'starting_soon'
                ? undefined
                : phase;

        return {
            court,
            slot: COURT_SLOTS[index],
            spans,
            moment,
            phase: shownPhase,
            contactId: shownPhase?.contact ? (subject?.id ?? null) : null,
            summary: courtSummary(court.name, moment, shownPhase?.label),
            action: actionOf(moment),
        };
    }),
);

function actionOf(moment: CourtMoment): string | null {
    if (moment.kind === 'booked') return 'Lihat booking';
    if (moment.kind !== 'empty' || !props.canCreate || outsideHours.value) {
        return null;
    }

    return `Booking ${formatHour(Math.floor(pointer.value))}`;
}

function activate(courtId: number, moment: CourtMoment): void {
    if (moment.kind === 'booked') emit('open', moment.booking);
    else if (actionOf(moment)) {
        emit('create', courtId, Math.floor(pointer.value));
    }
}

/** Ring and wash of a court on the plan. */
function tone(moment: CourtMoment, endingSoon: boolean): string {
    if (moment.kind === 'blocked') return 'ring-4 ring-slate-500';
    if (moment.kind === 'empty') return 'ring-0';
    if (endingSoon) return 'ring-4 ring-orange-500';
    if (moment.playing) return 'ring-4 ring-sky-500';

    return `border-4 ${PAYMENT_LOOK[moment.booking.payment_state].border}`;
}

const plateBorder = (moment: CourtMoment): string =>
    moment.kind === 'booked'
        ? PAYMENT_LOOK[moment.booking.payment_state].border
        : 'border-border';
</script>

<template>
    <div
        v-if="courts.length !== COURT_SLOTS.length"
        class="rounded-xl border"
        data-test="floor-unavailable"
    >
        <EmptyState
            :icon="LayoutGrid"
            title="Denah dirancang untuk 3 lapangan"
            :description="`Saat ini ada ${courts.length} lapangan aktif. Pakai tampilan Lapangan agar semuanya terlihat.`"
        >
            <Button variant="outline" @click="emit('grid')"
                ><LayoutGrid /> Buka tampilan Lapangan</Button
            >
        </EmptyState>
    </div>

    <div v-else class="@container space-y-4" data-test="floor-plan">
        <!-- Which moment of the day is shown -->
        <div
            class="flex flex-wrap items-center gap-2 rounded-xl border bg-muted/40 px-3 py-2"
        >
            <p class="min-w-0 text-sm">
                <span class="text-muted-foreground">{{
                    following ? 'Keadaan sekarang' : 'Keadaan pada jam'
                }}</span>
                <b
                    class="ml-2 text-lg tabular-nums"
                    data-test="floor-pointer"
                    >{{ pointerLabel }}</b
                >
                <span v-if="outsideHours" class="ml-2 text-xs"
                    >(di luar jam buka)</span
                >
            </p>
            <div class="flex min-w-0 flex-1 basis-56 items-center gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="icon-sm"
                    aria-label="Jam sebelumnya"
                    :disabled="Math.floor(pointer) <= openHour"
                    @click="chooseHour(Math.ceil(pointer) - 1)"
                    ><ChevronLeft
                /></Button>
                <input
                    type="range"
                    class="h-8 min-w-0 flex-1 cursor-pointer accent-primary"
                    :min="openHour"
                    :max="closeHour - 1"
                    step="1"
                    :value="sliderHour"
                    :aria-valuetext="formatHour(sliderHour)"
                    aria-label="Pilih jam yang ditampilkan"
                    @input="
                        chooseHour(
                            Number(($event.target as HTMLInputElement).value),
                        )
                    "
                />
                <Button
                    type="button"
                    variant="outline"
                    size="icon-sm"
                    aria-label="Jam berikutnya"
                    :disabled="Math.floor(pointer) >= closeHour - 1"
                    @click="chooseHour(Math.floor(pointer) + 1)"
                    ><ChevronRight
                /></Button>
            </div>
            <Button
                v-if="isToday && !following"
                type="button"
                variant="outline"
                size="sm"
                @click="chosen = null"
                ><Radio /> Sekarang</Button
            >
        </div>

        <!-- The plan -->
        <div
            class="relative mx-auto w-full overflow-hidden rounded-xl border"
            :style="{
                aspectRatio: `${PLAN.width} / ${PLAN.height}`,
                maxWidth: PLAN_MAX_WIDTH,
            }"
        >
            <CourtFloorArt />
            <button
                v-for="view in views"
                :key="view.court.id"
                type="button"
                class="group absolute flex items-center justify-center rounded-md p-1 transition focus-visible:outline-4 focus-visible:outline-offset-2 focus-visible:outline-ring enabled:hover:bg-white/15"
                :class="tone(view.moment, view.phase?.key === 'ending_soon')"
                :style="slotStyle(view.slot)"
                :disabled="!view.action"
                :aria-label="
                    view.action
                        ? `${view.summary}. ${view.action}`
                        : view.summary
                "
                :data-test="`floor-court-${view.court.id}`"
                :data-state="view.moment.kind"
                @click="activate(view.court.id, view.moment)"
            >
                <span
                    v-if="view.moment.kind === 'blocked'"
                    class="absolute inset-0 rounded-sm"
                    :style="{ backgroundImage: HATCH }"
                    aria-hidden="true"
                />
                <span
                    v-if="view.moment.kind === 'booked' && view.moment.playing"
                    class="pointer-events-none absolute -inset-1 rounded-md ring-4 ring-sky-300 motion-safe:animate-pulse"
                    aria-hidden="true"
                />
                <!-- Wide: full plate. Narrow: just the name. -->
                <span
                    class="relative hidden w-[min(92%,18rem)] flex-col items-center gap-0.5 rounded-lg border-2 bg-card/95 px-2 py-1 shadow-md @3xl:flex"
                    :class="plateBorder(view.moment)"
                >
                    <CourtMomentDetails
                        :name="view.court.name"
                        :moment="view.moment"
                        :phase="view.phase"
                        :now="clock?.now.value ?? 0"
                    />
                    <span
                        v-if="view.action"
                        class="hidden rounded-md border bg-background px-2 py-0.5 text-xs font-semibold group-hover:bg-accent @min-[58rem]:inline"
                        aria-hidden="true"
                        >{{ view.action }}</span
                    >
                </span>
                <span
                    class="relative max-w-full truncate rounded bg-card/95 px-1.5 py-0.5 text-[10px] font-bold @3xl:hidden"
                    aria-hidden="true"
                    >{{ view.court.name }}</span
                >
            </button>
        </div>

        <!-- Narrow: one card per court -->
        <ul class="grid grid-cols-1 gap-3 @lg:grid-cols-2 @3xl:hidden">
            <li
                v-for="view in views"
                :key="view.court.id"
                class="min-w-0 space-y-3 rounded-xl border-2 bg-card p-3"
                :class="plateBorder(view.moment)"
                :data-test="`floor-card-${view.court.id}`"
            >
                <CourtMomentDetails
                    :name="view.court.name"
                    :moment="view.moment"
                    :phase="view.phase"
                    :now="clock?.now.value ?? 0"
                />
                <div class="flex flex-wrap items-center justify-center gap-2">
                    <Button
                        v-if="view.action"
                        type="button"
                        variant="outline"
                        class="min-h-11 flex-1"
                        :aria-label="`${view.action} ${view.court.name}`"
                        @click="activate(view.court.id, view.moment)"
                        >{{ view.action }}</Button
                    >
                    <ScheduleContact
                        v-if="view.contactId"
                        :reservation-id="view.contactId"
                    />
                </div>
                <CourtHourStrip
                    :name="view.court.name"
                    :spans="view.spans"
                    :open-hour="openHour"
                    :close-hour="closeHour"
                    :pointer="pointer"
                    :can-create="canCreate"
                    @open="emit('open', $event)"
                    @create="(hour) => emit('create', view.court.id, hour)"
                />
            </li>
        </ul>

        <!-- Wide: the whole day of each court under the plan -->
        <ul class="hidden grid-cols-1 gap-2 @3xl:grid">
            <li
                v-for="view in views"
                :key="view.court.id"
                class="grid grid-cols-[minmax(0,9rem)_minmax(0,1fr)_7rem] items-start gap-3"
            >
                <span class="truncate pt-2 text-sm font-bold">{{
                    view.court.name
                }}</span>
                <CourtHourStrip
                    :name="view.court.name"
                    :spans="view.spans"
                    :open-hour="openHour"
                    :close-hour="closeHour"
                    :pointer="pointer"
                    :can-create="canCreate"
                    @open="emit('open', $event)"
                    @create="(hour) => emit('create', view.court.id, hour)"
                />
                <span class="flex justify-end pt-1 text-right">
                    <ScheduleContact
                        v-if="view.contactId"
                        :reservation-id="view.contactId"
                    />
                </span>
            </li>
        </ul>
    </div>
</template>
