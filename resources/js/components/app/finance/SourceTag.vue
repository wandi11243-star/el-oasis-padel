<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Link2 } from '@lucide/vue';
import { computed } from 'vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { Button } from '@/components/ui/button';
import type { TransactionSource } from './types';

/** Tanda transaksi otomatis: tombol ke sumbernya bila boleh dibuka. */
const props = defineProps<{ source: TransactionSource }>();

const text = computed(() => `Otomatis · ${props.source.module_label}`);
const hint = computed(
    () =>
        `${props.source.label ?? props.source.module_label} — ubah dari modul sumbernya`,
);
// Portal Academy bisa berada di alamat lain, jadi dibuka sebagai tautan biasa.
const external = computed(() => !!props.source.url?.startsWith('http'));
</script>

<template>
    <Button
        v-if="source.url"
        as-child
        variant="outline"
        size="sm"
        class="h-auto min-h-8 max-w-full py-1 text-xs whitespace-normal"
    >
        <component
            :is="external ? 'a' : Link"
            :href="source.url"
            :title="hint"
            :aria-label="`${text}: buka ${source.label ?? 'halaman sumber'}`"
            data-test="source-link"
        >
            <Link2 aria-hidden="true" />
            {{ text }}
            <ArrowUpRight aria-hidden="true" />
        </component>
    </Button>
    <span v-else :title="hint" data-test="source-tag">
        <IconBadge :icon="Link2">{{ text }}</IconBadge>
    </span>
</template>
