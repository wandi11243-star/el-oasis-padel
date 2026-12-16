<script setup lang="ts">
import { ChevronLeft, ChevronRight, Lock, Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useEnums } from '@/composables/useEnums';
import { eventDates, eventHours, eventsOn, TYPE_LOOK } from './event-look';
import type { EventCalendarData, EventRow } from './types';

/**
 * Kalender bulan. Ruang lebar: pita berwarna jenis di tiap tanggal. Ruang
 * sempit: titik per tanggal, lalu daftar untuk tanggal yang dipilih.
 */
const props = defineProps<{
    calendar: EventCalendarData;
    events: EventRow[];
    canCreate?: boolean;
}>();
const emit = defineEmits<{
    open: [id: number];
    month: [month: string];
    create: [date: string];
}>();

const { label } = useEnums();
/** "Rapat bulanan · 5 Des 2026 · 09:00–11:00 WIB · Internal tim" */
const summary = (event: EventRow): string =>
    [
        event.name,
        eventDates(event),
        eventHours(event),
        event.visibility === 'public'
            ? null
            : label('eventVisibility', event.visibility),
    ]
        .filter(Boolean)
        .join(' · ');
const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const PER_DAY = 3;

const expanded = ref<string[]>([]);
const picked = ref<string | null>(null);
watch(
    () => props.calendar.month,
    () => {
        expanded.value = [];
        picked.value = null;
    },
);

const days = computed(() =>
    props.calendar.days.map((day) => ({
        ...day,
        events: eventsOn(props.events, day.date),
    })),
);
const pickedDay = computed(() =>
    days.value.find((day) => day.date === picked.value),
);
/** Narrow list: the picked day, or everything that touches this month. */
const agenda = computed(() => {
    if (pickedDay.value) return pickedDay.value.events;

    const inMonth = days.value.filter((day) => day.in_month);

    return props.events.filter((event) =>
        inMonth.some(
            (day) => event.start_date <= day.date && event.end_date >= day.date,
        ),
    );
});

const shown = (date: string, events: EventRow[]): EventRow[] =>
    expanded.value.includes(date) ? events : events.slice(0, PER_DAY);

const ribbon = (event: EventRow): string =>
    `${TYPE_LOOK[event.type].solid} ${event.status === 'cancelled' ? 'line-through opacity-60' : ''}`;
</script>

