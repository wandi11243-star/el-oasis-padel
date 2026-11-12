<script setup lang="ts">
import { computed } from 'vue';
import StatusBadge from '@/components/app/StatusBadge.vue';
import { formatHour } from '@/lib/format';
import type { CourtBlockRow } from '@/types/court-block';
import type { CourtOption, ReservationRow } from './types';

/**
 * Grid jadwal jam × lapangan (pola prototype). Sel kosong "+" → booking baru,
 * sel terisi → buka booking. Hijau gradien = Lunas, kuning = DP.
 */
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

const hours = computed(() =>
    Array.from(
        { length: props.closeHour - props.openHour },
        (_, i) => props.openHour + i,
    ),
);

// Peta "courtId-hour" → reservasi (non-batal).
const occupied = computed(() => {
    const map = new Map<string, ReservationRow>();

    for (const r of props.reservations) {
        if (r.status === 'cancelled') {
            continue;
        }

        for (let h = r.start_hour; h < r.start_hour + r.duration_hours; h++) {
            map.set(`${r.court_id}-${h}`, r);
        }
    }

    return map;
});

const cell = (courtId: number, hour: number) =>
    occupied.value.get(`${courtId}-${hour}`);

const blocked = computed(() => {
    const map = new Map<string, CourtBlockRow>();
    for (const block of props.blocks) {
        for (let hour = block.start_hour; hour < block.end_hour; hour++) {
            map.set(`${block.court_id}-${hour}`, block);
        }
    }
    return map;
});
const blockAt = (courtId: number, hour: number) =>
    blocked.value.get(`${courtId}-${hour}`);

const isStart = (r: ReservationRow, hour: number) => r.start_hour === hour;
</script>

<template>
    <div class="overflow-x-auto">
        <table
            class="w-full min-w-[640px] table-fixed border-collapse text-xs"
            data-test="schedule-grid"
        >
            <thead>
                <tr>
                    <th
                        class="w-20 py-2 text-left text-[11px] font-bold tracking-wide text-muted-foreground uppercase"
                    >
                        Jam
                    </th>
                    <th
                        v-for="c in courts"
                        :key="c.id"
                        class="py-2 text-center text-[11px] font-bold tracking-wide text-muted-foreground uppercase"
                    >
                        {{ c.name }}
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="h in hours" :key="h">
                    <td
                        class="border border-border/60 px-2 font-bold text-muted-foreground"
                    >
                        {{ formatHour(h) }}
                    </td>
                    <td
                        v-for="c in courts"
                        :key="c.id"
                        class="h-9 border border-border/60 p-0 text-center"
                    >
                        <span
                            v-if="blockAt(c.id, h)"
                            class="block h-full truncate bg-muted px-2 py-2 font-medium text-muted-foreground"
                            style="
                                background-image: repeating-linear-gradient(
                                    135deg,
                                    transparent,
                                    transparent 6px,
                                    rgb(107 131 144 / 0.15) 6px,
                                    rgb(107 131 144 / 0.15) 8px
                                );
                            "
                            :title="`Lapangan diblokir: ${blockAt(c.id, h)!.reason}`"
                            :aria-label="`Lapangan diblokir: ${blockAt(c.id, h)!.reason}`"
                            >{{ blockAt(c.id, h)!.reason }}</span
                        >
                        <button
                            v-else-if="cell(c.id, h)"
                            type="button"
                            class="h-full w-full truncate px-2 font-semibold text-white transition hover:brightness-110"
                            :class="
                                cell(c.id, h)!.status === 'paid'
                                    ? 'bg-brand-gradient'
                                    : 'bg-warning'
                            "
                            :title="`${cell(c.id, h)!.customer_name} · ${cell(c.id, h)!.code}`"
                            @click="emit('open', cell(c.id, h)!)"
                        >
                            <span
                                class="inline-flex max-w-full items-center gap-1"
                            >
                                <span class="truncate">{{
                                    isStart(cell(c.id, h)!, h)
                                        ? cell(c.id, h)!.customer_name
                                        : '·'
                                }}</span>
                                <StatusBadge
                                    v-if="
                                        isStart(cell(c.id, h)!, h) &&
                                        cell(c.id, h)!.attendance
                                    "
                                    enum-key="attendance"
                                    :value="cell(c.id, h)!.attendance"
                                    class="shrink-0 px-1.5 py-0 text-[10px]"
                                />
                            </span>
                        </button>
                        <button
                            v-else-if="canCreate"
                            type="button"
                            class="h-full w-full bg-success-soft/50 text-success/60 transition hover:bg-success-soft hover:text-brand-deep"
                            :aria-label="`Booking ${c.name} ${formatHour(h)}`"
                            @click="emit('create', c.id, h)"
                        >
                            +
                        </button>
                        <span v-else class="block h-full bg-success-soft/40" />
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
