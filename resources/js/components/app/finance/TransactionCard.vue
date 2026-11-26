<script setup lang="ts">
import { Pencil, Trash2 } from '@lucide/vue';
import IconBadge from '@/components/app/IconBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatRupiah } from '@/lib/format';
import { categoryIcon } from './finance-look';
import SourceTag from './SourceTag.vue';
import type { TransactionRow } from './types';

/** Satu transaksi sebagai kartu (layar sempit). */
defineProps<{ transaction: TransactionRow }>();
const emit = defineEmits<{
    edit: [transaction: TransactionRow];
    delete: [transaction: TransactionRow];
}>();
</script>

<template>
    <article
        class="flex h-full flex-col gap-2 rounded-xl border bg-card p-3 shadow-sm"
        data-test="transaction-card"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <IconBadge
                :icon="categoryIcon(transaction.category_slug)"
                tone="info"
                >{{ transaction.category }}</IconBadge
            >
            <span class="text-xs text-muted-foreground">{{
                formatDate(transaction.date)
            }}</span>
        </div>
        <p class="text-lg font-extrabold tabular-nums">
            {{ formatRupiah(transaction.amount) }}
        </p>
        <p v-if="transaction.description !== '-'" class="text-sm break-words">
            {{ transaction.description }}
        </p>
        <div v-if="transaction.source" class="mt-auto">
            <SourceTag :source="transaction.source" />
        </div>
        <div
            v-if="transaction.can_edit"
            class="mt-auto flex gap-2 border-t pt-2"
        >
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="min-h-10 flex-1"
                :aria-label="`Ubah ${transaction.category} ${formatRupiah(transaction.amount)}`"
                @click="emit('edit', transaction)"
                ><Pencil /> Ubah</Button
            >
            <Button
                type="button"
                variant="outline"
                size="sm"
                class="min-h-10 flex-1 text-destructive"
                :aria-label="`Hapus ${transaction.category} ${formatRupiah(transaction.amount)}`"
                @click="emit('delete', transaction)"
                ><Trash2 /> Hapus</Button
            >
        </div>
    </article>
</template>
