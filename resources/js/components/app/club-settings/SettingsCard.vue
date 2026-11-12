<script setup lang="ts">
/** Kartu bagian pengaturan (pola `.card h3` prototype). */
defineProps<{ title: string; description?: string }>();
</script>

<template>
    <section class="rounded-xl bg-card p-5 shadow-sm md:p-6">
        <header class="mb-4">
            <h2
                class="text-[13px] font-bold tracking-wide text-brand-dark uppercase dark:text-foreground"
            >
                {{ title }}
            </h2>
            <p v-if="description" class="mt-1 text-sm text-muted-foreground">
                {{ description }}
            </p>
        </header>
        <slot />
    </section>
</template>
