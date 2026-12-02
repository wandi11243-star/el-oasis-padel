<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Ellipsis, PlusSquare, Share } from '@lucide/vue';
import { onMounted, onUnmounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    detectInstallDevice,
    getInstallPrompt,
    isStandalone,
    takeInstallPrompt,
} from '@/lib/pwa';

defineProps<{
    appLabel: string;
    icon: string;
}>();

const device = ref<ReturnType<typeof detectInstallDevice>>();
const installed = ref(false);
const canPrompt = ref(false);

function updatePrompt() {
    canPrompt.value = !!getInstallPrompt();
}

function markInstalled() {
    installed.value = true;
    canPrompt.value = false;
}

onMounted(() => {
    device.value = detectInstallDevice(
        navigator.userAgent,
        navigator.platform,
        navigator.maxTouchPoints,
    );
    installed.value = isStandalone();
    updatePrompt();
    window.addEventListener('beforeinstallprompt', updatePrompt);
    window.addEventListener('appinstalled', markInstalled);
});

onUnmounted(() => {
    window.removeEventListener('beforeinstallprompt', updatePrompt);
    window.removeEventListener('appinstalled', markInstalled);
});

async function promptInstall() {
    const prompt = takeInstallPrompt();
    updatePrompt();
    await prompt?.prompt().catch(() => undefined);
}
</script>

<template>
    <Head :title="`Pasang ${appLabel}`" />
    <main
        class="mx-auto grid min-h-svh w-full max-w-lg content-center gap-6 px-5 py-8"
    >
        <header class="space-y-4">
            <img :src="icon" alt="" width="72" height="72" />
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">
                Pasang {{ appLabel }}
            </h1>
        </header>

        <section
            v-if="installed"
            class="space-y-3 rounded-xl border bg-card p-4"
        >
            <h2 class="font-semibold">Aplikasi sudah terpasang</h2>
        </section>

        <section
            v-else-if="device === 'ios-safari' || device === 'ios-other'"
            class="space-y-4 rounded-xl border bg-card p-4"
        >
            <h2 class="font-semibold">iPhone atau iPad</h2>
            <p v-if="device === 'ios-other'">
                Buka halaman ini di Safari untuk mengikuti langkah berikut.
            </p>
            <ol class="grid gap-3">
                <li class="flex items-center gap-3">
                    <Share
                        class="size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <span>Ketuk <strong>Bagikan</strong> di Safari.</span>
                </li>
                <li class="flex items-center gap-3">
                    <PlusSquare
                        class="size-5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <span
                        >Pilih <strong>Tambahkan ke Layar Utama</strong>.</span
                    >
                </li>
                <li class="pl-8">
                    Ketuk <strong>Tambah</strong>, lalu buka dari ikon di Layar
                    Utama.
                </li>
            </ol>
            <p class="text-sm text-muted-foreground">
                Notifikasi web di iPhone dan iPad memerlukan versi 16.4 atau
                lebih baru serta aplikasi yang dibuka dari Layar Utama.
            </p>
        </section>

        <section
            v-else-if="device"
            class="space-y-4 rounded-xl border bg-card p-4"
        >
            <h2 class="font-semibold">
                {{ device === 'android' ? 'Android' : 'Komputer' }}
            </h2>
            <Button v-if="canPrompt" class="min-h-11" @click="promptInstall"
                >Pasang aplikasi</Button
            >
            <p v-else class="flex items-start gap-3">
                <Ellipsis
                    class="mt-0.5 size-5 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <span v-if="device === 'android'"
                    >Di Chrome atau Samsung Internet, buka menu browser, lalu
                    pilih <strong>Instal aplikasi</strong> atau
                    <strong>Tambahkan ke layar utama</strong>.</span
                >
                <span v-else
                    >Di Chrome atau Edge, buka menu browser, lalu pilih opsi
                    <strong>Instal aplikasi</strong> jika tersedia.</span
                >
            </p>
        </section>

        <Button variant="outline" class="min-h-11 justify-self-start" as-child>
            <Link href="/">Buka {{ appLabel }}</Link>
        </Button>
    </main>
</template>
