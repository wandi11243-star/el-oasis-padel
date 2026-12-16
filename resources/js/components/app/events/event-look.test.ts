import { describe, expect, it } from 'vite-plus/test';
import {
    eventCourts,
    eventDates,
    eventFee,
    eventHours,
    eventParticipants,
    eventsOn,
    eventTypesFor,
    showsRegistration,
} from './event-look';

const event = (start: string, end: string) => ({
    start_date: start,
    end_date: end,
});

describe('eventsOn', () => {
    const list = [
        event('2026-11-28', '2026-12-02'),
        event('2026-12-02', '2026-12-02'),
    ];

    it('menghitung hari pertama dan terakhir, juga lintas bulan', () => {
        expect(eventsOn(list, '2026-11-28')).toHaveLength(1);
        expect(eventsOn(list, '2026-12-02')).toHaveLength(2);
        expect(eventsOn(list, '2026-12-03')).toHaveLength(0);
        expect(eventsOn(list, '2026-11-27')).toHaveLength(0);
    });
});

describe('sifat event', () => {
    it('menawarkan jenis sesuai sifat dan mempertahankan jenis lama', () => {
        expect(eventTypesFor('public')).not.toContain('meeting');
        expect(eventTypesFor('internal')).toContain('meeting');
        expect(eventTypesFor('internal', 'tournament')).toContain('tournament');
    });

    it('menyembunyikan peserta yang kosong pada event tertutup', () => {
        const empty = { target_participants: 0, registered_count: 0 };
        const shows = (
            visibility: App.Enums.EventVisibility,
            filled: Partial<typeof empty> = {},
        ) => showsRegistration({ ...empty, ...filled, visibility });

        expect(shows('internal')).toBe(false);
        expect(shows('public')).toBe(true);
        expect(shows('private', { target_participants: 20 })).toBe(true);
    });
});

describe('teks event', () => {
    it('menulis rentang hanya bila lebih dari sehari', () => {
        expect(eventDates(event('2026-12-05', '2026-12-05'))).toBe(
            '5 Des 2026',
        );
        expect(eventDates(event('2026-12-05', '2026-12-06'))).toBe(
            '5 Des 2026 – 6 Des 2026',
        );
    });

    it('membedakan gratis dari biaya yang belum diisi', () => {
        expect(eventFee(null)).toBe('Biaya belum diisi');
        expect(eventFee(0)).toBe('Gratis');
        expect(eventFee(250000)).toBe('Rp 250.000');
    });

    it('menjelaskan jam, kuota, dan lapangan', () => {
        expect(eventHours({ start_hour: 9, end_hour: 17 })).toBe(
            '09:00–17:00 WIB',
        );
        expect(eventHours({ start_hour: null, end_hour: null })).toBeNull();
        expect(
            eventParticipants({
                registered_count: 7,
                target_participants: 16,
            }),
        ).toBe('7 dari 16 peserta');
        expect(
            eventParticipants({ registered_count: 7, target_participants: 0 }),
        ).toBe('7 pendaftar');
        expect(
            eventParticipants({
                registered_count: 0,
                target_participants: 40,
                visibility: 'private',
            }),
        ).toBe('Perkiraan 40 tamu');
        expect(eventCourts([])).toBe('Tanpa blokir lapangan');
    });
});
