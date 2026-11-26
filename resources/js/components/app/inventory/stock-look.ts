// How stock states (BR-116) and movements (BR-96) look. The state comes from
// the server; nothing here decides what counts as low.
import {
    ArrowDownToLine,
    ArrowUpFromLine,
    CircleCheck,
    CirclePause,
    PackageX,
    Trash2,
    TriangleAlert,
    Wrench,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { Tone } from '@/lib/tones';
import type { StockState } from './types';

export const STOCK_LOOK: Record<
    StockState,
    { label: string; icon: Component; tone: Tone; bar: string }
> = {
    ok: {
        label: 'Aman',
        icon: CircleCheck,
        tone: 'success',
        bar: 'bg-success',
    },
    low: {
        label: 'Menipis',
        icon: TriangleAlert,
        tone: 'warning',
        bar: 'bg-warning',
    },
    out: {
        label: 'Habis',
        icon: PackageX,
        tone: 'danger',
        bar: 'bg-destructive',
    },
    inactive: {
        label: 'Nonaktif',
        icon: CirclePause,
        tone: 'muted',
        bar: 'bg-muted-foreground',
    },
};

/** Bar length only: full once stock reaches twice the minimum. */
export function stockPercent(available: number, minimum: number): number {
    if (available <= 0) return 0;
    if (minimum <= 0) return 100;

    return Math.min(100, Math.round((available / (minimum * 2)) * 100));
}

type MovementLook = {
    icon: Component;
    tone: Tone;
    /** Effect on the balance named by `of`. */
    sign: '+' | '−';
    of: 'tersedia' | 'rusak';
    hint: string;
};

export const MOVEMENT_LOOK: Record<string, MovementLook> = {
    received: {
        icon: ArrowDownToLine,
        tone: 'success',
        sign: '+',
        of: 'tersedia',
        hint: 'Menambah stok tersedia.',
    },
    issued: {
        icon: ArrowUpFromLine,
        tone: 'warning',
        sign: '−',
        of: 'tersedia',
        hint: 'Mengurangi stok tersedia.',
    },
    damaged: {
        icon: Wrench,
        tone: 'danger',
        sign: '−',
        of: 'tersedia',
        hint: 'Pindah dari tersedia ke rusak.',
    },
    repaired: {
        icon: CircleCheck,
        tone: 'info',
        sign: '+',
        of: 'tersedia',
        hint: 'Pindah dari rusak ke tersedia.',
    },
    written_off: {
        icon: Trash2,
        tone: 'muted',
        sign: '−',
        of: 'rusak',
        hint: 'Mengurangi stok rusak.',
    },
};

export function movementLook(kind: string): MovementLook {
    return MOVEMENT_LOOK[kind] ?? MOVEMENT_LOOK.received;
}

/** "+10 buah", "−2 tabung", "−1 buah rusak". */
export function signedQuantity(
    kind: string,
    quantity: number,
    unit: string,
): string {
    const look = movementLook(kind);

    return `${look.sign}${quantity} ${unit}${look.of === 'rusak' ? ' rusak' : ''}`;
}
