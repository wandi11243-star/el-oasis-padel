import { describe, expect, it } from 'vite-plus/test';
import {
    formatDate,
    formatDateTime,
    formatDuration,
    formatHour,
    formatRupiah,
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

describe('nominal penuh tanpa singkatan', () => {
    it('menampilkan juta tanpa pembulatan ke satu desimal', () => {
        expect(formatRupiah(374649999)).toBe('Rp 374.649.999');
        expect(formatRupiah(-2400123)).toBe('-Rp 2.400.123');
    });
    it('menampilkan miliar dan nominal kecil secara penuh', () => {
        expect(formatRupiah(3500000000)).toBe('Rp 3.500.000.000');
        expect(formatRupiah(350000)).toBe('Rp 350.000');
    });
});

describe('formatDuration', () => {
    it('menampilkan jam dan menit tanpa desimal', () => {
        expect(formatDuration(0)).toBe('0 jam');
        expect(formatDuration(null)).toBe('0 jam');
        expect(formatDuration(45)).toBe('45 mnt');
        expect(formatDuration(120)).toBe('2 jam');
        expect(formatDuration(750)).toBe('12 jam 30 mnt');
        expect(formatDuration(60060)).toBe('1.001 jam');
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
