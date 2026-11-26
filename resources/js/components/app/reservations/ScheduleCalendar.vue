<script setup lang="ts">
import { computed } from 'vue';
import ScheduleLiveBadge from './ScheduleLiveBadge.vue';
import ScheduleContact from './ScheduleContact.vue';
import { Button } from '@/components/ui/button';
import { formatHour } from '@/lib/format';
import { PAYMENT_LOOK, paymentShortText } from '@/lib/payment-state';
import type { CourtBlockRow } from '@/types/court-block';
import type {
    CourtOption,
    ReservationRow,
    ScheduleDay,
    SchedulePeriod,
} from './types';

const props = defineProps<{
    period: SchedulePeriod;
    days: ScheduleDay[];
    courts: CourtOption[];
    reservations: ReservationRow[];
    blocks: CourtBlockRow[];
    canCreate: boolean;
}>();
const emit = defineEmits<{
    open: [reservation: ReservationRow];
    day: [date: string];
    create: [date: string, courtId?: number];
}>();

const bookings = computed(() => {
    const byDate = new Map<string, ReservationRow[]>();
    for (const booking of props.reservations) {
        const items = byDate.get(booking.date) ?? [];
        items.push(booking);
        byDate.set(booking.date, items);
    }
    return byDate;
});
type CourtEvent =
    | { kind: 'booking'; value: ReservationRow }
    | { kind: 'block'; value: CourtBlockRow };
const courtEvents = computed(() => {
    const grouped = new Map<string, CourtEvent[]>();
    function add(event: CourtEvent): void {
        const key = `${event.value.date}-${event.value.court_id}`;
        const items = grouped.get(key) ?? [];
        items.push(event);
        grouped.set(key, items);
    }
    for (const value of props.reservations) add({ kind: 'booking', value });
    for (const value of props.blocks) add({ kind: 'block', value });
    for (const items of grouped.values())
        items.sort((a, b) => a.value.start_hour - b.value.start_hour);
    return grouped;
});
const eventsForCourt = (date: string, courtId: number) =>
    courtEvents.value.get(`${date}-${courtId}`) ?? [];
const color = (booking: ReservationRow) =>
    PAYMENT_LOOK[booking.payment_state].solid;
// Said in words too: "not paid" and "down payment" must not rely on colour.
const paymentLine = (booking: ReservationRow) =>
    booking.payment_state === 'unpaid'
        ? `Belum bayar · ${paymentShortText(booking)}`
        : paymentShortText(booking);
</script>

