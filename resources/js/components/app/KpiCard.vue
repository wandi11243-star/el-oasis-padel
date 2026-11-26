<script setup lang="ts">
import { computed } from 'vue';
import type { Component } from 'vue';
import { SOFT_TONE } from '@/lib/tones';

/** Kartu KPI: garis atas berwarna, label kecil, nilai besar, ikon opsional. */
const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        sub?: string;
        tone?:
            | 'default'
            | 'positive'
            | 'negative'
            | 'success'
            | 'warning'
            | 'danger'
            | 'info';
        icon?: Component;
        /** 0–100; menampilkan bar di bawah angka. Hanya hiasan: angkanya ada di teks. */
        progress?: number | null;
    }>(),
    { tone: 'default', sub: undefined, icon: undefined, progress: null },
);

const look = computed(
    () =>
        ({
            default: { border: 'border-t-primary', icon: SOFT_TONE.primary },
            positive: { border: 'border-t-success', icon: SOFT_TONE.success },
            negative: {
                border: 'border-t-destructive',
                icon: SOFT_TONE.danger,
            },
            success: { border: 'border-t-success', icon: SOFT_TONE.success },
            warning: { border: 'border-t-warning', icon: SOFT_TONE.warning },
            danger: { border: 'border-t-destructive', icon: SOFT_TONE.danger },
            info: { border: 'border-t-info', icon: SOFT_TONE.info },
        })[props.tone],
);
</script>

<template>
    <div
        class="flex items-start gap-3 rounded-xl border-t-4 bg-card px-4 py-3.5 shadow-sm"
        :class="look.border"
    >
        <span
            v-if="icon"
            data-kpi-icon
            class="hidden size-10 shrink-0 place-items-center rounded-full min-[420px]:grid"
            :class="look.icon"
        >
            <component :is="icon" class="size-5" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1">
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
            <div
                v-if="progress !== null"
                class="mt-2 h-1.5 overflow-hidden rounded-full bg-muted"
                aria-hidden="true"
                data-test="kpi-progress"
            >
                <div
                    class="h-full rounded-full bg-primary"
                    :style="{
                        width: `${Math.min(100, Math.max(0, progress))}%`,
                    }"
                />
            </div>
        </div>
    </div>
</template>
