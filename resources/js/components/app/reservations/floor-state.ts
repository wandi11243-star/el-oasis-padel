// What one court looks like at one moment, for the floor plan. This only picks
// from rows the server already sent: conflicts, prices, payment states and
// live phases are all decided in PHP.
import { formatHour } from '@/lib/format';
import { paymentShortText } from '@/lib/payment-state';
import type { SchedulePhase } from '@/lib/schedule-live';
import type { CourtBlockRow } from '@/types/court-block';
import type { ReservationRow } from './types';

export type CourtMoment =
    | {
          kind: 'booked';
          booking: ReservationRow;
          /** Only while the plan follows the current time. */
          playing: boolean;
      }
    | { kind: 'blocked'; block: CourtBlockRow }
    | { kind: 'empty'; next: ReservationRow | null };

export type CourtSpan =
    | { type: 'booking'; start: number; end: number; booking: ReservationRow }
    | { type: 'block'; start: number; end: number; block: CourtBlockRow };

const endOf = (booking: ReservationRow): number =>
    booking.start_hour + booking.duration_hours;

/** One court's bookings and blocks for the day, earliest first. */
export function courtSpans(
    courtId: number,
    reservations: ReservationRow[],
    blocks: CourtBlockRow[],
): CourtSpan[] {
    return [
        ...reservations
            .filter((booking) => booking.court_id === courtId)
            .map((booking) => ({
                type: 'booking' as const,
                start: booking.start_hour,
                end: endOf(booking),
                booking,
            })),
        ...blocks
            .filter((block) => block.court_id === courtId)
            .map((block) => ({
                type: 'block' as const,
                start: block.start_hour,
                end: block.end_hour,
                block,
            })),
    ].sort((a, b) => a.start - b.start);
}

/** `hour` may be fractional (14.5 = 14:30). A booking owns [start, end). */
export function courtMoment(
    spans: CourtSpan[],
    hour: number,
    phaseOf?: (id: number) => SchedulePhase | undefined,
): CourtMoment {
    const current = spans.find((span) => hour >= span.start && hour < span.end);

    if (current?.type === 'booking') {
        const phase = phaseOf?.(current.booking.id)?.key;

        return {
            kind: 'booked',
            booking: current.booking,
            playing: phase === 'ongoing' || phase === 'ending_soon',
        };
    }

    if (current?.type === 'block') {
        return { kind: 'blocked', block: current.block };
    }

    const next = spans.find(
        (span) => span.type === 'booking' && span.start > hour,
    );

    return {
        kind: 'empty',
        next: next?.type === 'booking' ? next.booking : null,
    };
}

/** "14:00–16:00" */
export function hourRange(start: number, end: number): string {
    return `${formatHour(start)}–${formatHour(end)}`;
}

/** Everything a screen reader needs about one court, in one sentence. */
export function courtSummary(
    courtName: string,
    moment: CourtMoment,
    phaseLabel?: string,
): string {
    if (moment.kind === 'blocked') {
        return `${courtName}, diblokir: ${moment.block.reason}`;
    }

    if (moment.kind === 'empty') {
        return moment.next
            ? `${courtName}, kosong, berikutnya ${formatHour(moment.next.start_hour)} ${moment.next.customer_name}`
            : `${courtName}, kosong`;
    }

    const { booking, playing } = moment;

    return [
        courtName,
        phaseLabel ?? (playing ? 'sedang main' : 'dibooking'),
        booking.customer_name,
        hourRange(booking.start_hour, endOf(booking)),
        paymentShortText(booking),
    ].join(', ');
}
