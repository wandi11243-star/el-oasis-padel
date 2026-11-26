// Presentation only: each row's part of a list the server already summed per row.

export function withShares<T extends { amount: number }>(
    rows: T[],
): (T & { share: number })[] {
    const total = rows.reduce((sum, row) => sum + Math.max(0, row.amount), 0);

    return rows.map((row) => ({
        ...row,
        share: total > 0 ? (Math.max(0, row.amount) / total) * 100 : 0,
    }));
}

/** 0.6 → "0,6%", 100 → "100%"; a small but real part is never shown as 0%. */
export function percent(value: number): string {
    if (value > 0 && value < 0.1) return '<0,1%';

    return `${value.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`;
}
