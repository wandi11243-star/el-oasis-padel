import { describe, expect, it } from 'vite-plus/test';
import { percent, withShares } from './share';

describe('withShares', () => {
    it('membagi tiap baris terhadap jumlah seluruh baris', () => {
        expect(
            withShares([{ amount: 750 }, { amount: 250 }]).map(
                (row) => row.share,
            ),
        ).toEqual([75, 25]);
    });

    it('tidak membagi dengan nol', () => {
        expect(withShares([{ amount: 0 }])[0].share).toBe(0);
        expect(withShares([])).toEqual([]);
    });
});

describe('percent', () => {
    it('memakai koma desimal dan paling banyak satu angka', () => {
        expect(percent(0.6)).toBe('0,6%');
        expect(percent(100)).toBe('100%');
        expect(percent(33.333)).toBe('33,3%');
    });

    it('tidak menulis nol untuk bagian kecil yang ada isinya', () => {
        expect(percent(0.016)).toBe('<0,1%');
        expect(percent(0)).toBe('0%');
    });
});
