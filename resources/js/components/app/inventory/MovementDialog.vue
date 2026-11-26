<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { movement } from '@/routes/inventory';
import { movementLook } from './stock-look';
import type { InventoryItem } from './types';

/** Catat pergerakan stok. `target` berisi barang dan jenis awalnya. */
const props = defineProps<{
    target: { item: InventoryItem; kind: string } | null;
    kinds: Record<string, string>;
    today: string;
}>();
const emit = defineEmits<{ close: [] }>();

const stock = useForm({
    kind: 'received',
    quantity: 1,
    date: props.today,
    notes: '',
});

watch(
    () => props.target,
    (target) => {
        if (!target) return;

        stock.reset();
        stock.clearErrors();
        stock.kind = target.kind;
        stock.date = props.today;
    },
);

function save(): void {
    if (!props.target) return;

    stock.post(movement(props.target.item.id).url, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <Dialog
        :open="!!target"
        @update:open="
            (value) => {
                if (!value) emit('close');
            }
        "
    >
        <DialogContent class="max-h-[90dvh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>Catat stok · {{ target?.item.name }}</DialogTitle>
                <DialogDescription>
                    Tersedia {{ target?.item.available_quantity }} · Rusak
                    {{ target?.item.damaged_quantity }} {{ target?.item.unit }}
                </DialogDescription>
            </DialogHeader>
            <form class="grid gap-4" @submit.prevent="save">
                <fieldset class="grid gap-1.5">
                    <legend class="mb-1.5 text-sm font-medium">
                        Jenis pergerakan
                    </legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <Button
                            v-for="(label, key) in kinds"
                            :key="key"
                            type="button"
                            :variant="
                                stock.kind === key ? 'default' : 'outline'
                            "
                            class="h-auto min-h-11 justify-start py-2 text-left whitespace-normal"
                            :aria-pressed="stock.kind === key"
                            @click="stock.kind = String(key)"
                        >
                            <component
                                :is="movementLook(String(key)).icon"
                                aria-hidden="true"
                            />
                            {{ label }}
                        </Button>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ movementLook(stock.kind).hint }}
                    </p>
                    <InputError :message="stock.errors.kind" />
                </fieldset>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-1.5">
                        <Label for="stock-qty"
                            >Jumlah ({{ target?.item.unit }})</Label
                        >
                        <Input
                            id="stock-qty"
                            v-model.number="stock.quantity"
                            type="number"
                            min="1"
                            max="1000000"
                            required
                        />
                        <InputError :message="stock.errors.quantity" />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="stock-date">Tanggal</Label>
                        <Input
                            id="stock-date"
                            v-model="stock.date"
                            type="date"
                            :max="today"
                            required
                        />
                        <InputError :message="stock.errors.date" />
                    </div>
                </div>
                <div class="grid gap-1.5">
                    <Label for="stock-notes">Keterangan</Label>
                    <Textarea
                        id="stock-notes"
                        v-model="stock.notes"
                        placeholder="Contoh: Stok awal / bola habis dipakai / raket retak"
                        required
                    />
                    <InputError :message="stock.errors.notes" />
                </div>
                <Button :disabled="stock.processing" class="bg-brand-gradient"
                    >Catat pergerakan</Button
                >
            </form>
        </DialogContent>
    </Dialog>
</template>
