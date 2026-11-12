<script setup lang="ts">
import { computed } from 'vue';
import { useEnums } from '@/composables/useEnums';
import { cn } from '@/lib/utils';
import type { BadgeColor, EnumKey } from '@/types';

/**
 * Badge status. Pakai `enumKey` + `value` (label & warna dari server),
 * atau `label` + `color` langsung.
 */
const props = defineProps<{
    enumKey?: EnumKey;
    value?: string | null;
    label?: string;
    color?: BadgeColor;
    class?: string;
}>();

const { find } = useEnums();

const option = computed(() =>
    props.enumKey ? find(props.enumKey, props.value) : undefined,
);

const text = computed(() => props.label ?? option.value?.label ?? props.value);
const tone = computed<BadgeColor>(
    () => props.color ?? option.value?.color ?? 'muted',
);

const toneClass: Record<BadgeColor, string> = {
    success: 'bg-success-soft text-success-strong',
    warning: 'bg-warning-soft text-warning-strong',
    danger: 'bg-danger-soft text-destructive',
    muted: 'bg-neutral-soft text-neutral-strong',
    info: 'bg-info-soft text-info',
};
</script>

<template>
    <span
        :class="
            cn(
                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold whitespace-nowrap',
                toneClass[tone],
                props.class,
            )
        "
    >
        {{ text }}
    </span>
</template>
