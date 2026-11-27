import { describe, expect, it } from 'vite-plus/test';
import { distanceMeters } from './location';

describe('distanceMeters', () => {
    it('titik yang sama berjarak 0', () => {
        expect(
            distanceMeters({ lat: 0.5, lng: 101.4 }, { lat: 0.5, lng: 101.4 }),
        ).toBe(0);
    });

    it('0,001° lintang ≈ 111 m', () => {
        const d = distanceMeters(
            { lat: 0.5, lng: 101.4 },
            { lat: 0.501, lng: 101.4 },
        );
        expect(d).toBeGreaterThan(110);
        expect(d).toBeLessThan(112);
    });
});
