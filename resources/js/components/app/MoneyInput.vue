<script setup lang="ts">
import { computed } from 'vue';
import { Input } from '@/components/ui/input';
import { formatNumber } from '@/lib/format';

/**
 * Input Rupiah dengan pemisah ribuan. Nilai model selalu integer (atau null).
 */
const model = defineModel<number | null>({ default: null });

defineProps<{
    id?: string;
    name?: string;
    placeholder?: string;
    disabled?: boolean;
}>();

const display = computed(() =>
    model.value === null || model.value === undefined
        ? ''
        : formatNumber(model.value),
);

function onInput(event: Event): void {
    const raw = (event.target as HTMLInputElement).value.replace(/\D/g, '');
    model.value = raw === '' ? null : Number.parseInt(raw, 10);
}
</script>

<template>
    <div class="relative">
        <span
            class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-muted-foreground"
            >Rp</span
        >
        <Input
            :id="id"
            :name="name"
            type="text"
            inputmode="numeric"
            class="pl-9 text-right tabular-nums"
            :placeholder="placeholder ?? '0'"
            :disabled="disabled"
            :model-value="display"
            @input="onInput"
        />
    </div>
</template>
