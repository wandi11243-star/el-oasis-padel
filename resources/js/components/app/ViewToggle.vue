<script setup lang="ts" generic="T extends string">
import type { Component } from 'vue';
import { Button } from '@/components/ui/button';

/** Pilihan di dalam satu kotak: tampilan, kategori, atau tab di satu halaman. */
defineProps<{
    modelValue: T;
    options: { value: T; label: string; icon?: Component }[];
    label: string;
    disabled?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: T] }>();
</script>

<template>
    <div
        role="group"
        :aria-label="label"
        class="flex w-fit max-w-full flex-wrap gap-1 rounded-lg border bg-card p-1"
    >
        <Button
            v-for="option in options"
            :key="option.value"
            type="button"
            size="sm"
            :variant="modelValue === option.value ? 'default' : 'ghost'"
            :aria-pressed="modelValue === option.value"
            :disabled="disabled"
            @click="emit('update:modelValue', option.value)"
        >
            <component
                :is="option.icon"
                v-if="option.icon"
                aria-hidden="true"
            />
            {{ option.label }}
        </Button>
    </div>
</template>
