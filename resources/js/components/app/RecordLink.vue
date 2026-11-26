<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';

/** The name of a record that opens its own page, shaped as a button. */
defineProps<{ href: string }>();
</script>

<template>
    <Button
        as-child
        variant="outline"
        size="sm"
        class="h-auto min-h-8 max-w-72 shrink justify-between py-1 text-left font-bold whitespace-normal"
    >
        <Link :href="href">
            <span class="min-w-0 break-words"><slot /></span>
            <ChevronRight class="text-muted-foreground" aria-hidden="true" />
        </Link>
    </Button>
</template>
