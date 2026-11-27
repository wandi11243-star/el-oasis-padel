// Minimal image helpers (pure, unit-tested). Pixels are RGB float triples;
// JPEG decode gives RGBA bytes which are converted once and reused by both
// the YuNet input (BGR NCHW) and the SFace alignment source (RGB).

export interface RgbImage {
    width: number;
    height: number;
    /** Row-major RGB triples, 0..255. */
    rgb: Float32Array;
}

/** Bilinear resize of an RGB image to exactly (dstW, dstH). */
export function resizeBilinear(
    src: RgbImage,
    dstW: number,
    dstH: number,
): RgbImage {
    const dst = new Float32Array(dstW * dstH * 3);
    const sx = src.width / dstW;
    const sy = src.height / dstH;
    for (let y = 0; y < dstH; y++) {
        const gy = (y + 0.5) * sy - 0.5;
        const y0 = Math.max(0, Math.floor(gy));
        const y1 = Math.min(src.height - 1, y0 + 1);
        const fy = Math.min(1, Math.max(0, gy - y0));
        for (let x = 0; x < dstW; x++) {
            const gx = (x + 0.5) * sx - 0.5;
            const x0 = Math.max(0, Math.floor(gx));
            const x1 = Math.min(src.width - 1, x0 + 1);
            const fx = Math.min(1, Math.max(0, gx - x0));
            for (let c = 0; c < 3; c++) {
                const p00 = src.rgb[(y0 * src.width + x0) * 3 + c] ?? 0;
                const p10 = src.rgb[(y0 * src.width + x1) * 3 + c] ?? 0;
                const p01 = src.rgb[(y1 * src.width + x0) * 3 + c] ?? 0;
                const p11 = src.rgb[(y1 * src.width + x1) * 3 + c] ?? 0;
                dst[(y * dstW + x) * 3 + c] =
                    p00 * (1 - fx) * (1 - fy) +
                    p10 * fx * (1 - fy) +
                    p01 * (1 - fx) * fy +
                    p11 * fx * fy;
            }
        }
    }
    return { width: dstW, height: dstH, rgb: dst };
}

/** Pack RGB pixels as BGR float NCHW (YuNet input: BGR, 0..255, no mean). */
export function toBgrNchw(img: RgbImage): Float32Array {
    const n = img.width * img.height;
    const out = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) {
        out[i] = img.rgb[i * 3 + 2] ?? 0;
        out[n + i] = img.rgb[i * 3 + 1] ?? 0;
        out[2 * n + i] = img.rgb[i * 3] ?? 0;
    }
    return out;
}

/** Pack an aligned 112x112 RGB crop as RGB float NCHW (SFace input). */
export function toRgbNchw(img: RgbImage): Float32Array {
    const n = img.width * img.height;
    const out = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) {
        out[i] = img.rgb[i * 3] ?? 0;
        out[n + i] = img.rgb[i * 3 + 1] ?? 0;
        out[2 * n + i] = img.rgb[i * 3 + 2] ?? 0;
    }
    return out;
}