<template>
    <div
        v-if="period === 'weekly'"
        class="overflow-x-auto rounded-lg border"
        data-test="schedule-week"
    >
        <table class="w-full min-w-[1050px] table-fixed text-xs">
            <thead>
                <tr class="bg-muted/40">
                    <th class="w-32 border-r p-3 text-left font-semibold">
                        Lapangan
                    </th>
                    <th
                        v-for="day in days"
                        :key="day.date"
                        class="border-r p-2 align-top last:border-r-0"
                        :class="day.is_today ? 'bg-success-soft' : ''"
                    >
                        <button
                            type="button"
                            class="w-full rounded p-1 hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                            :aria-label="`Lihat jadwal ${day.label}`"
                            @click="emit('day', day.date)"
                        >
                            <span
                                class="block font-semibold"
                                :class="
                                    day.is_weekend ? 'text-warning-strong' : ''
                                "
                                >{{ day.weekday_label }},
                                {{ day.day_number }}</span
                            >
                            <span
                                class="mt-1 block font-normal text-muted-foreground"
                                >{{ day.bookings }} booking</span
                            >
                        </button>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="court in courts" :key="court.id" class="border-t">
                    <th class="border-r p-3 text-left align-top font-semibold">
                        {{ court.name }}
                    </th>
                    <td
                        v-for="day in days"
                        :key="day.date"
                        class="border-r p-1.5 align-top last:border-r-0"
                        :class="day.is_today ? 'bg-success-soft/30' : ''"
                    >
                        <div class="space-y-1.5">
                            <template
                                v-for="entry in eventsForCourt(
                                    day.date,
                                    court.id,
                                )"
                                :key="`${entry.kind}-${entry.value.id}`"
                            >
                                <div
                                    v-if="entry.kind === 'block'"
                                    class="rounded border border-dashed bg-muted p-2 text-muted-foreground"
                                    :title="entry.value.reason"
                                >
                                    <b class="block"
                                        >{{
                                            formatHour(entry.value.start_hour)
                                        }}–{{
                                            formatHour(entry.value.end_hour)
                                        }}
                                        · Diblokir</b
                                    >
                                    <span class="line-clamp-2">{{
                                        entry.value.reason
                                    }}</span>
                                </div>
                                <button
                                    v-else
                                    type="button"
                                    class="block w-full rounded p-2 text-left hover:brightness-110 focus-visible:ring-2 focus-visible:ring-ring"
                                    :class="color(entry.value)"
                                    :title="`${entry.value.code} · ${entry.value.customer_name}`"
                                    @click="emit('open', entry.value)"
                                >
                                    <b class="block"
                                        >{{
                                            formatHour(entry.value.start_hour)
                                        }}–{{
                                            formatHour(
                                                entry.value.start_hour +
                                                    entry.value.duration_hours,
                                            )
                                        }}</b
                                    >
                                    <span class="block truncate">{{
                                        entry.value.customer_name
                                    }}</span>
                                    <span
                                        v-if="entry.value.coaching"
                                        class="block truncate text-[10px]"
                                        >Coaching ·
                                        {{
                                            entry.value.coaching.coach_name
                                        }}</span
                                    >
                                    <span
                                        class="mt-0.5 flex items-center gap-1 text-[10px] font-bold"
                                    >
                                        <component
                                            :is="
                                                PAYMENT_LOOK[
                                                    entry.value.payment_state
                                                ].icon
                                            "
                                            class="size-3 shrink-0"
                                            aria-hidden="true"
                                        />
                                        {{ paymentLine(entry.value) }}
                                    </span>
                                </button>
                                <div
                                    v-if="entry.kind === 'booking'"
                                    class="space-y-1 rounded border bg-card p-1.5"
                                >
                                    <ScheduleLiveBadge
                                        :reservation-id="entry.value.id"
                                    />
                                    <ScheduleContact
                                        :reservation-id="entry.value.id"
                                    />
                                </div>
                            </template>
                            <Button
                                v-if="canCreate"
                                variant="outline"
                                size="sm"
                                class="h-7 w-full text-xs text-success-strong"
                                :aria-label="`Booking baru ${court.name}, ${day.label}`"
                                @click="emit('create', day.date, court.id)"
                                >+ Booking</Button
                            >
                            <span
                                v-else-if="
                                    !eventsForCourt(day.date, court.id).length
                                "
                                class="block p-2 text-center text-muted-foreground"
                                >Kosong</span
                            >
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-else class="overflow-x-auto" data-test="schedule-month">
        <div class="min-w-[770px]">
            <div
                class="grid grid-cols-7 rounded-t-lg border bg-muted/40 text-center text-xs font-semibold"
            >
                <div
                    v-for="day in [
                        'Sen',
                        'Sel',
                        'Rab',
                        'Kam',
                        'Jum',
                        'Sab',
                        'Min',
                    ]"
                    :key="day"
                    class="p-2"
                >
                    {{ day }}
                </div>
            </div>
            <div class="grid grid-cols-7 border-l">
                <section
                    v-for="day in days"
                    :key="day.date"
                    class="min-h-40 border-r border-b p-2"
                    :class="[
                        !day.in_period
                            ? 'bg-muted/30 text-muted-foreground'
                            : 'bg-card',
                        day.is_today ? 'ring-2 ring-success ring-inset' : '',
                    ]"
                    :aria-label="day.label"
                >
                    <button
                        type="button"
                        class="mb-2 flex w-full items-center justify-between rounded px-1 py-0.5 text-left hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring"
                        :aria-label="`Lihat jadwal ${day.label}`"
                        @click="emit('day', day.date)"
                    >
                        <b
                            :class="day.is_weekend ? 'text-warning-strong' : ''"
                            >{{ day.day_number }}</b
                        >
                        <span
                            v-if="day.in_period"
                            class="text-[10px] text-muted-foreground"
                            >{{ day.bookings }} booking</span
                        >
                    </button>
                    <div v-if="day.in_period" class="space-y-1">
                        <button
                            v-for="booking in (
                                bookings.get(day.date) ?? []
                            ).slice(0, 3)"
                            :key="booking.id"
                            type="button"
                            class="block w-full rounded p-1.5 text-left text-[10px] hover:brightness-110 focus-visible:ring-2 focus-visible:ring-ring"
                            :class="color(booking)"
                            :title="`${booking.court_name} · ${booking.customer_name} · ${booking.code}`"
                            @click="emit('open', booking)"
                        >
                            <b class="block truncate"
                                >{{ formatHour(booking.start_hour) }} ·
                                {{ booking.court_name }}</b
                            >
                            <span class="block truncate">{{
                                booking.customer_name
                            }}</span>
                            <span class="flex items-center gap-1 font-bold">
                                <component
                                    :is="
                                        PAYMENT_LOOK[booking.payment_state].icon
                                    "
                                    class="size-3 shrink-0"
                                    aria-hidden="true"
                                />
                                <span class="truncate">{{
                                    paymentShortText(booking)
                                }}</span>
                            </span>
                            <ScheduleLiveBadge
                                :reservation-id="booking.id"
                                compact
                            />
                            <span v-if="booking.coaching" class="block truncate"
                                >Coaching ·
                                {{ booking.coaching.coach_name }}</span
                            >
                        </button>
                        <button
                            v-if="day.blocks"
                            type="button"
                            class="block w-full rounded border border-dashed bg-muted p-1.5 text-left text-[10px] text-muted-foreground hover:bg-accent"
                            @click="emit('day', day.date)"
                        >
                            {{ day.blocks }} blokir lapangan
                        </button>
                        <button
                            v-if="day.bookings > 3"
                            type="button"
                            class="w-full rounded border bg-background px-1.5 py-1 text-center text-[10px] font-semibold text-primary hover:bg-accent"
                            @click="emit('day', day.date)"
                        >
                            Lihat semua {{ day.bookings }} booking
                        </button>
                        <button
                            v-if="canCreate"
                            type="button"
                            class="w-full rounded border border-success/40 px-1.5 py-1 text-center text-[10px] font-semibold text-success-strong hover:bg-success-soft"
                            :aria-label="`Booking baru ${day.label}`"
                            @click="emit('create', day.date)"
                        >
                            + Booking
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>
