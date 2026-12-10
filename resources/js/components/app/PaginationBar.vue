<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { buttonVariants } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/**
 * Navigasi halaman untuk data Laravel ->paginate()->withQueryString().
 * Layar sempit hanya menampilkan "Hal. x dari y" di antara tombol panah agar
 * deretan nomor halaman tidak meluber; nomor halaman muncul mulai 640 px.
 */
const props = defineProps<{
    paginator: Omit<Paginated<unknown>, 'data'>;
}>();

// Laravel menyertakan link "« Previous" & "Next »" di ujung; kita pakai ikon sendiri.
const pages = computed(() => props.paginator.links.slice(1, -1));
</script>

<template>
    <div
        v-if="paginator.total > 0"
        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 pt-4 text-sm"
    >
        <p class="text-muted-foreground tabular-nums">
            Menampilkan {{ formatNumber(paginator.from ?? 0) }}–{{
                formatNumber(paginator.to ?? 0)
            }}
            dari {{ formatNumber(paginator.total) }} data
        </p>
        <nav
            v-if="paginator.last_page > 1"
            class="flex flex-wrap items-center gap-1"
            aria-label="Navigasi halaman"
        >
            <component
                :is="paginator.prev_page_url ? Link : 'span'"
                :href="paginator.prev_page_url ?? undefined"
                preserve-scroll
                :class="
                    cn(
                        buttonVariants({ variant: 'outline', size: 'icon-sm' }),
                        !paginator.prev_page_url &&
                            'pointer-events-none opacity-50',
                    )
                "
                :aria-disabled="!paginator.prev_page_url || undefined"
                aria-label="Halaman sebelumnya"
            >
                <ChevronLeft />
            </component>
            <span
                class="px-2 text-muted-foreground tabular-nums sm:hidden"
                aria-current="page"
            >
                Hal. {{ formatNumber(paginator.current_page) }} dari
                {{ formatNumber(paginator.last_page) }}
            </span>
            <template v-for="(link, i) in pages" :key="`${i}-${link.label}`">
                <span
                    v-if="!link.url"
                    class="hidden px-2 text-muted-foreground sm:inline"
                    v-text="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    :aria-current="link.active ? 'page' : undefined"
                    :aria-label="`Halaman ${link.label}`"
                    :class="
                        cn(
                            buttonVariants({
                                variant: link.active ? 'default' : 'outline',
                                size: 'sm',
                            }),
                            'hidden h-8 min-w-8 px-2 tabular-nums sm:inline-flex',
                        )
                    "
                    v-text="link.label"
                />
            </template>
            <component
                :is="paginator.next_page_url ? Link : 'span'"
                :href="paginator.next_page_url ?? undefined"
                preserve-scroll
                :class="
                    cn(
                        buttonVariants({ variant: 'outline', size: 'icon-sm' }),
                        !paginator.next_page_url &&
                            'pointer-events-none opacity-50',
                    )
                "
                :aria-disabled="!paginator.next_page_url || undefined"
                aria-label="Halaman berikutnya"
            >
                <ChevronRight />
            </component>
        </nav>
    </div>
</template>
