/**
 * Lokasi untuk absen (docs/25 §2): pantau GPS maks 15 detik, simpan
 * akurasi terbaik, berhenti lebih awal bila akurasi ≤ 20 m.
 */
export type Fix = { lat: number; lng: number; accuracy: number };

export class LocationError extends Error {
    constructor(
        message: string,
        public readonly kind: 'denied' | 'unavailable' | 'unsupported',
    ) {
        super(message);
    }
}

export function bestFix(
    onUpdate: (fix: Fix) => void = () => {},
    { maxMs = 15000, goodEnough = 20 } = {},
): Promise<Fix> {
    if (typeof navigator === 'undefined' || !('geolocation' in navigator)) {
        return Promise.reject(
            new LocationError(
                'Browser ini tidak mendukung lokasi.',
                'unsupported',
            ),
        );
    }

    return new Promise((resolve, reject) => {
        let best: Fix | null = null;
        let id = 0;
        const finish = (): void => {
            navigator.geolocation.clearWatch(id);
            clearTimeout(timer);

            if (best) {
                resolve(best);
            } else {
                reject(
                    new LocationError(
                        'Lokasi tidak didapat. Nyalakan GPS lalu coba di dekat pintu atau di luar ruangan.',
                        'unavailable',
                    ),
                );
            }
        };
        const timer = setTimeout(finish, maxMs);
        id = navigator.geolocation.watchPosition(
            (pos) => {
                const fix = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                };

                if (!best || fix.accuracy < best.accuracy) {
                    best = fix;
                    onUpdate(fix);
                }

                if (fix.accuracy <= goodEnough) {
                    finish();
                }
            },
            (err) => {
                if (err.code === err.PERMISSION_DENIED) {
                    navigator.geolocation.clearWatch(id);
                    clearTimeout(timer);
                    reject(
                        new LocationError(
                            'Izin lokasi ditolak. Izinkan lokasi untuk situs ini di pengaturan browser.',
                            'denied',
                        ),
                    );
                }
            },
            { enableHighAccuracy: true, maximumAge: 0, timeout: maxMs },
        );
    });
}

/** Jarak dua titik dalam meter (haversine), hanya untuk tampilan. */
export function distanceMeters(
    a: { lat: number; lng: number },
    b: { lat: number; lng: number },
): number {
    const r = 6371000;
    const rad = (d: number): number => (d * Math.PI) / 180;
    const dLat = rad(b.lat - a.lat);
    const dLng = rad(b.lng - a.lng);
    const h =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;

    return 2 * r * Math.asin(Math.min(1, Math.sqrt(h)));
}
