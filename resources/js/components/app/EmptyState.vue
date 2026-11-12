<script setup lang="ts">
import { Inbox } from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';

/** Pesan kosong (pola `.empty` prototype). */
withDefaults(
    defineProps<{
        title: string;
        description?: string;
        icon?: LucideIcon;
    }>(),
    { icon: () => Inbox, description: undefined },
);
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-2 px-6 py-10 text-center"
    >
        <component :is="icon" class="size-8 text-muted-foreground/60" />
        <p class="text-sm font-semibold">{{ title }}</p>
        <p v-if="description" class="max-w-md text-sm text-muted-foreground">
            {{ description }}
        </p>
        <slot />
    </div>
</template>
