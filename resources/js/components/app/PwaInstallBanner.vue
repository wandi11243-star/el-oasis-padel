<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { onMounted, onUnmounted, ref } from 'vue';
import { detectInstallDevice, isStandalone } from '@/lib/pwa';
import { install } from '@/routes';

const page = usePage();
const visible = ref(false);
const storageKey = 'el-oasis-install-banner-seen';

function hide() {
    visible.value = false;
}

onMounted(() => {
    const pwa = page.props.pwa;
    if (!pwa || !['academy', 'hris'].includes(pwa.id) || isStandalone()) return;

    const device = detectInstallDevice(
        navigator.userAgent,
        navigator.platform,
        navigator.maxTouchPoints,
    );
    if (device === 'desktop') return;

    try {
        if (localStorage.getItem(storageKey)) return;
        localStorage.setItem(storageKey, '1');
    } catch {
        return;
    }

    visible.value = true;
    window.addEventListener('appinstalled', hide);
});

onUnmounted(() => window.removeEventListener('appinstalled', hide));
</script>

<template>
    <aside
        v-if="visible && page.props.pwa"
        class="flex items-center gap-2 rounded-lg border bg-card px-3 py-1 text-sm"
    >
        <Link
            :href="install()"
            class="flex min-h-11 flex-1 items-center font-medium text-primary underline-offset-4 hover:underline"
        >
            Pasang {{ page.props.pwa.label }} di HP Anda
        </Link>
        <button
            type="button"
            class="grid size-11 shrink-0 place-items-center rounded-md hover:bg-muted"
            aria-label="Tutup ajakan pemasangan"
            @click="hide"
        >
            <X class="size-4" aria-hidden="true" />
        </button>
    </aside>
</template>
