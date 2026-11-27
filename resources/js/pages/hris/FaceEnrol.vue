<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Camera,
    CircleCheck,
    LoaderCircle,
    RotateCcw,
} from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import type { ArahPose, FaceEngine } from '@/lib/face/runtime';
import { home } from '@/routes/hris';
import { store } from '@/routes/hris/face';

/**
 * Daftar wajah (docs/25 §5.1, BR-122): persetujuan, lalu tiga foto
 * lurus → toleh kiri → toleh kanan. Sidik dihitung di HP; server
 * mencocokkan ketiganya dan menolak wajah karyawan lain.
 */
defineProps<{ employeeName: string }>();

type Step = 'consent' | 'loading' | 'camera' | 'review';
const POSES: { pose: ArahPose; title: string; hint: string }[] = [
    {
        pose: 'lurus',
        title: 'Hadap lurus',
        hint: 'Lihat ke kamera, wajah di tengah.',
    },
    {
        pose: 'kiri',
        title: 'Toleh sedikit ke kiri',
        hint: 'Putar kepala sedikit ke kiri Anda.',
    },
    {
        pose: 'kanan',
        title: 'Toleh sedikit ke kanan',
        hint: 'Putar kepala sedikit ke kanan Anda.',
    },
];

const step = ref<Step>('consent');
const consent = ref(false);
const progress = ref(0);
const error = ref('');
const overlayHint = ref(false);
const busy = ref(false);
const video = ref<HTMLVideoElement | null>(null);
const captures = ref<
    { descriptor: number[]; preview: string; blob: Blob | null }[]
>([]);
const serverErrors = ref<Record<string, string>>({});
let stream: MediaStream | null = null;
let engine: FaceEngine | null = null;

const current = computed(() => POSES[captures.value.length]);

async function start(): Promise<void> {
    error.value = '';
    step.value = 'loading';

    try {
        const { loadFaceEngine } = await import('@/lib/face/runtime');
        engine = await loadFaceEngine((r) => (progress.value = r));
    } catch (e) {
        error.value = (e as Error).message || 'Model wajah gagal dimuat.';
        step.value = 'consent';

        return;
    }

    await openCamera();
}

async function openCamera(): Promise<void> {
    error.value = '';
    overlayHint.value = false;

    try {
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
    } catch (e) {
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        const name = (e as Error).name;
        error.value =
            name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan kamera untuk situs ini di pengaturan browser, lalu coba lagi.'
                : 'Kamera tidak bisa dibuka. Tutup aplikasi lain yang memakai kamera, lalu coba lagi.';
        overlayHint.value = /android/i.test(navigator.userAgent);
        step.value = 'consent';
    }
}

async function capture(): Promise<void> {
    if (!engine || !video.value || !current.value || busy.value) {
        return;
    }

    busy.value = true;
    error.value = '';

    try {
        const result = await engine.embed(video.value);
        const want = current.value.pose;

        if (result.arah !== want) {
            error.value =
                want === 'lurus'
                    ? 'Wajah belum lurus. Lihat langsung ke kamera.'
                    : `Belum terbaca menoleh ke ${want}. ${current.value.hint}`;

            return;
        }

        const { snapshot } = await import('@/lib/face/runtime');
        const blob = await snapshot(video.value, want === 'lurus' ? 720 : 320);
        captures.value.push({
            descriptor: result.descriptor,
            preview: URL.createObjectURL(blob),
            blob: want === 'lurus' ? blob : null,
        });

        if (captures.value.length === POSES.length) {
            stopCamera();
            step.value = 'review';
        }
    } catch (e) {
        error.value = (e as Error).message;
    } finally {
        busy.value = false;
    }
}

function retake(): void {
    for (const c of captures.value) {
        URL.revokeObjectURL(c.preview);
    }

    captures.value = [];
    serverErrors.value = {};
    void openCamera();
}

function submit(): void {
    const photo = captures.value[0]?.blob;

    if (!photo || busy.value) {
        return;
    }

    busy.value = true;
    router.post(
        store().url,
        {
            consent: consent.value ? 1 : 0,
            descriptors: JSON.stringify(
                captures.value.map((c) => c.descriptor),
            ),
            poses: POSES.map((p) => p.pose),
            photo: new File([photo], 'wajah.jpg', { type: 'image/jpeg' }),
        },
        {
            forceFormData: true,
            onError: (e) => (serverErrors.value = e),
            onFinish: () => (busy.value = false),
        },
    );
}

function stopCamera(): void {
    stream?.getTracks().forEach((t) => t.stop());
    stream = null;
}

onBeforeUnmount(() => {
    stopCamera();

    for (const c of captures.value) {
        URL.revokeObjectURL(c.preview);
    }
});
</script>

