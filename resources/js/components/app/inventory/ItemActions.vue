<script setup lang="ts">
import { ArrowLeftRight, History, Pencil } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { InventoryItem } from './types';

/** Tombol aksi satu barang, sama di kartu dan tabel. */
defineProps<{
    item: InventoryItem;
    canMove: boolean;
    canManage: boolean;
}>();
const emit = defineEmits<{
    move: [item: InventoryItem];
    edit: [item: InventoryItem];
    history: [item: InventoryItem];
}>();
</script>

<template>
    <div class="flex flex-wrap gap-1.5">
        <Button
            v-if="canMove && item.is_active"
            type="button"
            variant="outline"
            size="sm"
            :aria-label="`Catat stok ${item.name}`"
            @click="emit('move', item)"
            ><ArrowLeftRight /> Catat stok</Button
        >
        <Button
            v-if="canManage"
            type="button"
            variant="outline"
            size="sm"
            :aria-label="`Ubah ${item.name}`"
            @click="emit('edit', item)"
            ><Pencil /> Ubah</Button
        >
        <Button
            type="button"
            variant="outline"
            size="sm"
            :aria-label="`Riwayat ${item.name}`"
            @click="emit('history', item)"
            ><History /> Riwayat</Button
        >
    </div>
</template>
