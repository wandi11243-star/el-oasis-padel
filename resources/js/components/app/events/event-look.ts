// How each event type and status looks, and the short texts shared by the grid,
// calendar, table and detail.
import {
    Ban,
    CalendarClock,
    CalendarDays,
    CircleCheck,
    DoorOpen,
    GraduationCap,
    Medal,
    PartyPopper,
    Play,
    Trophy,
    Users,
} from '@lucide/vue';
import type { Component } from 'vue';
import { formatDate, formatHour, formatRupiah } from '@/lib/format';
import type { Tone } from '@/lib/tones';
import type { EventRow } from './types';

/** Colours keep white text readable (at least 4.5:1). */
export const TYPE_LOOK: Record<
    App.Enums.EventType,
    { icon: Component; band: string; solid: string }
> = {
    tournament: {
        icon: Trophy,
        band: 'bg-linear-to-br from-blue-600 to-blue-900',
        solid: 'bg-blue-700',
    },
    competition: {
        icon: Medal,
        band: 'bg-linear-to-br from-violet-600 to-violet-900',
        solid: 'bg-violet-700',
    },
    fun_games: {
        icon: PartyPopper,
        band: 'bg-linear-to-br from-rose-600 to-rose-900',
        solid: 'bg-rose-700',
    },
    coaching_clinic: {
        icon: GraduationCap,
        band: 'bg-linear-to-br from-emerald-700 to-emerald-950',
        solid: 'bg-emerald-700',
    },
    community_day: {
        icon: Users,
        band: 'bg-linear-to-br from-amber-700 to-amber-950',
        solid: 'bg-amber-700',
    },
    other: {
        icon: CalendarDays,
        band: 'bg-linear-to-br from-slate-600 to-slate-900',
        solid: 'bg-slate-600',
    },
};

export const STATUS_LOOK: Record<
    App.Enums.EventStatus,
    { icon: Component; tone: Tone }
> = {
    planned: { icon: CalendarClock, tone: 'muted' },
    registration_open: { icon: DoorOpen, tone: 'warning' },
    ongoing: { icon: Play, tone: 'info' },
    completed: { icon: CircleCheck, tone: 'success' },
    cancelled: { icon: Ban, tone: 'danger' },
};

/** "5 Des 2026" atau "5 Des 2026 – 6 Des 2026". */
export function eventDates(
    event: Pick<EventRow, 'start_date' | 'end_date'>,
): string {
    return event.start_date === event.end_date
        ? formatDate(event.start_date)
        : `${formatDate(event.start_date)} – ${formatDate(event.end_date)}`;
}

export function eventHours(
    event: Pick<EventRow, 'start_hour' | 'end_hour'>,
): string | null {
    return event.start_hour === null || event.end_hour === null
        ? null
        : `${formatHour(event.start_hour)}–${formatHour(event.end_hour)} WIB`;
}

export function eventParticipants(
    event: Pick<EventRow, 'registered_count' | 'target_participants'>,
): string {
    return event.target_participants
        ? `${event.registered_count} dari ${event.target_participants} peserta`
        : `${event.registered_count} pendaftar`;
}

/** null: belum diisi; 0: gratis. */
export function eventFee(fee: number | null): string {
    if (fee === null) return 'Biaya belum diisi';

    return fee === 0 ? 'Gratis' : formatRupiah(fee);
}

export function eventCourts(names: string[]): string {
    return names.length ? names.join(', ') : 'Tanpa blokir lapangan';
}

/** Events running on one day; both ends count. Dates are "YYYY-MM-DD". */
export function eventsOn<T extends Pick<EventRow, 'start_date' | 'end_date'>>(
    events: T[],
    date: string,
): T[] {
    return events.filter(
        (event) => event.start_date <= date && event.end_date >= date,
    );
}
