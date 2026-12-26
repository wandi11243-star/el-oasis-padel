import { describe, expect, it } from 'vitest';
import { renderTrialMessage, sampleTrialValues } from './trial-message';

describe('renderTrialMessage', () => {
    it('mengganti semua placeholder yang dikenal', () => {
        expect(
            renderTrialMessage(
                'Halo {nama}, {tanggal} {jam} di {lapangan} ({klub}). {nama}!',
                sampleTrialValues('El Oasis'),
            ),
        ).toBe(
            'Halo Rani, 12 Desember 2026 17.00–18.00 di Lapangan 1 (El Oasis). Rani!',
        );
    });

    it('membiarkan kurung kurawal lain apa adanya', () => {
        expect(
            renderTrialMessage('Hai {teman} {nama}', { '{nama}': 'Budi' }),
        ).toBe('Hai {teman} Budi');
    });
});
