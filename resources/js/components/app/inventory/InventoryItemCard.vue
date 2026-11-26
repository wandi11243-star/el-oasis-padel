<script setup lang="ts">
import { MapPin, Wrench } from '@lucide/vue';
import { computed } from 'vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { formatNumber } from '@/lib/format';
import { isAreaClick } from '@/lib/row-click';
import { categoryIcon } from './categoryIcon';
import ItemActions from './ItemActions.vue';
import { STOCK_LOOK, stockPercent } from './stock-look';
import type { InventoryItem } from './types';

/** Satu barang; klik di area kosong kartu membuka riwayatnya. */
const props = defineProps<{
    item: InventoryItem;
    canMove: boolean;
    canManage: boolean;
}>();
const emit = defineEmits<{
    move: [item: InventoryItem];
    edit: [item: InventoryItem];
    history: [item: InventoryItem];
}>();

const look = computed(() => STOCK_LOOK[props.item.stock_state]);

function openHistory(event: MouseEvent): void {
    if (isAreaClick(event)) emit('history', props.item);
}
</script>

<template>
    <li
        class="flex cursor-pointer flex-col gap-3 rounded-xl border bg-card p-4 shadow-sm transition hover:border-primary hover:shadow-md"
        :class="item.is_active ? '' : 'opacity-70'"
        data-test="inventory-card"
        @click="openHistory"
    >
        <div class="flex items-start gap-3">
            <span
                class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary"
            >
                <component
                    :is="categoryIcon(item.category, item.name)"
                    class="size-5"
                    aria-hidden="true"
                />
            </span>
            <div class="min-w-0 flex-1">
                <h3 class="line-clamp-2 font-bold break-words">
                    {{ item.name }}
                </h3>
                <p class="truncate text-sm text-muted-foreground">
                    {{ item.category }}
                </p>
                <p
                    class="flex items-center gap-1.5 text-sm text-muted-foreground"
                >
                    <MapPin class="size-3.5 shrink-0" aria-hidden="true" />
                    <span class="truncate">{{
                        item.location || 'Lokasi belum diisi'
                    }}</span>
                </p>
            </div>
        </div>
        <div>
            <IconBadge :icon="look.icon" :tone="look.tone">{{
                look.label
            }}</IconBadge>
        </div>
        <div>
            <p class="flex items-baseline justify-between gap-2">
                <span>
                    <b class="text-3xl font-extrabold tabular-nums">{{
                        formatNumber(item.available_quantity)
                    }}</b>
                    <span class="ml-1.5 text-sm text-muted-foreground">
                        {{ item.unit }} tersedia</span
                    >
                </span>
                <span class="text-xs whitespace-nowrap text-muted-foreground"
                    >min. {{ formatNumber(item.minimum_quantity) }}</span
                >
            </p>
            <div
                class="mt-1 h-2 overflow-hidden rounded-full bg-muted"
                aria-hidden="true"
            >
                <div
                    class="h-full rounded-full"
                    :class="look.bar"
                    :style="{
                        width: `${stockPercent(item.available_quantity, item.minimum_quantity)}%`,
                    }"
                />
            </div>
            <p
                v-if="item.damaged_quantity"
                class="mt-1.5 flex items-center gap-1.5 text-sm text-destructive"
            >
                <Wrench class="size-3.5" aria-hidden="true" />
                {{ formatNumber(item.damaged_quantity) }} {{ item.unit }} rusak
            </p>
        </div>
        <ItemActions
            class="mt-auto border-t pt-3"
            :item="item"
            :can-move="canMove"
            :can-manage="canManage"
            @move="emit('move', $event)"
            @edit="emit('edit', $event)"
            @history="emit('history', $event)"
        />
    </li>
</template>
