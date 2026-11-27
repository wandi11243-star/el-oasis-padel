/**
 * Mesin wajah di HP (docs/25 §3 opsi A): YuNet + SFace int8 di
 * onnxruntime-web WASM. Hanya dimuat di halaman HRIS (import dinamis),
 * model disimpan di Cache API sehingga diunduh sekali per HP.
 */
import { arahWajah, type ArahPose } from './arah';
import { DESCRIPTOR_DIM, FACE_MODEL } from './matematika';
import { DETEKSI_LEBAR, deteksiWajah, type PelariSesi } from './pipeline';
import { resizeBilinear, toRgbNchw, type RgbImage } from './piksel';
import { estimateSimilarity, l2Normalize, warpCrop } from './sface';
import { YUNET_INPUT } from './yunet';

export { FACE_MODEL };
export type { ArahPose };

const BASE = '/hris-assets/';
const CACHE = 'hris-models-v1';
const MODELS = {
    yunet: `${BASE}models/face_detection_yunet_2026may.onnx`,
    sface: `${BASE}models/face_recognition_sface_2021dec_int8.onnx`,
};

type Ort = typeof import('onnxruntime-web/wasm');
type Session = import('onnxruntime-web/wasm').InferenceSession;

export class FaceError extends Error {
    constructor(
        message: string,
        public readonly kind: 'no-face' | 'many-faces' | 'model' = 'no-face',
    ) {
        super(message);
    }
}

export type FaceResult = {
    descriptor: number[];
    arah: ArahPose;
    score: number;
};

export type FaceEngine = {
    embed(video: HTMLVideoElement): Promise<FaceResult>;
};

async function download(
    url: string,
    onBytes: (n: number) => void,
): Promise<ArrayBuffer> {
    const cache =
        typeof caches !== 'undefined'
            ? await caches.open(CACHE).catch(() => null)
            : null;
    const hit = await cache?.match(url);

    if (hit) {
        const buf = await hit.arrayBuffer();
        onBytes(buf.byteLength);

        return buf;
    }

    const res = await fetch(url);

    if (!res.ok) {
        throw new FaceError(
            `Model gagal diunduh (HTTP ${res.status}).`,
            'model',
        );
    }

    const buf = await res.arrayBuffer();
    onBytes(buf.byteLength);
    await cache?.put(
        url,
        new Response(buf.slice(0), {
            headers: { 'Content-Type': 'application/octet-stream' },
        }),
    );

    return buf;
}

let engine: Promise<FaceEngine> | null = null;

/** Muat sekali per halaman; `onProgress` menerima 0..1. */
export function loadFaceEngine(
    onProgress: (ratio: number) => void = () => {},
): Promise<FaceEngine> {
    engine ??= create(onProgress).catch((e: unknown) => {
        engine = null;

        throw e instanceof FaceError
            ? e
            : new FaceError(
                  'Model wajah gagal dimuat. Periksa koneksi lalu coba lagi.',
                  'model',
              );
    });

    return engine;
}

async function create(
    onProgress: (ratio: number) => void,
): Promise<FaceEngine> {
    const ort: Ort = await import('onnxruntime-web/wasm');
    ort.env.wasm.wasmPaths = `${BASE}ort/`;
    ort.env.wasm.numThreads = 1;
    ort.env.logLevel = 'error'; // peringatan bawaan model tidak perlu di konsol // tanpa COOP/COEP; aman di iPhone

    const total = 230_000 + 9_900_000;
    let got = 0;
    const tick = (n: number): void => {
        got += n;
        onProgress(Math.min(0.95, got / total));
    };
    const [y, s] = await Promise.all([
        download(MODELS.yunet, tick),
        download(MODELS.sface, tick),
    ]);
    const yunet: Session = await ort.InferenceSession.create(y, {
        executionProviders: ['wasm'],
        logSeverityLevel: 3,
    });
    const sface: Session = await ort.InferenceSession.create(s, {
        executionProviders: ['wasm'],
        logSeverityLevel: 3,
    });
    onProgress(1);

    const runner: PelariSesi = {
        async yunet(bgr) {
            const out = await yunet.run({
                [yunet.inputNames[0]!]: new ort.Tensor('float32', bgr, [
                    1,
                    3,
                    YUNET_INPUT,
                    YUNET_INPUT,
                ]),
            });
            const nama = yunet.outputNames.slice();

            return {
                nama,
                nilai: nama.map((n) => out[n]!.data as Float32Array),
                dims: nama.map((n) => out[n]!.dims.slice()),
            };
        },
        async sface(rgb) {
            const out = await sface.run({
                [sface.inputNames[0]!]: new ort.Tensor(
                    'float32',
                    rgb,
                    [1, 3, 112, 112],
                ),
            });

            return out[sface.outputNames[0]!]!.data as Float32Array;
        },
    };

    return {
        async embed(video) {
            const foto = pixels(video);
            const faces = await deteksiWajah(
                resizeBilinear(foto, YUNET_INPUT, YUNET_INPUT),
                runner,
            );

            if (faces.length === 0) {
                throw new FaceError(
                    'Wajah tidak terlihat. Hadap kamera di tempat terang.',
                    'no-face',
                );
            }

            if (faces.length > 1) {
                throw new FaceError(
                    'Terlihat lebih dari satu wajah. Pastikan hanya Anda di kamera.',
                    'many-faces',
                );
            }

            const face = faces[0]!;
            const l = face.landmarks;
            const src: [number, number][] = [0, 2, 4, 6, 8].map((k) => [
                (l[k]! * foto.width) / YUNET_INPUT,
                (l[k + 1]! * foto.height) / YUNET_INPUT,
            ]);
            const crop = warpCrop(foto, estimateSimilarity(src));
            const descriptor = l2Normalize(
                Array.from(await runner.sface(toRgbNchw(crop))),
            );

            if (descriptor.length !== DESCRIPTOR_DIM) {
                throw new FaceError('Model wajah tidak sesuai.', 'model');
            }

            return {
                descriptor,
                arah: arahWajah(face.landmarks),
                score: face.score,
            };
        },
    };
}

function pixels(video: HTMLVideoElement): RgbImage {
    const width = Math.min(DETEKSI_LEBAR, video.videoWidth);
    const height = Math.round((video.videoHeight * width) / video.videoWidth);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d', { willReadFrequently: true })!;
    ctx.drawImage(video, 0, 0, width, height);
    const px = ctx.getImageData(0, 0, width, height).data;
    const rgb = new Float32Array(width * height * 3);

    for (let i = 0, j = 0; i < px.length; i += 4, j += 3) {
        rgb[j] = px[i]!;
        rgb[j + 1] = px[i + 1]!;
        rgb[j + 2] = px[i + 2]!;
    }

    return { width, height, rgb };
}

/** Foto JPEG dari kamera, lebar maks `maxWidth`, tanpa EXIF (canvas). */
export function snapshot(
    video: HTMLVideoElement,
    maxWidth = 720,
    quality = 0.7,
): Promise<Blob> {
    const width = Math.min(maxWidth, video.videoWidth);
    const height = Math.round((video.videoHeight * width) / video.videoWidth);
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    canvas.getContext('2d')!.drawImage(video, 0, 0, width, height);

    return new Promise((resolve, reject) =>
        canvas.toBlob(
            (b) => (b ? resolve(b) : reject(new Error('Foto gagal dibuat.'))),
            'image/jpeg',
            quality,
        ),
    );
}
