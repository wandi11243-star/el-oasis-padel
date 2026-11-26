<script setup lang="ts">
import { computed } from 'vue';
import { getInitials } from '@/composables/useInitials';
import { avatarTone } from '@/lib/avatar-tone';

/** Lingkaran inisial; warnanya tetap untuk nama yang sama. Hanya hiasan. */
const props = withDefaults(
    defineProps<{ name: string; size?: 'md' | 'lg' }>(),
    { size: 'md' },
);

const tone = computed(() => avatarTone(props.name));
</script>

<template>
    <span
        class="grid shrink-0 place-items-center rounded-full font-bold"
        :class="[tone, size === 'lg' ? 'size-16 text-xl' : 'size-11 text-sm']"
        aria-hidden="true"
        >{{ getInitials(name) }}</span
    >
</template>
