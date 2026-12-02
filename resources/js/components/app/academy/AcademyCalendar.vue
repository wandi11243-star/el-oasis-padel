<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, CalendarDays } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/academy';
import type { AcademyCalendarData, CalendarEntry } from './calendar';
const props = defineProps<{ calendar: AcademyCalendarData }>();
const emit = defineEmits<{ select: [entry: CalendarEntry] }>();
const date = ref(props.calendar.anchor_date);
watch(
    () => props.calendar.anchor_date,
    (value) => {
        date.value = value;
    },
);
const height = computed(
    () => (props.calendar.close_hour - props.calendar.open_hour) * 64,
);
const hours = computed(() =>
    Array.from(
        { length: props.calendar.close_hour - props.calendar.open_hour },
        (_, i) => props.calendar.open_hour + i,
    ),
);
/** Agenda untuk layar sempit: hanya hari di periode yang punya kegiatan. */
const agendaDays = computed(() =>
    props.calendar.days.filter((d) => d.in_period && d.entries.length > 0),
);
const colors: Record<string, string> = {
    blue: 'border-blue-300 bg-blue-100 text-blue-950 dark:border-blue-700 dark:bg-blue-950 dark:text-blue-100',
    teal: 'border-teal-300 bg-teal-100 text-teal-950 dark:border-teal-700 dark:bg-teal-950 dark:text-teal-100',
    purple: 'border-purple-300 bg-purple-100 text-purple-950 dark:border-purple-700 dark:bg-purple-950 dark:text-purple-100',
    rose: 'border-rose-300 bg-rose-100 text-rose-950 dark:border-rose-700 dark:bg-rose-950 dark:text-rose-100',
    lime: 'border-lime-300 bg-lime-100 text-lime-950 dark:border-lime-700 dark:bg-lime-950 dark:text-lime-100',
    cyan: 'border-cyan-300 bg-cyan-100 text-cyan-950 dark:border-cyan-700 dark:bg-cyan-950 dark:text-cyan-100',
    amber: 'border-amber-300 bg-amber-100 text-amber-950 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100',
    emerald:
        'border-emerald-300 bg-emerald-100 text-emerald-950 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-100',
    pink: 'border-pink-300 bg-pink-100 text-pink-950 dark:border-pink-700 dark:bg-pink-950 dark:text-pink-100',
};
function color(entry: { color: string }): string {
    return colors[entry.color] ?? colors.blue;
}
function navigate(
    view: AcademyCalendarData['view'],
    anchor = date.value,
): void {
    if (!anchor) return;
    router.get(
        index().url,
        { section: 'schedule', period: view, date: anchor },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
function position(entry: CalendarEntry): Record<string, string> {
    const lanes = entry.lanes ?? 1;
    return {
        top: `${(((entry.start_minute ?? 0) - props.calendar.open_hour * 60) / 60) * 64}px`,
        height: `${Math.max(40, (((entry.end_minute ?? 0) - (entry.start_minute ?? 0)) / 60) * 64 - 3)}px`,
        left: `calc(${((entry.lane ?? 0) / lanes) * 100}% + 3px)`,
        width: `calc(${100 / lanes}% - 6px)`,
    };
}
</script>
<template>
    <section class="grid gap-4" aria-label="Kalender latihan dan kegiatan">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <Button
                    variant="outline"
                    size="icon"
                    aria-label="Periode sebelumnya"
                    @click="navigate(calendar.view, calendar.previous_date)"
                    ><ChevronLeft /></Button
                ><Button
                    variant="outline"
                    size="icon"
                    aria-label="Periode berikutnya"
                    @click="navigate(calendar.view, calendar.next_date)"
                    ><ChevronRight /></Button
                ><Button
                    variant="outline"
                    @click="navigate(calendar.view, calendar.today)"
                    >Hari ini</Button
                ><Input
                    v-model="date"
                    type="date"
                    class="w-auto"
                    aria-label="Tanggal kalender"
                    @change="navigate(calendar.view)"
                />
            </div>
            <div class="flex rounded-lg border bg-card p-1">
                <Button
                    v-for="view in [
                        ['daily', 'Hari'],
                        ['weekly', 'Minggu'],
                        ['monthly', 'Bulan'],
                    ] as const"
                    :key="view[0]"
                    size="sm"
                    :variant="calendar.view === view[0] ? 'default' : 'outline'"
                    :aria-pressed="calendar.view === view[0]"
                    @click="navigate(view[0])"
                    >{{ view[1] }}</Button
                >
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="flex items-center gap-2 font-bold">
                <CalendarDays class="size-4 text-primary" />{{ calendar.label }}
            </h2>
            <span class="text-xs text-muted-foreground"
                >Waktu Indonesia Barat (WIB)</span
            >
        </div>
        <div
            v-if="calendar.legend.length"
            class="flex flex-wrap gap-2"
            aria-label="Keterangan warna"
        >
            <span
                v-for="item in calendar.legend"
                :key="item.key"
                :class="color(item)"
                class="rounded-full border px-3 py-1 text-xs font-semibold"
                >{{ item.label }}</span
            >
        </div>
        <div class="grid gap-4 sm:hidden" data-test="academy-agenda">
            <p
                v-if="!agendaDays.length"
                class="rounded-xl border bg-card p-5 text-center text-sm text-muted-foreground"
            >
                Tidak ada kegiatan di periode ini.
            </p>
            <section
                v-for="day in agendaDays"
                :key="`agenda-${day.date}`"
                class="grid gap-2"
            >
                <h3
                    class="flex items-center gap-2 text-sm font-bold"
                    :class="{ 'text-primary': day.is_today }"
                >
                    {{ day.label }}
                    <span
                        v-if="day.is_today"
                        class="rounded-full bg-primary/10 px-2 py-0.5 text-[11px]"
                        >Hari ini</span
                    >
                </h3>
                <button
                    v-for="entry in day.entries"
                    :key="entry.key"
                    type="button"
                    class="grid min-h-14 gap-0.5 rounded-xl border p-3 text-left text-sm"
                    :class="[
                        color(entry),
                        { 'border-dashed opacity-60': entry.cancelled },
                    ]"
                    @click="emit('select', entry)"
                >
                    <span class="font-bold"
                        >{{ entry.time_label }} · {{ entry.title }}</span
                    >
                    <span class="text-xs">{{ entry.subtitle }}</span>
                    <span
                        v-if="entry.cancelled || entry.status_label"
                        class="text-xs font-semibold"
                        >{{
                            entry.cancelled ? 'Dibatalkan' : entry.status_label
                        }}</span
                    >
                </button>
            </section>
        </div>
        <div
            v-if="calendar.view === 'monthly'"
            class="hidden overflow-x-auto rounded-xl border bg-card sm:block"
            data-test="academy-month-calendar"
        >
            <div class="grid min-w-[700px] grid-cols-7">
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
                    class="border-b bg-muted/30 p-3 text-center text-xs font-bold text-muted-foreground"
                >
                    {{ day }}
                </div>
                <div
                    v-for="day in calendar.days"
                    :key="day.date"
                    class="min-h-36 border-r border-b p-2"
                    :class="{
                        'bg-muted/25 text-muted-foreground': !day.in_period,
                        'bg-primary/5': day.is_today,
                    }"
                >
                    <button
                        class="mb-2 flex size-7 items-center justify-center rounded-full text-sm font-bold hover:bg-primary/10"
                        :class="{
                            'bg-primary text-primary-foreground': day.is_today,
                        }"
                        :aria-label="day.label"
                        @click="navigate('daily', day.date)"
                    >
                        {{ day.number }}
                    </button>
                    <div class="grid gap-1">
                        <button
                            v-for="entry in day.entries.slice(0, 3)"
                            :key="entry.key"
                            class="overflow-hidden rounded-md border px-2 py-1.5 text-left text-[11px] leading-snug transition-opacity hover:opacity-80"
                            :class="[
                                color(entry),
                                { 'border-dashed opacity-55': entry.cancelled },
                            ]"
                            :title="`${entry.time_label} · ${entry.title} · ${entry.subtitle} · ${entry.status_label}`"
                            @click="emit('select', entry)"
                        >
                            <span class="block truncate font-bold"
                                >{{ entry.time_label }} ·
                                {{ entry.title }}</span
                            ><span class="block truncate">{{
                                entry.subtitle
                            }}</span
                            ><span v-if="entry.cancelled" class="block"
                                >Dibatalkan</span
                            ></button
                        ><button
                            v-if="day.entries.length > 3"
                            class="rounded-md border bg-background px-2 py-1 text-center text-xs font-semibold text-primary hover:bg-accent"
                            @click="navigate('daily', day.date)"
                        >
                            +{{ day.entries.length - 3 }} kegiatan lainnya
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div
            v-else
            class="hidden max-h-[720px] overflow-auto rounded-xl border bg-card sm:block"
            data-test="academy-time-calendar"
        >
            <div
                class="grid"
                :style="{
                    gridTemplateColumns: `3.5rem repeat(${calendar.days.length}, minmax(0, 1fr))`,
                    minWidth: calendar.view === 'weekly' ? '1000px' : '0',
                }"
            >
                <div
                    class="sticky top-0 left-0 z-40 flex min-h-16 items-center justify-center border-b bg-card text-[10px] font-bold text-muted-foreground"
                >
                    WIB
                </div>
                <div
                    v-for="day in calendar.days"
                    :key="`heading-${day.date}`"
                    class="sticky top-0 z-30 grid min-h-16 place-content-center border-b border-l bg-card p-2 text-center"
                    :class="{ 'text-primary': day.is_today }"
                >
                    <span class="text-[11px] font-semibold uppercase">{{
                        day.weekday
                    }}</span
                    ><b class="mt-1 text-xl">{{ day.number }}</b>
                </div>
                <div
                    class="sticky left-0 z-20 border-b bg-card px-1 py-3 text-center text-[10px] text-muted-foreground"
                >
                    Kegiatan
                </div>
                <div
                    v-for="day in calendar.days"
                    :key="`all-day-${day.date}`"
                    class="grid min-w-0 content-start gap-1 border-b border-l p-1"
                >
                    <button
                        v-for="entry in day.entries.filter(
                            (entry) => entry.all_day,
                        )"
                        :key="entry.key"
                        class="w-full min-w-0 overflow-hidden rounded-md border px-2 py-1.5 text-left text-[11px]"
                        :class="[
                            color(entry),
                            { 'border-dashed opacity-55': entry.cancelled },
                        ]"
                        :title="`${entry.title} · ${entry.status_label}`"
                        @click="emit('select', entry)"
                    >
                        <b class="block truncate">{{ entry.title }}</b
                        ><span
                            >{{ entry.time_label }} ·
                            {{ entry.status_label }}</span
                        >
                    </button>
                </div>
                <div
                    class="sticky left-0 z-20 bg-card"
                    :style="{ height: `${height}px` }"
                >
                    <div
                        v-for="hour in hours"
                        :key="hour"
                        class="absolute right-2 text-[10px] text-muted-foreground"
                        :style="{
                            top: `${(hour - calendar.open_hour) * 64 + 3}px`,
                        }"
                    >
                        {{ String(hour).padStart(2, '0') }}:00
                    </div>
                </div>
                <div
                    v-for="day in calendar.days"
                    :key="day.date"
                    class="relative border-l"
                    :class="{ 'bg-primary/[0.025]': day.is_today }"
                    :style="{ height: `${height}px` }"
                >
                    <div
                        v-for="hour in hours"
                        :key="hour"
                        class="absolute inset-x-0 h-16 border-t border-border/60 after:absolute after:inset-x-0 after:top-8 after:border-t after:border-dashed after:border-border/35"
                        :style="{
                            top: `${(hour - calendar.open_hour) * 64}px`,
                        }"
                    />
                    <button
                        v-for="entry in day.entries.filter(
                            (entry) => !entry.all_day,
                        )"
                        :key="entry.key"
                        class="absolute z-10 overflow-hidden rounded-md border border-l-4 p-2 text-left text-[11px] leading-snug transition-shadow hover:z-20 hover:shadow-md"
                        :class="[
                            color(entry),
                            { 'border-dashed opacity-55': entry.cancelled },
                        ]"
                        :style="position(entry)"
                        :title="`${entry.time_label} · ${entry.title} · ${entry.subtitle} · ${entry.status_label}`"
                        @click="emit('select', entry)"
                    >
                        <span class="block font-bold">{{
                            entry.time_label
                        }}</span
                        ><b class="mt-1 line-clamp-2 block">{{ entry.title }}</b
                        ><span class="mt-1 line-clamp-2 block">{{
                            entry.subtitle
                        }}</span
                        ><span
                            v-if="
                                entry.cancelled ||
                                entry.status_label === 'Selesai'
                            "
                            class="mt-1 block text-[10px] font-semibold"
                            >{{ entry.status_label }}</span
                        >
                    </button>
                </div>
            </div>
        </div>
        <p class="text-xs text-muted-foreground">
            Warna membedakan kelas dan jenis kegiatan. Klik jadwal untuk melihat
            detail; tanggal kosong tetap ditampilkan.
        </p>
    </section>
</template>
