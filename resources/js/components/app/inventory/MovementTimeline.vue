<script setup lang="ts">
import { History, UserRound } from '@lucide/vue';
import EmptyState from '@/components/app/EmptyState.vue';
import { formatDate, formatNumber } from '@/lib/format';
import { SOFT_TONE } from '@/lib/tones';
import { movementLook, signedQuantity } from './stock-look';
import type { InventoryMovement } from './types';

/** Riwayat pergerakan sebagai linimasa, urutan pencatatan terbaru di atas. */
defineProps<{
    movements: InventoryMovement[];
    kinds: Record<string, string>;
}>();
</script>

<template>
    <EmptyState
        v-if="!movements.length"
        :icon="History"
        title="Belum ada pergerakan stok"
    />
    <ol v-else class="grid gap-0" data-test="movement-timeline">
        <li
            v-for="(entry, position) in movements"
            :key="entry.id"
            class="relative flex gap-3 pb-4 last:pb-0"
        >
            <span
                v-if="position < movements.length - 1"
                class="absolute top-9 bottom-0 left-[1.125rem] w-px bg-border"
                aria-hidden="true"
            />
            <span
                class="grid size-9 shrink-0 place-items-center rounded-full"
                :class="SOFT_TONE[movementLook(entry.kind).tone]"
            >
                <component
                    :is="movementLook(entry.kind).icon"
                    class="size-4"
                    aria-hidden="true"
                />
            </span>
            <div class="min-w-0 flex-1 rounded-xl border p-3 text-sm">
                <div
                    class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1"
                >
                    <p class="min-w-0 break-words">
                        <b>{{ entry.item.name }}</b>
                        <span class="text-muted-foreground">
                            · {{ kinds[entry.kind] ?? entry.kind }}</span
                        >
                    </p>
                    <p class="font-extrabold whitespace-nowrap tabular-nums">
                        {{
                            signedQuantity(
                                entry.kind,
                                entry.quantity,
                                entry.item.unit,
                            )
                        }}
                    </p>
                </div>
                <p class="mt-1 break-words">{{ entry.notes }}</p>
                <p
                    class="mt-1 flex flex-wrap gap-x-3 text-xs text-muted-foreground"
                >
                    <span>{{ formatDate(entry.date.slice(0, 10)) }}</span>
                    <span
                        >Saldo: tersedia
                        {{ formatNumber(entry.available_after) }} · rusak
                        {{ formatNumber(entry.damaged_after) }}</span
                    >
                    <span class="inline-flex items-center gap-1">
                        <UserRound class="size-3" aria-hidden="true" />
                        {{ entry.creator?.name ?? '—' }}
                    </span>
                </p>
            </div>
        </li>
    </ol>
</template>
