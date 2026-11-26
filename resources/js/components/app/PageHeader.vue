<script setup lang="ts">
/** Judul halaman + subjudul + slot aksi (pola `.pagehead` prototype). */
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div class="mb-5 flex flex-wrap items-center gap-x-4 gap-y-2">
        <div class="min-w-0 flex-1 basis-60">
            <h1 class="text-xl font-bold text-brand-dark dark:text-foreground">
                {{ title }}
            </h1>
            <p v-if="description" class="text-sm text-muted-foreground">
                {{ description }}
            </p>
        </div>
        <div v-if="$slots.default" class="flex flex-wrap items-center gap-2">
            <slot />
        </div>
    </div>
</template>
