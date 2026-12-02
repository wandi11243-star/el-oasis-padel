<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import AcademyBottomNav from '@/components/app/academy/AcademyBottomNav.vue';
import { Toaster } from '@/components/ui/sonner';
import { isAcademyStudent } from '@/lib/academyNavigation';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const studentNav = computed(
    () =>
        page.props.portals.isAcademy &&
        isAcademyStudent(page.props.auth.permissions),
);
const contentClass = computed(() =>
    studentNav.value
        ? 'min-w-0 overflow-x-clip pb-[calc(4rem+env(safe-area-inset-bottom))] md:pb-0'
        : 'min-w-0 overflow-x-clip',
);
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" :class="contentClass">
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <AcademyBottomNav v-if="studentNav" />
        <Toaster />
    </AppShell>
</template>
