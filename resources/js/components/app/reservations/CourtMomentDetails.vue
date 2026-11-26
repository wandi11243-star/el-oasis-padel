<script setup lang="ts">
import { Ban, CalendarClock, CircleCheck, Clock, Play } from '@lucide/vue';
import { computed } from 'vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { formatHour } from '@/lib/format';
import { countdown } from '@/lib/schedule-live';
import type { SchedulePhase } from '@/lib/schedule-live';
import { hourRange } from './floor-state';
import type { CourtMoment } from './floor-state';
import PaymentBadge from './PaymentBadge.vue';

/** Isi kotak satu lapangan; dipakai di atas denah dan di kartu HP. */
const props = defineProps<{
    name: string;
    moment: CourtMoment;
    /** Fase booking yang tampil, atau booking berikutnya; hanya saat live. */
    phase?: SchedulePhase;
    now: number;
}>();

const booked = computed(() =>
    props.moment.kind === 'booked' ? props.moment : null,
);

const status = computed(() => {
    const moment = props.moment;

    if (moment.kind === 'blocked') {
        return { label: 'Diblokir', icon: Ban, tone: 'muted' as const };
    }

    if (moment.kind === 'empty') {
        return props.phase?.key === 'starting_soon'
            ? {
                  label: 'Segera mulai',
                  icon: CalendarClock,
                  tone: 'info' as const,
              }
            : { label: 'Kosong', icon: CircleCheck, tone: 'success' as const };
    }

    if (props.phase?.key === 'ending_soon') {
        return {
            label: 'Segera selesai',
            icon: Clock,
            tone: 'warning' as const,
        };
    }

    return moment.playing
        ? { label: 'Sedang main', icon: Play, tone: 'info' as const }
        : {
              label: props.phase?.key === 'finished' ? 'Selesai' : 'Dibooking',
              icon: CalendarClock,
              tone: 'primary' as const,
          };
});

const timer = computed(() =>
    props.phase &&
    props.phase.countdown_to !== null &&
    (booked.value || props.phase.key === 'starting_soon')
        ? `${props.phase.countdown_label} ${countdown(props.phase.countdown_to, props.now)}`
        : null,
);
</script>

<template>
    <span class="flex w-full min-w-0 flex-col items-center gap-0.5 text-center">
        <span class="max-w-full truncate text-sm font-extrabold">{{
            name
        }}</span>
        <IconBadge :icon="status.icon" :tone="status.tone">{{
            status.label
        }}</IconBadge>

        <template v-if="booked">
            <span class="max-w-full truncate text-sm font-bold">{{
                booked.booking.customer_name
            }}</span>
            <span class="text-xs whitespace-nowrap tabular-nums">{{
                hourRange(
                    booked.booking.start_hour,
                    booked.booking.start_hour + booked.booking.duration_hours,
                )
            }}</span>
            <PaymentBadge :booking="booked.booking" amount />
        </template>
        <span
            v-else-if="moment.kind === 'blocked'"
            class="line-clamp-2 text-xs break-words"
            >{{ moment.block.reason }}</span
        >
        <span
            v-else-if="moment.kind === 'empty' && moment.next"
            class="line-clamp-2 text-xs break-words text-muted-foreground"
            >Berikutnya {{ formatHour(moment.next.start_hour) }} ·
            {{ moment.next.customer_name }}</span
        >
        <span v-else class="text-xs text-muted-foreground"
            >Tidak ada booking sesudahnya</span
        >

        <span v-if="timer" class="text-xs font-semibold tabular-nums">{{
            timer
        }}</span>
    </span>
</template>
