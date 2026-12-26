/** Placeholder template follow-up trial (BR-140), sama dengan server. */
export const TRIAL_PLACEHOLDERS = [
    { token: '{nama}', label: 'Nama' },
    { token: '{tanggal}', label: 'Tanggal main' },
    { token: '{jam}', label: 'Jam' },
    { token: '{lapangan}', label: 'Lapangan' },
    { token: '{klub}', label: 'Nama klub' },
] as const;

/** Ganti setiap placeholder dengan nilainya; placeholder lain dibiarkan. */
export function renderTrialMessage(
    template: string,
    values: Record<string, string>,
): string {
    return template.replace(
        /\{(nama|tanggal|jam|lapangan|klub)\}/g,
        (token) => values[token] ?? token,
    );
}

/** Contoh isi untuk pratinjau template. */
export function sampleTrialValues(clubName: string): Record<string, string> {
    return {
        '{nama}': 'Rani',
        '{tanggal}': '12 Desember 2026',
        '{jam}': '17.00–18.00',
        '{lapangan}': 'Lapangan 1',
        '{klub}': clubName,
    };
}

/** Salin teks; false bila browser menolak akses papan klip. */
export async function copyText(text: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);
        return true;
    } catch {
        return false;
    }
}
