/**
 * Format tampilan (docs/04 BR-80, BR-81). Semua uang = integer Rupiah.
 */

export const MONTHS_ID = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
] as const;

const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    maximumFractionDigits: 0,
});

/** 1500000 → "Rp 1.500.000"; negatif → "-Rp 1.500.000". */
export function formatRupiah(value: number | null | undefined): string {
    const n = Math.round(value ?? 0);
    const sign = n < 0 ? '-' : '';

    return `${sign}Rp ${rupiahFormatter.format(Math.abs(n))}`;
}

/** Angka biasa dengan pemisah ribuan: 1234 → "1.234". */
export function formatNumber(value: number | null | undefined): string {
    return rupiahFormatter.format(value ?? 0);
}

function toDate(value: string | Date): Date {
    if (value instanceof Date) {
        return value;
    }

    // "YYYY-MM-DD" diparse sebagai tanggal lokal (bukan UTC) agar tidak bergeser hari.
    const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

    return m ? new Date(+m[1], +m[2] - 1, +m[3]) : new Date(value);
}

/** "2026-07-16" → "16 Jul 2026"; kosong → "-". */
export function formatDate(value: string | Date | null | undefined): string {
    if (!value) {
        return '-';
    }

    const d = toDate(value);

    if (Number.isNaN(d.getTime())) {
        return '-';
    }

    return `${d.getDate()} ${MONTHS_ID[d.getMonth()]} ${d.getFullYear()}`;
}

/** Tanggal + jam: "16 Jul 2026 14:05". */
export function formatDateTime(
    value: string | Date | null | undefined,
): string {
    if (!value) {
        return '-';
    }

    const d = toDate(value);

    if (Number.isNaN(d.getTime())) {
        return '-';
    }

    return `${formatDate(d)} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;
}

/** "081234567890" → "0812-3456-7890"; nomor lain ditampilkan apa adanya. */
export function formatPhone(value: string | null | undefined): string {
    const text = value ?? '';

    return /^0\d{8,13}$/.test(text)
        ? (text.match(/\d{1,4}/g) ?? []).join('-')
        : text;
}

/** 7 → "07:00". */
export function formatHour(hour: number): string {
    return `${String(hour).padStart(2, '0')}:00`;
}

/** Lama main dalam menit: 750 → "12 jam 30 mnt"; 0 → "0 jam". */
export function formatDuration(minutes: number | null | undefined): string {
    const total = Math.round(minutes ?? 0);
    const hours = Math.floor(total / 60);
    const rest = total % 60;

    if (rest === 0) {
        return `${formatNumber(hours)} jam`;
    }

    return hours === 0
        ? `${rest} mnt`
        : `${formatNumber(hours)} jam ${rest} mnt`;
}
