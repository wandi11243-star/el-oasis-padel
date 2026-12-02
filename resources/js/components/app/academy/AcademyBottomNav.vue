<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { UserRound } from '@lucide/vue';
import { computed } from 'vue';
import { STUDENT_BOTTOM_NAV } from '@/lib/academyNavigation';
import { index } from '@/routes/academy';
import { edit } from '@/routes/profile';

/**
 * Menu bawah murid di HP (< 768 px). Staf tetap memakai sidebar
 * (tab bawah staf dikerjakan di fase A3).
 */
const page = usePage();
const current = computed(() => {
    const url = new URL(page.url, 'http://x');
    return url.searchParams.get('section') ?? 'overview';
});
const onProfile = computed(() => page.url.startsWith('/settings'));

const tab =
    'flex min-h-14 flex-1 flex-col items-center justify-center gap-0.5 px-1 text-[11px] font-semibold transition-colors';
</script>

<template>
    <nav
        class="fixed inset-x-0 bottom-0 z-40 flex border-t bg-card/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
        aria-label="Menu murid"
        data-test="academy-bottom-nav"
    >
        <Link
            v-for="item in STUDENT_BOTTOM_NAV"
            :key="item.section"
            :href="index({ query: { section: item.section } })"
            :class="[
                tab,
                !onProfile && current === item.section
                    ? 'text-primary'
                    : 'text-muted-foreground',
            ]"
            :aria-current="
                !onProfile && current === item.section ? 'page' : undefined
            "
        >
            <component :is="item.icon" class="size-5" />
            {{ item.title }}
        </Link>
        <Link
            :href="edit()"
            :class="[tab, onProfile ? 'text-primary' : 'text-muted-foreground']"
            :aria-current="onProfile ? 'page' : undefined"
        >
            <UserRound class="size-5" />
            Akun
        </Link>
    </nav>
</template>
