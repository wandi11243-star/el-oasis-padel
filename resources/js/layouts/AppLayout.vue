<script setup lang="ts">
import PwaInstallBanner from '@/components/app/PwaInstallBanner.vue';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="px-4 pt-3 empty:hidden"><PwaInstallBanner /></div>
        <slot />
    </AppLayout>
</template>
