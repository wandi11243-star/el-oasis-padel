<script setup lang="ts">
import { computed } from 'vue';
import { useScheduleClock } from '@/composables/useScheduleClock';
import { countdown } from '@/lib/schedule-live';
const props = defineProps<{ reservationId: number; compact?: boolean }>();
const clock = useScheduleClock();
const phase = computed(() => clock?.phase(props.reservationId));
const colors = {
    scheduled: 'bg-slate-100 text-slate-700',
    starting_soon: 'bg-blue-100 text-blue-800 ring-1 ring-blue-300',
    ongoing: 'bg-emerald-100 text-emerald-800',
    ending_soon: 'bg-orange-100 text-orange-900 ring-1 ring-orange-400',
    finished: 'bg-slate-100 text-slate-500',
};
</script>
<template>
    <span
        v-if="phase"
        class="inline-flex max-w-full flex-wrap items-center gap-1 text-[10px]"
        :data-live-status="phase.key"
    >
        <span
            class="rounded px-1.5 py-0.5 font-semibold"
            :class="colors[phase.key]"
            >{{ phase.label }}</span
        >
        <span
            v-if="!compact && phase.countdown_to !== null && clock"
            class="font-medium tabular-nums"
            >{{ phase.countdown_label }}
            {{ countdown(phase.countdown_to, clock.now.value) }}</span
        >
    </span>
</template>
