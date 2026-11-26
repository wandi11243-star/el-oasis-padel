<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useScheduleClock } from '@/composables/useScheduleClock';
import { formatHour } from '@/lib/format';
import type { CourtBlockRow } from '@/types/court-block';
import type { CourtOption, ReservationRow } from './types';
import ScheduleLiveBadge from './ScheduleLiveBadge.vue';
import ScheduleContact from './ScheduleContact.vue';
import PaymentBadge from './PaymentBadge.vue';
import { isAreaClick } from '@/lib/row-click';
import { PAYMENT_LOOK } from '@/lib/payment-state';
import StatusBadge from '@/components/app/StatusBadge.vue';

const props = defineProps<{
    courts: CourtOption[];
    openHour: number;
    closeHour: number;
    reservations: ReservationRow[];
    blocks: CourtBlockRow[];
    canCreate: boolean;
}>();
const emit = defineEmits<{
    create: [courtId: number, hour: number];
    open: [reservation: ReservationRow];
}>();
const clock = useScheduleClock();
const scroll = ref<HTMLElement>();
const rowHeight = 112;
const hours = computed(() =>
    Array.from(
        { length: props.closeHour - props.openHour },
        (_, i) => props.openHour + i,
    ),
);
const columns = computed(() =>
    props.courts.length
        ? `80px repeat(${props.courts.length}, minmax(190px, 1fr))`
        : '80px',
);
const lineTop = computed(() => {
    if (!clock) return null;
    const hour = (clock.now.value - clock.live.value.day_start) / 3600000;
    return clock.now.value < clock.live.value.day_end &&
        hour >= props.openHour &&
        hour < props.closeHour
        ? (hour - props.openHour) * rowHeight
        : null;
});
const position = (hour: number, duration: number) => ({
    top: `${(hour - props.openHour) * rowHeight + 2}px`,
    height: `${duration * rowHeight - 4}px`,
});
onMounted(() => {
    if (scroll.value && lineTop.value !== null)
        scroll.value.scrollTop = Math.max(0, lineTop.value - 150);
});

