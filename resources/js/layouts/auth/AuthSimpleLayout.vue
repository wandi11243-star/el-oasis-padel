<script setup lang="ts">
defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<!--
  Login & halaman auth: latar gelap gradien seperti prototype.
  Logo resmi (El Oasis Logo-04) varian latar gelap: ikon warna asli, teks
  diwarnai gradien brand terang agar terbaca. public/images/brand/el-oasis-logo-on-dark.webp
-->
<template>
    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-brand-dark-gradient p-6 md:p-10"
    >
        <div class="flex w-full max-w-sm flex-col items-center gap-3">
            <picture>
                <source
                    srcset="/images/brand/el-oasis-logo-on-dark.webp"
                    type="image/webp"
                />
                <img
                    src="/images/brand/el-oasis-logo-on-dark.png"
                    alt="El Oasis"
                    width="720"
                    height="131"
                    class="mx-auto h-auto w-full max-w-[320px] drop-shadow-[0_4px_18px_rgba(46,204,113,0.18)]"
                    fetchpriority="high"
                    decoding="async"
                />
            </picture>
            <p class="text-xs tracking-[0.3em] text-white/70">
                PADEL · SISTEM MANAJEMEN
            </p>
        </div>

        <div
            class="w-full max-w-sm rounded-2xl border border-white/15 bg-card p-6 shadow-2xl md:p-8"
        >
            <div class="mb-6 space-y-1 text-center">
                <h2 class="text-lg font-semibold">{{ title }}</h2>
                <p class="text-sm text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <slot />
        </div>

        <p class="text-center text-[11px] text-white/45">
            Akun dibuat oleh Owner. Lupa akses? Hubungi pengelola klub.
        </p>
    </div>
</template>
