<script setup lang="ts">
import type { Component } from 'vue';
import { SOFT_TONE } from '@/lib/tones';
import type { Tone } from '@/lib/tones';

/** Badge status berikon; teksnya selalu tampil, warna hanya pendukung. */
withDefaults(defineProps<{ icon: Component; tone?: Tone }>(), {
    tone: 'muted',
});
</script>

<template>
    <span
        class="inline-flex max-w-full items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold"
        :class="SOFT_TONE[tone]"
    >
        <component :is="icon" class="size-3.5 shrink-0" aria-hidden="true" />
        <span class="truncate"><slot /></span>
    </span>
</template>
