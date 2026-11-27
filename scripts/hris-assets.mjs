#!/usr/bin/env node
// Siapkan public/hris-assets (docs/25 §3): WASM onnxruntime-web dari
// node_modules dan dua model wajah, diperiksa sha256. Berkas ini tidak
// masuk git dan tidak ikut rilis biasa (dipasang sekali per perubahan model).
//
// Pemakaian: npm run hris:assets [-- <folder-model>]
// Folder model bawaan: env HRIS_MODELS_DIR, atau ../HRIS Laksamana/apps/web/public/models.
import { createHash } from 'node:crypto';
import { copyFileSync, existsSync, mkdirSync, readFileSync } from 'node:fs';
import { join, resolve } from 'node:path';

const FILES = [
    {
        name: 'models/face_detection_yunet_2026may.onnx',
        sha256: 'ebafce4e3c118d6554634be5c27ab333b4c047a9a8c3faf1d7cf93101c22f0f0',
        from: 'models',
    },
    {
        name: 'models/face_recognition_sface_2021dec_int8.onnx',
        sha256: '2b0e941e6f16cc048c20aee0c8e31f569118f65d702914540f7bfdc14048d78a',
        from: 'models',
    },
    { name: 'ort/ort-wasm-simd-threaded.wasm', from: 'ort' },
    { name: 'ort/ort-wasm-simd-threaded.mjs', from: 'ort' },
];

const root = resolve(import.meta.dirname, '..');
const modelsDir = resolve(
    process.argv[2] ??
        process.env.HRIS_MODELS_DIR ??
        join(root, '..', 'HRIS Laksamana', 'apps', 'web', 'public', 'models'),
);
const ortDir = join(root, 'node_modules', 'onnxruntime-web', 'dist');
const out = join(root, 'public', 'hris-assets');
const sha = (p) => createHash('sha256').update(readFileSync(p)).digest('hex');

for (const f of FILES) {
    const base = f.name.split('/')[1];
    const src =
        f.from === 'models' ? join(modelsDir, base) : join(ortDir, base);
    if (!existsSync(src)) {
        console.error(`Tidak ditemukan: ${src}`);
        process.exit(1);
    }
    if (f.sha256 && sha(src) !== f.sha256) {
        console.error(`sha256 tidak cocok: ${src}`);
        process.exit(1);
    }
    const dest = join(out, f.name);
    mkdirSync(join(dest, '..'), { recursive: true });
    copyFileSync(src, dest);
    console.log(`ok ${f.name} ${sha(dest).slice(0, 16)}`);
}
