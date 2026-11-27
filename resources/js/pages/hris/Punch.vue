<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Camera,
    LoaderCircle,
    MapPin,
    RotateCcw,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import type { FaceEngine } from '@/lib/face/runtime';
import { bestFix, type Fix } from '@/lib/location';
import { home } from '@/routes/hris';
import { store } from '@/routes/hris/punch';

/**
 * Absen masuk/pulang (docs/25 §5.2, BR-123): lokasi → kamera → kirim.
 * Server menghitung waktu, jarak, wajah, dan status; HP hanya mengirim data.
 */
const props = defineProps<{
    direction: 'in' | 'out';
    now: string;
    venueSet: boolean;
    radius: number;
}>();

const title = computed(() =>
    props.direction === 'in' ? 'Absen masuk' : 'Absen pulang',
);
type Step = 'locating' | 'loading' | 'camera' | 'sending' | 'reason';
const step = ref<Step>('locating');
const fix = ref<Fix | null>(null);
const locError = ref('');
const progress = ref(0);
const cameraReady = ref(false);
const error = ref('');
const overlayHint = ref(false);
const video = ref<HTMLVideoElement | null>(null);
const note = ref('');
const errors = ref<Record<string, string>>({});
let engine: FaceEngine | null = null;
let stream: MediaStream | null = null;
let pending: { descriptor: number[]; photo: Blob } | null = null;

// Jam server berjalan (selisih dihitung sekali; waktu absen tetap dari server).
const offset = new Date(props.now).getTime() - Date.now();
const clock = ref('');
let tick = 0;
const updateClock = (): void => {
    clock.value = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        timeZone: 'Asia/Jakarta',
    }).format(new Date(Date.now() + offset));
};

async function locate(): Promise<void> {
    step.value = 'locating';
    locError.value = '';
    fix.value = null;

    try {
        fix.value = await bestFix((f) => (fix.value = f));
    } catch (e) {
        // Absen tetap boleh dikirim; server mencatatnya sebagai di luar area.
        locError.value = (e as Error).message;
    }

    await prepareCamera();
}

async function prepareCamera(): Promise<void> {
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
    cameraReady.value = false;
    step.value = 'loading';
    error.value = '';

    try {
        const { loadFaceEngine } = await import('@/lib/face/runtime');
        engine = await loadFaceEngine((r) => (progress.value = r));
        stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'user',
                width: { ideal: 720 },
                height: { ideal: 1280 },
            },
            audio: false,
        });
        step.value = 'camera';
        await new Promise((r) => requestAnimationFrame(r));
        video.value!.srcObject = stream;
        await video.value!.play();
        cameraReady.value = true;
    } catch (e) {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        const name = (e as Error).name;
        error.value =
            name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu coba lagi.'
                : (e as Error).message || 'Kamera tidak bisa dibuka.';
        overlayHint.value =
            name === 'NotAllowedError' && /android/i.test(navigator.userAgent);
        step.value = 'camera';
    }
}

async function capture(): Promise<void> {
    if (!engine || !video.value || step.value === 'sending') {
        return;
    }

    step.value = 'sending';
    error.value = '';
    errors.value = {};
    note.value = '';

    try {
        const { descriptor } = await engine.embed(video.value);
        const { snapshot } = await import('@/lib/face/runtime');
        pending = { descriptor, photo: await snapshot(video.value, 320) };
        send();
    } catch (e) {
        error.value = (e as Error).message;
        step.value = 'camera';
    }
}

function send(): void {
    if (!pending) {
        return;
    }

    step.value = 'sending';
    router.post(
        store(props.direction).url,
        {
            lat: fix.value?.lat ?? null,
            lng: fix.value?.lng ?? null,
            accuracy: fix.value?.accuracy ?? null,
            descriptor: JSON.stringify(pending.descriptor),
            note: note.value || null,
            photo: new File([pending.photo], 'absen.jpg', {
                type: 'image/jpeg',
            }),
        },
        {
            forceFormData: true,
            onError: (e) => {
                errors.value = e;
                // Butuh alasan: foto dan lokasi dipakai ulang, karyawan cukup menulis alasan.
                if (!e.note) pending = null;
                step.value = e.note ? 'reason' : 'camera';
            },
        },
    );
}

onMounted(() => {
    updateClock();
    tick = window.setInterval(updateClock, 1000);
    void locate();
});

onBeforeUnmount(() => {
    clearInterval(tick);
    stream?.getTracks().forEach((t) => t.stop());
});

const accuracyText = computed(() =>
    fix.value ? `±${Math.round(fix.value.accuracy)} m` : '',
);
</script>

