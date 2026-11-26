<script setup lang="ts">
import { CalendarCheck } from '@lucide/vue';
import { computed } from 'vue';
import ViewToggle from '@/components/app/ViewToggle.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

export type PeriodType = 'daily' | 'weekly' | 'monthly' | 'yearly';
export type PeriodFilters = {
    period: PeriodType;
    date: string;
    month: number;
    year: number;
};

/** Pilihan periode dashboard (BR-50): jenis, satu pemilih, dan "Periode ini". */
const props = defineProps<{
    filters: PeriodFilters;
    years: number[];
    /** Tanggal hari ini dari server. */
    today: string;
    isCurrent: boolean;
}>();
const emit = defineEmits<{ apply: [patch: Partial<PeriodFilters>] }>();

const types: { value: PeriodType; label: string }[] = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
    { value: 'yearly', label: 'Tahunan' },
];

const month = computed(
    () =>
        `${props.filters.year}-${String(props.filters.month).padStart(2, '0')}`,
);

function chooseDate(value: string | number): void {
    if (/^\d{4}-\d{2}-\d{2}$/.test(String(value))) {
        emit('apply', { date: String(value) });
    }
}

/** Browsers without a month picker give a text box, so check the shape. */
function chooseMonth(value: string | number): void {
    const match = /^(\d{4})-(0[1-9]|1[0-2])$/.exec(String(value));

    if (match) {
        emit('apply', { year: Number(match[1]), month: Number(match[2]) });
    }
}

function goToCurrent(): void {
    const [year, currentMonth] = props.today.split('-').map(Number);

    emit('apply', { date: props.today, year, month: currentMonth });
}
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <ViewToggle
            label="Jenis periode"
            :options="types"
            :model-value="filters.period"
            @update:model-value="emit('apply', { period: $event })"
        />
        <Input
            v-if="filters.period === 'daily' || filters.period === 'weekly'"
            type="date"
            class="h-10 w-44 bg-card"
            :aria-label="
                filters.period === 'daily'
                    ? 'Pilih tanggal'
                    : 'Pilih tanggal dalam minggu'
            "
            :model-value="filters.date"
            @update:model-value="chooseDate"
        />
        <Input
            v-else-if="filters.period === 'monthly'"
            type="month"
            class="h-10 w-48 bg-card"
            aria-label="Pilih bulan"
            :min="`${years[0]}-01`"
            :max="`${years[years.length - 1]}-12`"
            :model-value="month"
            @update:model-value="chooseMonth"
        />
        <select
            v-else
            class="h-10 rounded-md border border-input bg-card px-3 text-sm"
            aria-label="Pilih tahun"
            :value="filters.year"
            @change="
                emit('apply', {
                    year: Number(($event.target as HTMLSelectElement).value),
                })
            "
        >
            <option v-for="year in years" :key="year" :value="year">
                {{ year }}
            </option>
        </select>
        <Button
            v-if="!isCurrent"
            type="button"
            variant="outline"
            class="h-10"
            @click="goToCurrent"
            ><CalendarCheck /> Periode ini</Button
        >
    </div>
</template>