<template>
    <div class="@container space-y-3" data-test="event-calendar">
        <div class="flex flex-wrap items-center gap-2">
            <Button
                type="button"
                variant="outline"
                size="icon-sm"
                aria-label="Bulan sebelumnya"
                @click="emit('month', calendar.previous)"
                ><ChevronLeft
            /></Button>
            <Input
                type="month"
                class="h-8 w-44"
                aria-label="Pilih bulan kalender"
                :model-value="calendar.month"
                @update:model-value="
                    (value) => value && emit('month', String(value))
                "
            />
            <Button
                type="button"
                variant="outline"
                size="icon-sm"
                aria-label="Bulan berikutnya"
                @click="emit('month', calendar.next)"
                ><ChevronRight
            /></Button>
            <Button
                v-if="calendar.month !== calendar.current"
                type="button"
                variant="outline"
                size="sm"
                @click="emit('month', calendar.current)"
                >Bulan ini</Button
            >
            <h2 class="ml-1 text-lg font-bold">{{ calendar.label }}</h2>
        </div>

        <div class="overflow-hidden rounded-xl border">
            <div
                class="grid grid-cols-7 border-b bg-muted/50 text-center text-xs font-bold text-muted-foreground"
                aria-hidden="true"
            >
                <span v-for="name in weekdays" :key="name" class="py-2">{{
                    name
                }}</span>
            </div>

            <!-- Wide: ribbons -->
            <div class="hidden grid-cols-7 @2xl:grid">
                <div
                    v-for="day in days"
                    :key="day.date"
                    class="group/day flex min-h-28 min-w-0 flex-col gap-1 border-r border-b p-1.5 [&:nth-child(7n)]:border-r-0"
                    :class="day.in_month ? '' : 'bg-muted/30'"
                    :data-date="day.date"
                >
                    <div class="flex items-center justify-between">
                        <span
                            class="grid size-6 place-items-center rounded-full text-xs font-bold"
                            :class="[
                                day.is_today
                                    ? 'bg-primary text-primary-foreground'
                                    : '',
                                day.in_month ? '' : 'text-muted-foreground',
                            ]"
                            :aria-label="day.label"
                            >{{ day.day }}</span
                        >
                        <button
                            v-if="canCreate"
                            type="button"
                            class="grid size-6 place-items-center rounded-md text-muted-foreground opacity-0 group-hover/day:opacity-100 hover:bg-accent hover:text-foreground focus-visible:opacity-100 pointer-coarse:opacity-100"
                            :aria-label="`Buat event ${day.label}`"
                            :title="`Buat event ${day.label}`"
                            @click="emit('create', day.date)"
                        >
                            <Plus class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                    <button
                        v-for="event in shown(day.date, day.events)"
                        :key="event.id"
                        type="button"
                        class="flex min-w-0 items-center gap-1 rounded px-1.5 py-1 text-left text-[11px] font-semibold text-white hover:brightness-110"
                        :class="ribbon(event)"
                        :title="summary(event)"
                        :aria-label="`${event.name}, ${label('eventType', event.type)}, ${label('eventVisibility', event.visibility)}, ${day.label}`"
                        @click="emit('open', event.id)"
                    >
                        <component
                            :is="
                                event.visibility === 'public'
                                    ? TYPE_LOOK[event.type].icon
                                    : Lock
                            "
                            class="size-3 shrink-0"
                            aria-hidden="true"
                        />
                        <span class="truncate">{{ event.name }}</span>
                    </button>
                    <button
                        v-if="
                            day.events.length > PER_DAY &&
                            !expanded.includes(day.date)
                        "
                        type="button"
                        class="rounded-md border bg-background px-1.5 py-0.5 text-[11px] font-semibold hover:bg-accent"
                        @click="expanded.push(day.date)"
                    >
                        +{{ day.events.length - PER_DAY }} lainnya
                    </button>
                </div>
            </div>

            <!-- Narrow: dots -->
            <div class="grid grid-cols-7 @2xl:hidden">
                <button
                    v-for="day in days"
                    :key="day.date"
                    type="button"
                    class="flex min-h-12 flex-col items-center gap-1 border-r border-b py-1.5 [&:nth-child(7n)]:border-r-0"
                    :class="[
                        day.in_month ? '' : 'bg-muted/30 text-muted-foreground',
                        picked === day.date
                            ? 'bg-primary/10 ring-2 ring-primary ring-inset'
                            : '',
                    ]"
                    :aria-label="`${day.label}, ${day.events.length} event`"
                    :aria-pressed="picked === day.date"
                    @click="picked = picked === day.date ? null : day.date"
                >
                    <span
                        class="grid size-6 place-items-center rounded-full text-xs font-bold"
                        :class="
                            day.is_today
                                ? 'bg-primary text-primary-foreground'
                                : ''
                        "
                        >{{ day.day }}</span
                    >
                    <span class="flex h-1.5 gap-0.5" aria-hidden="true">
                        <span
                            v-for="event in day.events.slice(0, PER_DAY)"
                            :key="event.id"
                            class="size-1.5 rounded-full"
                            :class="TYPE_LOOK[event.type].solid"
                        />
                    </span>
                </button>
            </div>
        </div>

        <div class="space-y-2 @2xl:hidden">
            <p class="text-sm font-bold">
                {{ pickedDay ? pickedDay.label : `Event ${calendar.label}` }}
            </p>
            <Button
                v-if="canCreate && pickedDay"
                type="button"
                variant="outline"
                size="sm"
                @click="emit('create', pickedDay.date)"
                ><Plus /> Buat event di tanggal ini</Button
            >
            <p v-if="!agenda.length" class="text-sm text-muted-foreground">
                Tidak ada event.
            </p>
            <ul class="grid gap-2">
                <li v-for="event in agenda" :key="event.id">
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-xl border p-2.5 text-left text-sm hover:border-primary hover:bg-muted/50"
                        @click="emit('open', event.id)"
                    >
                        <span
                            class="grid size-10 shrink-0 place-items-center rounded-lg text-white"
                            :class="TYPE_LOOK[event.type].solid"
                        >
                            <component
                                :is="TYPE_LOOK[event.type].icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                        <span class="min-w-0 flex-1">
                            <b class="block break-words">{{ event.name }}</b>
                            <span class="block text-muted-foreground">{{
                                [eventDates(event), eventHours(event)]
                                    .filter(Boolean)
                                    .join(' · ')
                            }}</span>
                            <span
                                v-if="event.visibility !== 'public'"
                                class="mt-0.5 flex items-center gap-1 text-xs font-semibold"
                                ><Lock class="size-3" aria-hidden="true" />{{
                                    label('eventVisibility', event.visibility)
                                }}</span
                            >
                        </span>
                        <ChevronRight
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
