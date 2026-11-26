// How each payment state looks (BR-114). The state itself comes from the
// server (`payment_state`); this only maps it to an icon, colours and wording
// so the dialog, timeline, calendar and tables never disagree.
import { Ban, CircleAlert, CircleCheck, Clock } from '@lucide/vue';
import type { Component } from 'vue';
import { formatRupiah } from '@/lib/format';

type PaymentLook = {
    icon: Component;
    /** Soft pill / panel background with readable text. */
    soft: string;
    /** Border for the summary panel and timeline cards. */
    border: string;
    /** Light card background on the timeline. */
    card: string;
    /** Solid block in the week and month calendar. */
    solid: string;
    bar: string;
};

export const PAYMENT_LOOK: Record<App.Enums.PaymentState, PaymentLook> = {
    unpaid: {
        icon: CircleAlert,
        soft: 'bg-danger-soft text-destructive',
        border: 'border-destructive',
        card: 'bg-red-50',
        solid: 'bg-destructive text-white',
        bar: 'bg-destructive',
    },
    partial: {
        icon: Clock,
        soft: 'bg-warning-soft text-warning-strong',
        border: 'border-warning',
        card: 'bg-amber-50',
        solid: 'bg-warning text-white',
        bar: 'bg-warning',
    },
    paid: {
        icon: CircleCheck,
        soft: 'bg-success-soft text-success-strong',
        border: 'border-success',
        card: 'bg-emerald-50',
        solid: 'bg-brand-gradient text-white',
        bar: 'bg-success',
    },
    cancelled: {
        icon: Ban,
        soft: 'bg-neutral-soft text-neutral-strong',
        border: 'border-border',
        card: 'bg-muted',
        solid: 'bg-muted text-muted-foreground',
        bar: 'bg-muted-foreground',
    },
};

/** Short wording for small spaces: "Lunas", "Sisa Rp 150.000", "Dibatalkan". */
export function paymentShortText(booking: {
    payment_state: App.Enums.PaymentState;
    remaining_amount: number;
}): string {
    if (booking.payment_state === 'paid') return 'Lunas';
    if (booking.payment_state === 'cancelled') return 'Dibatalkan';

    return `Sisa ${formatRupiah(booking.remaining_amount)}`;
}
