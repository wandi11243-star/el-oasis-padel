import { Tag } from '@lucide/vue';
import { describe, expect, it } from 'vite-plus/test';
import { categoryIcon, isMonth, monthName, shiftMonth } from './finance-look';

describe('finance-look', () => {
    it('moves across a year boundary both ways', () => {
        expect(shiftMonth('2026-12', 1)).toBe('2027-01');
        expect(shiftMonth('2027-01', -1)).toBe('2026-12');
        expect(shiftMonth('2026-11', -1)).toBe('2026-10');
    });

    it('names a month', () => {
        expect(monthName('2026-01')).toBe('Jan 2026');
        expect(monthName('2026-12')).toBe('Des 2026');
    });

    it('accepts only a complete month', () => {
        expect(isMonth('2026-11')).toBe(true);
        expect(isMonth('2026-13')).toBe(false);
        expect(isMonth('2026-1')).toBe(false);
        expect(isMonth('')).toBe(false);
    });

    it('falls back to a label icon for a category made by the user', () => {
        expect(categoryIcon('legacy-income-abc')).toBe(Tag);
        expect(categoryIcon('fnb')).not.toBe(Tag);
    });
});
