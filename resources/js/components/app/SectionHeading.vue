<script setup lang="ts">
import type { Component } from 'vue';
import { SOFT_TONE } from '@/lib/tones';
import type { Tone } from '@/lib/tones';

/** Judul bagian di dalam kartu: ikon lembut, judul, keterangan, slot aksi. */
withDefaults(
    defineProps<{
        title: string;
        icon: Component;
        description?: string;
        tone?: Tone;
    }>(),
    { tone: 'primary', description: undefined },
);
</script>

<template>
    <div class="flex flex-wrap items-center gap-3">
        <span
            class="grid size-9 shrink-0 place-items-center rounded-lg"
            :class="SOFT_TONE[tone]"
        >
            <component :is="icon" class="size-5" aria-hidden="true" />
        </span>
        <div class="min-w-0 flex-1 basis-40">
            <h2 class="font-semibold">{{ title }}</h2>
            <p v-if="description" class="text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>
        <slot />
    </div>
</template>
