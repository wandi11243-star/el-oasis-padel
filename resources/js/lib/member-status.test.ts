import { describe, expect, it } from 'vite-plus/test';
import { avatarTone } from './avatar-tone';
import { formatPhone } from './format';
import { communityLook, duesText, habitLook } from './member-status';

describe('duesText', () => {
    it('menyebut tanggal untuk membership aktif dan jatuh tempo', () => {
        expect(duesText({ state: 'active', end_date: '2026-12-31' })).toBe(
            'Membership aktif s/d 31 Des 2026',
        );
        expect(duesText({ state: 'due_soon', end_date: '2026-11-30' })).toBe(
            'Jatuh tempo 30 Nov 2026',
        );
    });

    it('tanpa tanggal untuk yang berakhir atau bukan member', () => {
        expect(duesText({ state: 'expired', end_date: '2026-10-01' })).toBe(
            'Membership berakhir',
        );
        expect(duesText({ state: 'none', end_date: null })).toBe(
            'Bukan member',
        );
    });
});

describe('tampilan kartu', () => {
    it('memberi warna yang sama untuk nama yang sama', () => {
        expect(avatarTone('Budi Santoso')).toBe(avatarTone(' budi santoso '));
    });

    it('tetap menampilkan status komunitas yang belum dikenal', () => {
        expect(communityLook('aktif').label).toBe('Aktif');
        expect(communityLook('lain').label).toBe('lain');
    });

    it('menjelaskan kebiasaan main dengan warna sesuai keadaannya', () => {
        expect(habitLook('Telat dari pola')).toMatchObject({
            label: 'Lewat jadwal biasanya',
            tone: 'warning',
        });
        expect(habitLook('Rutin').tone).toBe('success');
        expect(habitLook('Lain').label).toBe('Lain');
    });

    it('memecah nomor HP per empat angka', () => {
        expect(formatPhone('081234567890')).toBe('0812-3456-7890');
        expect(formatPhone('22222')).toBe('22222');
        expect(formatPhone(null)).toBe('');
        expect(formatPhone('+65 9123 4567')).toBe('+65 9123 4567');
    });
});
