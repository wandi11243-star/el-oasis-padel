<script setup lang="ts">
import { computed } from 'vue';
import { formatRupiah } from '@/lib/format';

/** Tampilan nominal Rupiah lengkap, tanpa singkatan. */
const props = defineProps<{
    value: number | null | undefined;
}>();

const text = computed(() => formatRupiah(props.value));
</script>

<template>
    <span class="tabular-nums">{{ text }}</span>
</template>
