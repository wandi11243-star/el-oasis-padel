<script setup lang="ts">
import { computed } from 'vue';

/** Kartu KPI dashboard: garis atas berwarna, label kecil, nilai besar. */
const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        sub?: string;
        tone?: 'default' | 'positive' | 'negative';
    }>(),
    { tone: 'default', sub: undefined },
);

const toneClass = computed(
    () =>
        ({
            default: 'border-t-primary',
            positive: 'border-t-success',
            negative: 'border-t-destructive',
        })[props.tone],
);
</script>

<template>
    <div
        class="rounded-xl border-t-4 bg-card px-4 py-3.5 shadow-sm"
        :class="toneClass"
    >
        <div
            class="text-[11px] font-bold tracking-wide text-muted-foreground uppercase"
        >
            {{ label }}
        </div>
        <div
            class="mt-1 text-xl font-extrabold break-words tabular-nums"
            :class="
                tone === 'negative'
                    ? 'text-destructive'
                    : 'text-brand-dark dark:text-foreground'
            "
        >
            {{ value }}
        </div>
        <div v-if="sub" class="mt-0.5 text-[11px] text-muted-foreground">
            {{ sub }}
        </div>
    </div>
</template>