<template>
    <Head title="Daftar wajah" />

    <div class="grid gap-4">
        <Link
            :href="home().url"
            class="flex items-center gap-1 text-sm text-muted-foreground"
            ><ArrowLeft class="size-4" /> Kembali</Link
        >
        <h1 class="text-2xl font-extrabold">Daftar wajah</h1>

        <!-- Persetujuan -->
        <section
            v-if="step === 'consent'"
            class="grid gap-4 rounded-2xl bg-card p-5 shadow-sm"
        >
            <p class="text-sm">
                Kami akan mengambil <b>tiga foto wajah</b> Anda ({{
                    employeeName
                }}): lurus, toleh kiri, dan toleh kanan.
            </p>
            <ul class="list-disc space-y-1 pl-5 text-sm text-muted-foreground">
                <li>
                    Foto wajah dan sidik wajah (angka dari foto) disimpan untuk
                    mencocokkan absen Anda.
                </li>
                <li>
                    Hanya admin El Oasis yang berwenang yang bisa melihat foto.
                    Data tidak dibagikan ke pihak lain.
                </li>
                <li>
                    Data dihapus bila admin mereset wajah atau akun Anda
                    dinonaktifkan.
                </li>
                <li>
                    Pertama kali, HP mengunduh model wajah ±10 MB. Sebaiknya
                    pakai Wi-Fi.
                </li>
            </ul>
            <label class="flex items-start gap-3 rounded-lg border p-3 text-sm">
                <input
                    v-model="consent"
                    type="checkbox"
                    class="mt-0.5 size-5"
                    data-test="consent"
                />
                Saya setuju foto dan data wajah saya disimpan untuk keperluan
                absensi El Oasis.
            </label>
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }}
            </p>
            <p
                v-if="overlayHint"
                class="rounded-lg bg-warning-soft p-3 text-sm text-warning-strong"
            >
                Di Android, izin kamera diblokir bila ada aplikasi lain yang
                tampil mengambang (balon chat, filter layar, perekam layar).
                Tutup balon atau overlay itu, lalu coba lagi.
            </p>
            <Button
                class="h-12 bg-brand-gradient text-base"
                :disabled="!consent"
                @click="start"
                ><Camera /> Mulai</Button
            >
        </section>

        <!-- Memuat model -->
        <section
            v-else-if="step === 'loading'"
            class="grid gap-3 rounded-2xl bg-card p-5 shadow-sm"
            aria-live="polite"
        >
            <p class="flex items-center gap-2 font-semibold">
                <LoaderCircle class="size-5 animate-spin" /> Menyiapkan pengenal
                wajah…
            </p>
            <div class="h-2 overflow-hidden rounded-full bg-muted">
                <div
                    class="h-full rounded-full bg-primary transition-[width]"
                    :style="{ width: `${Math.round(progress * 100)}%` }"
                />
            </div>
            <p class="text-xs text-muted-foreground">
                Hanya lama saat pertama kali di HP ini.
            </p>
        </section>

        <!-- Kamera -->
        <section v-else-if="step === 'camera'" class="grid gap-3">
            <div class="flex gap-2" aria-hidden="true">
                <span
                    v-for="(p, i) in POSES"
                    :key="p.pose"
                    class="h-1.5 flex-1 rounded-full"
                    :class="
                        i < captures.length
                            ? 'bg-success'
                            : i === captures.length
                              ? 'bg-primary'
                              : 'bg-muted'
                    "
                />
            </div>
            <div aria-live="polite">
                <p class="text-lg font-bold">
                    {{ captures.length + 1 }}/3 · {{ current?.title }}
                </p>
                <p class="text-sm text-muted-foreground">{{ current?.hint }}</p>
            </div>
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
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ error }}
            </p>
            <Button
                class="h-12 bg-brand-gradient text-base"
                :disabled="busy"
                @click="capture"
            >
                <LoaderCircle v-if="busy" class="animate-spin" /><Camera
                    v-else
                />
                {{ busy ? 'Memeriksa wajah…' : 'Ambil foto' }}
            </Button>
        </section>

        <!-- Tinjau dan kirim -->
        <section v-else class="grid gap-4 rounded-2xl bg-card p-5 shadow-sm">
            <p class="flex items-center gap-2 font-semibold">
                <CircleCheck class="size-5 text-success" /> Tiga foto siap
                dikirim
            </p>
            <div class="grid grid-cols-3 gap-2">
                <figure
                    v-for="(c, i) in captures"
                    :key="i"
                    class="grid gap-1 text-center"
                >
                    <img
                        :src="c.preview"
                        :alt="`Foto ${POSES[i]?.title}`"
                        class="aspect-[3/4] w-full -scale-x-100 rounded-lg bg-muted object-contain"
                    />
                    <figcaption class="text-xs text-muted-foreground">
                        {{ POSES[i]?.pose }}
                    </figcaption>
                </figure>
            </div>
            <InputError
                :message="
                    serverErrors.descriptors ??
                    serverErrors.photo ??
                    serverErrors.consent
                "
            />
            <Button
                class="h-12 bg-brand-gradient text-base"
                :disabled="busy"
                @click="submit"
            >
                <LoaderCircle v-if="busy" class="animate-spin" /> Simpan wajah
            </Button>
            <Button variant="outline" :disabled="busy" @click="retake"
                ><RotateCcw /> Ulangi foto</Button
            >
        </section>
    </div>
</template>
