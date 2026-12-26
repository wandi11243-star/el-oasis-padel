<script setup lang="ts">
import { Sparkles } from '@lucide/vue';
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full bg-violet-100 px-2 py-0.5 text-[11px] font-semibold text-violet-800 dark:bg-violet-950 dark:text-violet-200"
        title="Booking trial pemain baru"
        data-test="trial-badge"
        ><Sparkles class="size-3" aria-hidden="true" /> Trial</span
    >
</template>
