import {
    Armchair,
    CircleDot,
    Package,
    Plug,
    SprayCan,
    Volleyball,
} from '@lucide/vue';
import { describe, expect, it } from 'vite-plus/test';
import { categoryIcon } from './categoryIcon';
import { signedQuantity, stockPercent } from './stock-look';

describe('categoryIcon', () => {
    it('memakai nama barang lebih dulu, lalu kategori', () => {
        expect(categoryIcon('Olahraga', 'Raket sewa')).toBe(Volleyball);
        expect(categoryIcon('Olahraga', 'Bola latihan')).toBe(CircleDot);
        expect(categoryIcon('Furnitur', 'Dudukan lipat')).toBe(Armchair);
        expect(categoryIcon('Kebersihan', 'Lap')).toBe(SprayCan);
    });

    it('tidak salah menebak dari potongan kata', () => {
        expect(categoryIcon('Umum', 'Bola lampu')).toBe(Plug);
        expect(categoryIcon('Umum', 'Repair kit')).toBe(Package);
        expect(categoryIcon('Lainnya')).toBe(Package);
    });
});

describe('tampilan stok', () => {
    it('mengisi bar penuh pada dua kali minimum', () => {
        expect(stockPercent(0, 5)).toBe(0);
        expect(stockPercent(5, 5)).toBe(50);
        expect(stockPercent(30, 5)).toBe(100);
        expect(stockPercent(3, 0)).toBe(100);
    });

    it('menulis jumlah bertanda sesuai saldo yang berubah', () => {
        expect(signedQuantity('received', 10, 'buah')).toBe('+10 buah');
        expect(signedQuantity('issued', 2, 'tabung')).toBe('−2 tabung');
        expect(signedQuantity('damaged', 3, 'buah')).toBe('−3 buah');
        expect(signedQuantity('repaired', 1, 'buah')).toBe('+1 buah');
        expect(signedQuantity('written_off', 1, 'buah')).toBe('−1 buah rusak');
    });
});
