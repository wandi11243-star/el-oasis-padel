// Wording, icon and colour for dues (BR-115) and community status. The state
// comes from the server; every Member & Komunitas screen reads it from here.
import {
    CircleCheck,
    CircleDashed,
    CirclePause,
    CircleSlash,
    CircleX,
    Clock,
    Sprout,
    TriangleAlert,
} from '@lucide/vue';
import type { Component } from 'vue';
import { formatDate } from '@/lib/format';
import type { Tone } from '@/lib/tones';

export type DuesState = 'active' | 'due_soon' | 'expired' | 'none';

type Look = { icon: Component; tone: Tone };

export const DUES_LOOK: Record<DuesState, Look & { label: string }> = {
    active: { label: 'Membership aktif', icon: CircleCheck, tone: 'success' },
    due_soon: { label: 'Jatuh tempo', icon: Clock, tone: 'warning' },
    expired: { label: 'Membership berakhir', icon: CircleX, tone: 'danger' },
    none: { label: 'Bukan member', icon: CircleDashed, tone: 'muted' },
};

/** "Membership aktif s/d 30 Nov 2026", "Jatuh tempo 30 Nov 2026", "Bukan member". */
export function duesText(dues: {
    state: DuesState;
    end_date: string | null;
}): string {
    const label = DUES_LOOK[dues.state].label;

    if (!dues.end_date || dues.state === 'expired') return label;

    return dues.state === 'active'
        ? `${label} s/d ${formatDate(dues.end_date)}`
        : `${label} ${formatDate(dues.end_date)}`;
}

const COMMUNITY_LOOK: Record<string, Look & { label: string }> = {
    prospek: { label: 'Prospek', icon: Sprout, tone: 'info' },
    aktif: { label: 'Aktif', icon: CircleCheck, tone: 'success' },
    jarang: { label: 'Jarang', icon: TriangleAlert, tone: 'warning' },
    nonaktif: { label: 'Nonaktif', icon: CirclePause, tone: 'muted' },
};

/** Kebiasaan main (BR-113); kuncinya persis seperti yang dikirim server. */
const HABIT_LOOK: Record<string, Look & { label: string }> = {
    Rutin: { label: 'Rutin', icon: CircleCheck, tone: 'success' },
    Baru: { label: 'Baru', icon: Sprout, tone: 'info' },
    'Telat dari pola': {
        label: 'Lewat jadwal biasanya',
        icon: Clock,
        tone: 'warning',
    },
    'Lama tidak main': {
        label: 'Lama tidak main',
        icon: CircleX,
        tone: 'danger',
    },
    'Belum pernah main': {
        label: 'Belum pernah main',
        icon: CircleDashed,
        tone: 'muted',
    },
};

export function habitLook(status: string): Look & { label: string } {
    return (
        HABIT_LOOK[status] ?? {
            label: status,
            icon: CircleSlash,
            tone: 'muted',
        }
    );
}

export function communityLook(status: string): Look & { label: string } {
    return (
        COMMUNITY_LOOK[status] ?? {
            label: status,
            icon: CircleSlash,
            tone: 'muted',
        }
    );
}
