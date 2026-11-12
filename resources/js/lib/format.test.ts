import { describe, expect, it } from 'vite-plus/test';
import {
    formatDate,
    formatDateTime,
    formatHour,
    formatRupiah,
    formatRupiahShort,
} from './format';

// docs/04 BR-80, BR-81 · docs/08 Unit
describe('formatRupiah', () => {
    it('memakai pemisah ribuan titik', () => {
        expect(formatRupiah(1500000)).toBe('Rp 1.500.000');
        expect(formatRupiah(0)).toBe('Rp 0');
        expect(formatRupiah(null)).toBe('Rp 0');
    });

    it('menangani nilai negatif', () => {
        expect(formatRupiah(-250000)).toBe('-Rp 250.000');
    });
});

describe('formatRupiahShort', () => {
    it('miliar → M dengan 2 desimal', () => {
        expect(formatRupiahShort(3500000000)).toBe('Rp 3,50 M');
    });

    it('juta → jt dengan 1 desimal', () => {
        expect(formatRupiahShort(1500000)).toBe('Rp 1,5 jt');
        expect(formatRupiahShort(-2400000)).toBe('-Rp 2,4 jt');
    });

    it('di bawah 1 juta → penuh', () => {
        expect(formatRupiahShort(350000)).toBe('Rp 350.000');
    });
});

describe('formatDate', () => {
    it('format "16 Jul 2026" tanpa bergeser zona waktu', () => {
        expect(formatDate('2026-07-16')).toBe('16 Jul 2026');
        expect(formatDate('2026-08-01')).toBe('1 Agu 2026');
    });

    it('kosong → "-"', () => {
        expect(formatDate(null)).toBe('-');
        expect(formatDate('')).toBe('-');
    });

    it('tanggal + jam', () => {
        expect(formatDateTime(new Date(2026, 6, 16, 9, 5))).toBe(
            '16 Jul 2026 09:05',
        );
    });
});

describe('formatHour', () => {
    it('pad 2 digit', () => {
        expect(formatHour(7)).toBe('07:00');
        expect(formatHour(23)).toBe('23:00');
    });
});
