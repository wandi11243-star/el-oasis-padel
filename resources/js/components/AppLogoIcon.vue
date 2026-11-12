<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<!-- Ikon resmi El Oasis (Visual Asset-07), 128px WebP ~5 KB. -->
<template>
    <picture>
        <source srcset="/images/brand/el-oasis-icon.webp" type="image/webp" />
        <img
            src="/images/brand/el-oasis-icon.png"
            alt=""
            width="128"
            height="128"
            :class="className"
            v-bind="$attrs"
            decoding="async"
        />
    </picture>
</template>
