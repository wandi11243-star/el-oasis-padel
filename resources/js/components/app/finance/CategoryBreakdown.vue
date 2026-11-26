<script setup lang="ts">
import { computed } from 'vue';
import { percent, withShares } from '@/components/app/dashboard/share';
import { formatRupiah } from '@/lib/format';
import { categoryIcon } from './finance-look';
import type { CategoryTotal } from './types';

/** Komposisi satu bulan per kategori; tiap baris adalah tombol penyaring. */
const props = defineProps<{
    categories: CategoryTotal[];
    selected: number | null;
}>();
const emit = defineEmits<{ select: [id: number | null] }>();

const rows = computed(() =>
    withShares(props.categories.map((c) => ({ ...c, amount: c.total }))),
);
</script>

<template>
    <ul class="grid grid-cols-1 gap-2 md:grid-cols-2 2xl:grid-cols-3">
        <li v-for="row in rows" :key="row.id" class="min-w-0">
            <button
                type="button"
                class="flex h-full w-full flex-col gap-2 rounded-lg border bg-card p-3 text-left transition hover:border-primary/60 hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring"
                :class="
                    selected === row.id
                        ? 'border-primary ring-2 ring-primary'
                        : ''
                "
                :aria-pressed="selected === row.id"
                data-test="category-bar"
                @click="emit('select', selected === row.id ? null : row.id)"
            >
                <span class="flex items-start gap-2.5">
                    <span
                        class="grid size-8 shrink-0 place-items-center rounded-lg bg-primary/10 text-primary"
                    >
                        <component
                            :is="categoryIcon(row.slug)"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold break-words">{{
                            row.name
                        }}</span>
                        <span class="block text-xs text-muted-foreground"
                            >{{ row.count }} transaksi</span
                        >
                    </span>
                    <span class="shrink-0 text-right">
                        <span
                            class="block text-sm font-bold whitespace-nowrap tabular-nums"
                            >{{ formatRupiah(row.total) }}</span
                        >
                        <span class="block text-xs text-muted-foreground">{{
                            percent(row.share)
                        }}</span>
                    </span>
                </span>
                <span
                    class="mt-auto block h-2 overflow-hidden rounded-full bg-muted"
                    aria-hidden="true"
                >
                    <span
                        class="block h-full min-w-1 rounded-full bg-primary"
                        :style="{ width: `${row.share}%` }"
                    />
                </span>
            </button>
        </li>
    </ul>
</template>
