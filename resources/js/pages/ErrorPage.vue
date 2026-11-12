<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

/** Halaman error berbahasa Indonesia (403/404/500/503). */
const props = defineProps<{ status: number }>();

const content = computed(
    () =>
        ({
            403: {
                title: 'Akses ditolak',
                text: 'Peran Anda tidak punya izin untuk halaman ini. Hubungi Owner bila Anda membutuhkannya.',
            },
            404: {
                title: 'Halaman tidak ditemukan',
                text: 'Alamat yang Anda buka tidak ada atau sudah dipindahkan.',
            },
            503: {
                title: 'Sedang pemeliharaan',
                text: 'Sistem sedang diperbarui. Silakan coba lagi beberapa menit lagi.',
            },
        })[props.status] ?? {
            title: 'Terjadi kesalahan',
            text: 'Ada masalah di server. Coba muat ulang halaman; bila berulang, hubungi pengelola sistem.',
        },
);
</script>

<template>
    <Head :title="content.title" />

    <div
        class="flex min-h-svh flex-col items-center justify-center gap-6 bg-brand-dark-gradient p-6 text-center text-white"
    >
        <img
            src="/images/brand/el-oasis-logo-on-dark.webp"
            alt="El Oasis"
            width="720"
            height="131"
            class="h-auto w-56"
        />
        <p class="text-brand-gradient text-7xl font-extrabold">{{ status }}</p>
        <div class="max-w-md space-y-2">
            <h1 class="text-2xl font-bold">{{ content.title }}</h1>
            <p class="text-white/70">{{ content.text }}</p>
        </div>
        <Button as-child class="bg-brand-gradient">
            <Link :href="home()">Kembali ke beranda</Link>
        </Button>
    </div>
</template>
