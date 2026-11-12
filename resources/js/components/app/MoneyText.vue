<script setup lang="ts">
import { computed } from 'vue';
import { formatRupiah, formatRupiahShort } from '@/lib/format';

/** Tampilan Rupiah: penuh ("Rp 1.500.000") atau ringkas ("Rp 1,5 jt"). */
const props = defineProps<{
    value: number | null | undefined;
    short?: boolean;
}>();

const text = computed(() =>
    props.short ? formatRupiahShort(props.value) : formatRupiah(props.value),
);
const full = computed(() => formatRupiah(props.value));
</script>

<template>
    <span class="tabular-nums" :title="short ? full : undefined">{{
        text
    }}</span>
</template>
