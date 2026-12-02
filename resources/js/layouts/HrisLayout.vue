<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Download, LogOut } from '@lucide/vue';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Toaster } from '@/components/ui/sonner';
import PwaInstallBanner from '@/components/app/PwaInstallBanner.vue';
import { install, logout } from '@/routes';
import { home } from '@/routes/hris';

/** Layout HRIS: mobile-first, tanpa sidebar Team (docs/25 §4). */
const page = usePage();
const userName = computed(() => page.props.auth?.user?.name ?? '');
</script>

<template>
    <div class="min-h-svh bg-background text-foreground">
        <header
            class="border-b bg-card/95 pt-[env(safe-area-inset-top)] backdrop-blur sm:sticky sm:top-0 sm:z-20"
        >
            <div class="mx-auto flex h-14 max-w-xl items-center gap-3 px-4">
                <Link :href="home().url" class="flex items-center gap-2">
                    <AppLogoIcon class="size-7" />
                    <span class="leading-tight">
                        <b class="block text-sm tracking-wide">EL OASIS</b>
                        <span
                            class="block text-[10px] tracking-[0.2em] text-muted-foreground"
                            >ABSENSI</span
                        >
                    </span>
                </Link>
                <span class="ml-auto truncate text-sm text-muted-foreground">{{
                    userName
                }}</span>
                <Link
                    v-if="page.props.pwa"
                    :href="install()"
                    class="grid size-11 shrink-0 place-items-center rounded-full text-muted-foreground hover:bg-muted"
                    aria-label="Cara pasang aplikasi"
                >
                    <Download class="size-4" />
                </Link>
                <Link
                    :href="logout()"
                    method="post"
                    as="button"
                    class="flex size-9 items-center justify-center rounded-full text-muted-foreground hover:bg-muted"
                    aria-label="Keluar"
                    data-test="logout-button"
                    ><LogOut class="size-4"
                /></Link>
            </div>
        </header>
        <main
            class="mx-auto max-w-xl px-4 pt-3 pb-[max(1rem,env(safe-area-inset-bottom))] sm:pt-5"
        >
            <div class="mb-3 empty:hidden"><PwaInstallBanner /></div>
            <slot />
        </main>
        <Toaster position="top-center" />
    </div>
</template>
