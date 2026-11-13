<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
const page = usePage();
</script>

<template>
    <div class="flex aspect-square size-8 items-center justify-center">
        <AppLogoIcon class="size-8" />
    </div>
    <div class="ml-1 grid flex-1 text-left leading-tight">
        <template v-if="page.props.portals?.isAcademy">
            <span
                data-academy-brand
                class="truncate text-[12px] font-semibold tracking-[0.25em] text-[#a9d4ff]"
            >
                EL OASIS
            </span>
            <span
                class="mt-0.5 truncate text-[21px] font-extrabold tracking-[0.16em] text-[#e9f5ff]"
            >
                ACADEMY
            </span>
        </template>
        <template v-else>
            <span
                class="truncate text-brand-gradient text-lg font-extrabold tracking-[0.3em]"
            >
                EL OASIS
            </span>
            <span class="truncate text-[9.5px] tracking-[0.25em] text-white/65">
                PADEL · MANAJEMEN
            </span>
        </template>
    </div>
</template>
