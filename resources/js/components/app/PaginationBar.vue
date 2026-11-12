<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed } from 'vue';
import { buttonVariants } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

/** Navigasi halaman untuk data Laravel ->paginate()->withQueryString(). */
const props = defineProps<{
    paginator: Omit<Paginated<unknown>, 'data'>;
}>();

// Laravel menyertakan link "« Previous" & "Next »" di ujung; kita pakai ikon sendiri.
const pages = computed(() => props.paginator.links.slice(1, -1));
</script>

<template>
    <div
        v-if="paginator.last_page > 1 || paginator.total > 0"
        class="flex flex-wrap items-center justify-between gap-3 pt-4 text-sm"
    >
        <p class="text-muted-foreground">
            Menampilkan {{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }} dari
            {{ paginator.total }} data
        </p>
        <nav
            v-if="paginator.last_page > 1"
            class="flex items-center gap-1"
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
                aria-label="Halaman sebelumnya"
            >
                <ChevronLeft />
            </component>
            <template v-for="link in pages" :key="link.label">
                <span
                    v-if="!link.url"
                    class="px-2 text-muted-foreground"
                    v-text="link.label"
                />
                <Link
                    v-else
                    :href="link.url"
                    preserve-scroll
                    :class="
                        buttonVariants({
                            variant: link.active ? 'default' : 'outline',
                            size: 'icon-sm',
                        })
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
                aria-label="Halaman berikutnya"
            >
                <ChevronRight />
            </component>
        </nav>
    </div>
</template>
