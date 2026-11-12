import { describe, expect, it } from 'vitest';
import { countdown, phaseAt } from './schedule-live';
import type { ScheduleTiming } from './schedule-live';

const timing: ScheduleTiming = {
    starts_at: 2000,
    ends_at: 4000,
    phases: [
        {
            key: 'scheduled',
            label: 'Terjadwal',
            from: null,
            until: 1000,
            countdown_to: 2000,
            countdown_label: 'Mulai dalam',
            contact: null,
        },
        {
            key: 'starting_soon',
            label: 'Segera mulai',
            from: 1000,
            until: 2000,
            countdown_to: 2000,
            countdown_label: 'Mulai dalam',
            contact: null,
        },
        {
            key: 'ongoing',
            label: 'Berlangsung',
            from: 2000,
            until: 3000,
            countdown_to: 4000,
            countdown_label: 'Sisa waktu',
            contact: null,
        },
        {
            key: 'ending_soon',
            label: 'Segera selesai',
            from: 3000,
            until: 4000,
            countdown_to: 4000,
            countdown_label: 'Sisa waktu',
            contact: null,
        },
        {
            key: 'finished',
            label: 'Selesai',
            from: 4000,
            until: null,
            countdown_to: null,
            countdown_label: null,
            contact: null,
        },
    ],
};
describe('server supplied schedule intervals', () => {
    it.each([
        [999, 'scheduled'],
        [1000, 'starting_soon'],
        [1999, 'starting_soon'],
        [2000, 'ongoing'],
        [2999, 'ongoing'],
        [3000, 'ending_soon'],
        [4000, 'finished'],
    ])('selects the phase at %s', (now, expected) => {
        expect(phaseAt(timing, Number(now))?.key).toBe(expected);
    });
    it('handles removed bookings without inventing a status', () => {
        expect(phaseAt(undefined, 0)).toBeUndefined();
    });
    it('formats a ticking countdown without negative values', () => {
        expect(countdown(900000, 1000)).toBe('14:59');
        expect(countdown(3600000, 0)).toBe('1:00:00');
        expect(countdown(0, 1)).toBe('00:00');
    });
});