function openFromCard(event: MouseEvent, booking: ReservationRow): void {
    if (isAreaClick(event)) emit('open', booking);
}
</script>
<template>
    <div
        ref="scroll"
        class="relative max-h-[70vh] overflow-auto rounded-xl border"
        data-test="schedule-grid"
    >
        <div class="min-w-[680px]">
            <div
                class="sticky top-0 z-40 grid border-b bg-card"
                :style="{ gridTemplateColumns: columns }"
            >
                <div
                    class="sticky left-0 z-10 bg-card p-3 text-xs font-semibold text-muted-foreground"
                >
                    WIB
                </div>
                <div
                    v-for="court in courts"
                    :key="court.id"
                    class="border-l p-3 text-center text-sm font-bold"
                >
                    {{ court.name }}
                </div>
            </div>
            <div
                class="relative grid"
                :style="{
                    gridTemplateColumns: columns,
                    height: `${hours.length * rowHeight}px`,
                }"
            >
                <div class="sticky left-0 z-30 bg-card">
                    <div
                        v-for="hour in hours"
                        :key="hour"
                        class="absolute w-full border-t px-2 pt-1 text-xs font-semibold text-muted-foreground"
                        :style="{ top: `${(hour - openHour) * rowHeight}px` }"
                    >
                        {{ formatHour(hour) }}
                    </div>
                </div>
                <div
                    v-for="court in courts"
                    :key="court.id"
                    class="relative border-l"
                >
                    <div
                        v-for="hour in hours"
                        :key="hour"
                        class="absolute w-full border-t border-border/60"
                        :style="{
                            top: `${(hour - openHour) * rowHeight}px`,
                            height: `${rowHeight}px`,
                        }"
                    >
                        <button
                            v-if="canCreate"
                            type="button"
                            class="group h-full w-full text-success/40 transition hover:bg-success-soft/50"
                            :aria-label="`Booking ${court.name} ${formatHour(hour)}`"
                            @click="emit('create', court.id, hour)"
                        >
                            <span
                                class="opacity-0 group-hover:opacity-100 group-focus-visible:opacity-100"
                                >+ Booking</span
                            >
                        </button>
                    </div>
                    <div
                        v-for="block in blocks.filter(
                            (item) => item.court_id === court.id,
                        )"
                        :key="`block-${block.id}`"
                        class="absolute inset-x-1 z-10 overflow-hidden rounded-lg border border-dashed bg-muted p-2 text-xs text-muted-foreground"
                        :style="
                            position(
                                block.start_hour,
                                block.end_hour - block.start_hour,
                            )
                        "
                    >
                        <b>Diblokir</b>
                        <p>{{ block.reason }}</p>
                    </div>
                    <article
                        v-for="booking in reservations.filter(
                            (item) => item.court_id === court.id,
                        )"
                        :key="booking.id"
                        :data-reservation-id="booking.id"
                        class="absolute inset-x-1 z-20 flex cursor-pointer flex-col gap-1 overflow-hidden rounded-lg border-l-4 bg-card p-2 shadow-sm transition hover:shadow-md hover:brightness-95"
                        :class="[
                            PAYMENT_LOOK[booking.payment_state].border,
                            PAYMENT_LOOK[booking.payment_state].card,
                            clock?.phase(booking.id)?.key === 'ending_soon'
                                ? 'ring-2 ring-orange-400'
                                : '',
                            clock?.phase(booking.id)?.key === 'finished' &&
                            booking.payment_state === 'paid'
                                ? 'opacity-65'
                                : '',
                        ]"
                        :style="
                            position(booking.start_hour, booking.duration_hours)
                        "
                        @click="openFromCard($event, booking)"
                    >
                        <button
                            type="button"
                            class="text-left leading-tight"
                            :aria-label="`Lihat booking ${booking.code}, ${booking.customer_name}`"
                            @click="emit('open', booking)"
                        >
                            <span
                                class="flex items-center justify-between gap-1"
                            >
                                <span
                                    class="text-[10px] font-medium whitespace-nowrap text-muted-foreground"
                                    >{{ formatHour(booking.start_hour) }}–{{
                                        formatHour(
                                            booking.start_hour +
                                                booking.duration_hours,
                                        )
                                    }}</span
                                >
                                <PaymentBadge
                                    :booking="booking"
                                    amount
                                    class="px-1.5 py-0 text-[10px]"
                                />
                            </span>
                            <b class="block truncate text-xs">{{
                                booking.customer_name
                            }}</b>
                        </button>
                        <ScheduleLiveBadge :reservation-id="booking.id" />
                        <span
                            v-if="booking.coaching"
                            class="truncate text-[10px] font-semibold text-sky-800"
                            >Coaching · {{ booking.coaching.coach_name
                            }}{{
                                booking.coaching.booking_managed
                                    ? ` · ${booking.coaching.participant_count} peserta`
                                    : ''
                            }}</span
                        >
                        <div class="flex flex-wrap items-center gap-1">
                            <ScheduleContact
                                :reservation-id="booking.id"
                            /><StatusBadge
                                v-if="booking.attendance"
                                enum-key="attendance"
                                :value="booking.attendance"
                                class="text-[10px]"
                            />
                        </div>
                    </article>
                </div>
                <div
                    v-if="lineTop !== null"
                    class="pointer-events-none absolute inset-x-0 z-35 border-t-2 border-red-500"
                    :style="{ top: `${lineTop}px` }"
                    data-test="schedule-now-line"
                >
                    <span
                        class="absolute -top-2 left-[74px] size-3 rounded-full bg-red-500"
                    /><span
                        class="absolute -top-3 left-1 rounded bg-red-500 px-1 text-[10px] font-bold text-white"
                        >Sekarang</span
                    >
                </div>
            </div>
        </div>
    </div>
</template>