<template>
    <Head :title="title" />

    <div class="grid gap-4">
        <Link
            :href="home().url"
            class="flex items-center gap-1 text-sm text-muted-foreground"
            ><ArrowLeft class="size-4" /> Kembali</Link
        >
        <div class="flex items-end justify-between gap-3">
            <h1 class="text-2xl font-extrabold">{{ title }}</h1>
            <p class="text-2xl font-bold tabular-nums" aria-label="Jam server">
                {{ clock }}
            </p>
        </div>

        <section
            class="flex items-start gap-3 rounded-2xl bg-card p-4 shadow-sm"
            aria-live="polite"
        >
            <MapPin
                class="mt-0.5 size-5 shrink-0"
                :class="fix ? 'text-success' : 'text-muted-foreground'"
            />
            <div class="min-w-0 flex-1 text-sm">
                <p v-if="step === 'locating'" class="flex items-center gap-2">
                    <LoaderCircle class="size-4 animate-spin" /> Mencari
                    lokasi{{ fix ? ` (${accuracyText})` : '' }}…
                </p>
                <p v-else-if="fix">
                    Lokasi didapat, akurasi {{ accuracyText }}.
                </p>
                <p v-else class="text-destructive">{{ locError }}</p>
                <p v-if="!venueSet" class="text-xs text-muted-foreground">
                    Lokasi klub belum diatur admin; jarak tidak diperiksa.
                </p>
                <p v-else class="text-xs text-muted-foreground">
                    Batas {{ radius }} m dari klub. Di luar batas tetap tercatat
                    dan menunggu persetujuan.
                </p>
            </div>
            <Button
                v-if="step !== 'locating'"
                variant="ghost"
                size="icon-sm"
                aria-label="Cari lokasi lagi"
                @click="locate"
                ><RotateCcw
            /></Button>
        </section>

        <section
            v-if="step === 'loading'"
            class="grid gap-2 rounded-2xl bg-card p-4 shadow-sm"
            aria-live="polite"
        >
            <p class="flex items-center gap-2 text-sm font-semibold">
                <LoaderCircle class="size-4 animate-spin" /> Menyiapkan kamera
                dan pengenal wajah…
            </p>
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full bg-primary transition-[width]"
                    :style="{ width: `${Math.round(progress * 100)}%` }"
                />
            </div>
        </section>

        <div
            v-if="step === 'camera' || step === 'sending' || step === 'reason'"
            v-show="step !== 'reason'"
            class="grid gap-3"
        >
            <div
                class="relative mx-auto w-fit max-w-full overflow-hidden rounded-2xl bg-black"
            >
                <video
                    ref="video"
                    playsinline
                    muted
                    class="block max-h-[clamp(9rem,calc(100svh_-_19rem),30rem)] max-w-full -scale-x-100 object-contain"
                />
                <div
                    class="pointer-events-none absolute top-1/2 left-1/2 aspect-[3/4] h-[76%] max-w-[72%] -translate-x-1/2 -translate-y-1/2 rounded-[50%] border-2 border-white/90 shadow-[0_0_0_100vmax_#0005]"
                />
            </div>
            <p
                v-if="error || errors.punch || errors.photo"
                role="alert"
                class="text-sm text-destructive"
            >
                {{ error || errors.punch || errors.photo }}
            </p>
            <p
                v-if="overlayHint"
                class="rounded-lg bg-warning-soft p-3 text-sm text-warning-strong"
            >
                Di Android, izin kamera diblokir bila ada aplikasi lain yang
                tampil mengambang (balon chat, filter layar, perekam layar).
                Tutup lalu coba lagi.
            </p>
            <Button
                class="h-14 bg-brand-gradient text-lg"
                :disabled="step === 'sending'"
                @click="cameraReady ? capture() : prepareCamera()"
            >
                <LoaderCircle
                    v-if="step === 'sending'"
                    class="animate-spin"
                /><Camera v-else />
                {{
                    step === 'sending'
                        ? 'Mengirim…'
                        : cameraReady
                          ? title
                          : 'Buka kamera lagi'
                }}
            </Button>
        </div>

        <section
            v-if="step === 'reason'"
            class="grid gap-3 rounded-2xl bg-card p-4 shadow-sm"
        >
            <p class="text-sm font-semibold">{{ errors.note }}</p>
            <textarea
                v-model="note"
                rows="3"
                maxlength="500"
                class="rounded-lg border border-input bg-background p-3 text-sm"
                placeholder="mis. GPS di ruang ganti lemah, saya sudah di klub"
                aria-label="Alasan"
            />
            <InputError :message="errors.punch" />
            <Button
                class="h-12 bg-brand-gradient text-base"
                :disabled="!note.trim()"
                @click="send"
                >Kirim dengan alasan</Button
            >
        </section>
    </div>
</template>
