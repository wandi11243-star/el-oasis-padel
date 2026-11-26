<script setup lang="ts">
import { ArrowDownToLine, TriangleAlert } from '@lucide/vue';
import IconBadge from '@/components/app/IconBadge.vue';
import SectionHeading from '@/components/app/SectionHeading.vue';
import { Button } from '@/components/ui/button';
import { formatNumber } from '@/lib/format';
import { categoryIcon } from './categoryIcon';
import { STOCK_LOOK } from './stock-look';
import type { InventoryItem } from './types';

/** Barang yang paling perlu diisi (BR-116), dengan jalan pintas barang masuk. */
defineProps<{
    items: InventoryItem[];
    /** Semua barang yang perlu diisi, termasuk yang tidak ditampilkan. */
    total: number;
    canMove: boolean;
}>();
const emit = defineEmits<{
    receive: [item: InventoryItem];
    showAll: [];
}>();
</script>

<template>
    <section
        v-if="items.length"
        class="space-y-3 rounded-xl border border-warning/50 bg-card p-4 shadow-sm sm:p-5"
        data-test="stock-attention"
    >
        <SectionHeading
            title="Perlu perhatian"
            :icon="TriangleAlert"
            tone="warning"
            description="Stok tersedia sama dengan atau di bawah batas minimum."
        >
            <Button
                v-if="total > items.length"
                type="button"
                variant="outline"
                size="sm"
                @click="emit('showAll')"
                >Lihat semua {{ total }}</Button
            >
        </SectionHeading>
        <ul class="grid gap-2 md:grid-cols-2 xl:grid-cols-3">
            <li
                v-for="item in items"
                :key="item.id"
                class="flex flex-wrap items-center gap-3 rounded-xl border p-3"
            >
                <span
                    class="grid size-10 shrink-0 place-items-center rounded-lg bg-muted"
                >
                    <component
                        :is="categoryIcon(item.category, item.name)"
                        class="size-5"
                        aria-hidden="true"
                    />
                </span>
                <div class="min-w-0 flex-1 basis-32">
                    <p class="font-bold break-words">{{ item.name }}</p>
                    <p class="text-sm text-muted-foreground">
                        Sisa {{ formatNumber(item.available_quantity) }}
                        {{ item.unit }} · min.
                        {{ formatNumber(item.minimum_quantity) }}
                    </p>
                    <IconBadge
                        class="mt-1"
                        :icon="STOCK_LOOK[item.stock_state].icon"
                        :tone="STOCK_LOOK[item.stock_state].tone"
                        >{{ STOCK_LOOK[item.stock_state].label }}</IconBadge
                    >
                </div>
                <Button
                    v-if="canMove"
                    type="button"
                    variant="outline"
                    size="sm"
                    :aria-label="`Catat barang masuk ${item.name}`"
                    @click="emit('receive', item)"
                    ><ArrowDownToLine /> Barang masuk</Button
                >
            </li>
        </ul>
    </section>
</template>
