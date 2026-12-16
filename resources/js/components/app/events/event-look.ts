// How each event type and status looks, and the short texts shared by the grid,
// calendar, table and detail.
import {
    Ban,
    Building2,
    Cake,
    CalendarClock,
    CalendarDays,
    CircleCheck,
    ClipboardList,
    DoorOpen,
    Globe,
    GraduationCap,
    Key,
    Lock,
    Medal,
    PartyPopper,
    Play,
    Presentation,
    Trophy,
    Users,
    UsersRound,
    Wrench,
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
    meeting: {
        icon: ClipboardList,
        band: 'bg-linear-to-br from-teal-700 to-teal-950',
        solid: 'bg-teal-700',
    },
    training: {
        icon: Presentation,
        band: 'bg-linear-to-br from-cyan-700 to-cyan-950',
        solid: 'bg-cyan-700',
    },
    gathering: {
        icon: UsersRound,
        band: 'bg-linear-to-br from-indigo-600 to-indigo-900',
        solid: 'bg-indigo-700',
    },
    maintenance: {
        icon: Wrench,
        band: 'bg-linear-to-br from-stone-600 to-stone-900',
        solid: 'bg-stone-600',
    },
    corporate: {
        icon: Building2,
        band: 'bg-linear-to-br from-sky-700 to-sky-950',
        solid: 'bg-sky-700',
    },
    birthday: {
        icon: Cake,
        band: 'bg-linear-to-br from-pink-600 to-pink-900',
        solid: 'bg-pink-700',
    },
    venue_rental: {
        icon: Key,
        band: 'bg-linear-to-br from-fuchsia-700 to-fuchsia-950',
        solid: 'bg-fuchsia-700',
    },
    other: {
        icon: CalendarDays,
        band: 'bg-linear-to-br from-slate-600 to-slate-900',
        solid: 'bg-slate-600',
    },
};

export const VISIBILITY_LOOK: Record<
    App.Enums.EventVisibility,
    { icon: Component; tone: Tone; hint: string }
> = {
    public: {
        icon: Globe,
        tone: 'muted',
        hint: 'Juga tampil di kalender Academy setelah tidak lagi berstatus Direncanakan.',
    },
    internal: {
        icon: Lock,
        tone: 'info',
        hint: 'Kegiatan tim, misalnya rapat atau training. Hanya tampil di Team untuk akun berizin Lihat event.',
    },
    private: {
        icon: Lock,
        tone: 'warning',
        hint: 'Acara tertutup milik klien. Hanya tampil di Team untuk akun berizin Lihat event; kontak klien hanya untuk akun yang boleh melihat pelanggan.',
    },
};

/** Jenis yang ditawarkan untuk tiap sifat event (BR-139). */
const TYPES: Record<App.Enums.EventVisibility, App.Enums.EventType[]> = {
    public: [
        'tournament',
        'competition',
        'fun_games',
        'coaching_clinic',
        'community_day',
        'other',
    ],
    internal: ['meeting', 'training', 'gathering', 'maintenance', 'other'],
    private: [
        'corporate',
        'birthday',
        'venue_rental',
        'fun_games',
        'tournament',
        'coaching_clinic',
        'other',
    ],
};

/** `current` tetap ditawarkan agar event lama tidak kehilangan jenisnya. */
export function eventTypesFor(
    visibility: App.Enums.EventVisibility,
    current?: App.Enums.EventType,
): App.Enums.EventType[] {
    const types = TYPES[visibility];

    return current && !types.includes(current) ? [...types, current] : types;
}

/** Acara tertutup jarang punya pendaftar; tampilkan hanya bila terisi. */
export function showsRegistration(
    event: Pick<
        EventRow,
        'visibility' | 'target_participants' | 'registered_count'
    >,
): boolean {
    return (
        event.visibility === 'public' ||
        event.target_participants > 0 ||
        event.registered_count > 0
    );
}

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
    event: Pick<EventRow, 'registered_count' | 'target_participants'> &
        Partial<Pick<EventRow, 'visibility'>>,
): string {
    // Acara klien tidak mencatat pendaftar; yang diisi hanya perkiraan tamu.
    if (event.visibility === 'private' && !event.registered_count) {
        return `Perkiraan ${event.target_participants} tamu`;
    }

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
