import { describe, expect, it } from 'vite-plus/test';
import type { SchedulePhase } from '@/lib/schedule-live';
import { courtMoment, courtSpans, courtSummary } from './floor-state';
import type { ReservationRow } from './types';

const booking = (
    id: number,
    courtId: number,
    start: number,
    hours: number,
): ReservationRow =>
    ({
        id,
        court_id: courtId,
        start_hour: start,
        duration_hours: hours,
        customer_name: `Pemain ${id}`,
        payment_state: 'partial',
        remaining_amount: 50000,
    }) as ReservationRow;

const block = {
    id: 9,
    court_id: 1,
    date: '2026-11-26',
    start_hour: 8,
    end_hour: 10,
    reason: 'Kelas Academy',
};
const spans = courtSpans(
    1,
    [booking(2, 1, 18, 1), booking(1, 1, 14, 2), booking(3, 2, 14, 2)],
    [block, { ...block, id: 10, court_id: 2 }],
);
const phase = (key: SchedulePhase['key']) => () => ({ key }) as SchedulePhase;

describe('courtSpans', () => {
    it('hanya memuat lapangan itu, urut jam', () => {
        expect(spans.map((span) => [span.type, span.start, span.end])).toEqual([
            ['block', 8, 10],
            ['booking', 14, 16],
            ['booking', 18, 19],
        ]);
    });
});

describe('courtMoment', () => {
    it('booking memiliki jam mulai tetapi bukan jam selesai', () => {
        expect(courtMoment(spans, 14).kind).toBe('booked');
        expect(courtMoment(spans, 15.99).kind).toBe('booked');
        expect(courtMoment(spans, 16)).toMatchObject({
            kind: 'empty',
            next: { id: 2 },
        });
    });

    it('menandai blokir dan jam kosong tanpa booking berikutnya', () => {
        expect(courtMoment(spans, 9.5).kind).toBe('blocked');
        expect(courtMoment(spans, 20)).toEqual({ kind: 'empty', next: null });
    });

    it('sedang main hanya bila fase dari server berlangsung', () => {
        expect(courtMoment(spans, 14.5, phase('ongoing'))).toMatchObject({
            playing: true,
        });
        expect(courtMoment(spans, 15.9, phase('ending_soon'))).toMatchObject({
            playing: true,
        });
        expect(courtMoment(spans, 14.5, phase('scheduled'))).toMatchObject({
            playing: false,
        });
        // Jam pilihan sendiri tidak memakai fase.
        expect(courtMoment(spans, 14.5)).toMatchObject({ playing: false });
    });
});

describe('courtSummary', () => {
    it('merangkum keadaan untuk pembaca layar', () => {
        expect(courtSummary('Lapangan 1', courtMoment(spans, 14))).toBe(
            'Lapangan 1, dibooking, Pemain 1, 14:00–16:00, Sisa Rp 50.000',
        );
        expect(courtSummary('Lapangan 1', courtMoment(spans, 17))).toBe(
            'Lapangan 1, kosong, berikutnya 18:00 Pemain 2',
        );
        expect(courtSummary('Lapangan 1', courtMoment(spans, 8))).toBe(
            'Lapangan 1, diblokir: Kelas Academy',
        );
    });
});
