<script setup lang="ts">
import { computed } from 'vue';
import { formatHour } from '@/lib/format';
import { PAYMENT_LOOK, paymentShortText } from '@/lib/payment-state';
import { HATCH } from './floor-plan';
import { hourRange } from './floor-state';
import type { CourtSpan } from './floor-state';
import type { ReservationRow } from './types';

/** Seluruh hari satu lapangan dalam satu baris: booking, blokir, jam kosong. */
const props = defineProps<{
    name: string;
    spans: CourtSpan[];
    openHour: number;
    closeHour: number;
    /** Jam yang sedang ditampilkan denah. */
    pointer: number;
    canCreate: boolean;
}>();
const emit = defineEmits<{
    open: [reservation: ReservationRow];
    create: [hour: number];
}>();

const total = computed(() => Math.max(1, props.closeHour - props.openHour));
const hours = computed(() =>
    Array.from({ length: total.value }, (_, i) => props.openHour + i),
);
const free = computed(() =>
    hours.value.filter(
        (hour) =>
            !props.spans.some((span) => hour >= span.start && hour < span.end),
    ),
);

/** Spans may reach outside opening hours; the bar shows the open part. */
function place(start: number, end: number): Record<string, string> {
    const from = Math.max(start, props.openHour);
    const to = Math.min(end, props.closeHour);

    return {
        left: `${((from - props.openHour) / total.value) * 100}%`,
        width: `${(Math.max(0, to - from) / total.value) * 100}%`,
    };
}

const middle = computed(() => props.openHour + Math.round(total.value / 2));
const visible = computed(() =>
    props.spans.filter(
        (span) => span.end > props.openHour && span.start < props.closeHour,
    ),
);
const marker = computed(() =>
    props.pointer >= props.openHour && props.pointer < props.closeHour
        ? `${((props.pointer - props.openHour) / total.value) * 100}%`
        : null,
);
</script>

<template>
    <div data-test="hour-strip">
        <div
            class="relative h-9 overflow-hidden rounded-md border bg-success-soft/60"
            role="group"
            :aria-label="`Jadwal sehari ${name}`"
        >
            <button
                v-for="hour in canCreate ? free : []"
                :key="`free-${hour}`"
                type="button"
                class="absolute inset-y-0 border-r border-success/20 hover:bg-success/25 focus-visible:bg-success/25"
                :style="place(hour, hour + 1)"
                :aria-label="`Booking ${name} ${formatHour(hour)}`"
                :title="`Kosong ${formatHour(hour)} · klik untuk booking`"
                @click="emit('create', hour)"
            />
            <template
                v-for="span in visible"
                :key="`${span.type}-${span.start}`"
            >
                <button
                    v-if="span.type === 'booking'"
                    type="button"
                    class="absolute inset-y-0.5 truncate rounded px-1 text-left text-[10px] font-bold hover:brightness-110"
                    :class="PAYMENT_LOOK[span.booking.payment_state].solid"
                    :style="place(span.start, span.end)"
                    :aria-label="`${name} ${hourRange(span.start, span.end)}, ${span.booking.customer_name}, ${paymentShortText(span.booking)}`"
                    :title="`${hourRange(span.start, span.end)} · ${span.booking.customer_name} · ${paymentShortText(span.booking)}`"
                    @click="emit('open', span.booking)"
                >
                    {{ span.booking.customer_name }}
                </button>
                <div
                    v-else
                    class="absolute inset-y-0.5 rounded"
                    :style="{
                        ...place(span.start, span.end),
                        backgroundImage: HATCH,
                    }"
                    role="img"
                    :aria-label="`${name} ${hourRange(span.start, span.end)} diblokir: ${span.block.reason}`"
                    :title="`${hourRange(span.start, span.end)} · Diblokir: ${span.block.reason}`"
                />
            </template>
            <span
                v-if="marker"
                class="pointer-events-none absolute inset-y-0 w-0.5 bg-red-600"
                :style="{ left: marker }"
                aria-hidden="true"
            />
        </div>
        <div
            class="relative mt-0.5 flex justify-between text-[10px] text-muted-foreground tabular-nums"
            aria-hidden="true"
        >
            <span>{{ formatHour(openHour) }}</span>
            <span
                class="absolute -translate-x-1/2"
                :style="{ left: `${((middle - openHour) / total) * 100}%` }"
                >{{ formatHour(middle) }}</span
            >
            <span>{{ formatHour(closeHour) }}</span>
        </div>
    </div>
</template>
