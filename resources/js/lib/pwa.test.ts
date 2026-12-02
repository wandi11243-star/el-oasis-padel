import { describe, expect, it } from 'vitest';
import { detectInstallDevice } from './pwa';

describe('detectInstallDevice', () => {
    it.each([
        [
            'Mozilla/5.0 (iPhone) Version/17.0 Mobile Safari/604.1',
            'iPhone',
            5,
            'ios-safari',
        ],
        [
            'Mozilla/5.0 (Macintosh) Version/17.0 Safari/605.1.15',
            'MacIntel',
            5,
            'ios-safari',
        ],
        [
            'Mozilla/5.0 (iPhone) CriOS/135 Mobile Safari/604.1',
            'iPhone',
            5,
            'ios-other',
        ],
        [
            'Mozilla/5.0 (Android) SamsungBrowser/25.0 Chrome/121 Mobile Safari/537.36',
            'Linux armv8l',
            5,
            'android',
        ],
        [
            'Mozilla/5.0 (Macintosh) Version/17.0 Safari/605.1.15',
            'MacIntel',
            0,
            'desktop',
        ],
    ])(
        'selects instructions for %s',
        (userAgent, platform, touches, expected) => {
            expect(detectInstallDevice(userAgent, platform, touches)).toBe(
                expected,
            );
        },
    );
});
