<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Palette } from '@lucide/vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan tampilan',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Pengaturan tampilan" />

    <h1 class="sr-only">Pengaturan tampilan</h1>

    <section class="space-y-5 rounded-xl border bg-card p-4 sm:p-5">
        <SectionHeading
            :icon="Palette"
            title="Tampilan"
            description="Area kerja memakai tema terang dengan sidebar gradien El Oasis."
        />
        <AppearanceTabs />
    </section>
</template>
