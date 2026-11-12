export type SchedulePhase = {
    key: 'scheduled' | 'starting_soon' | 'ongoing' | 'ending_soon' | 'finished';
    label: string;
    from: number | null;
    until: number | null;
    countdown_to: number | null;
    countdown_label: string | null;
    contact: { url: string | null; hint: string | null } | null;
};
export type ScheduleTiming = {
    starts_at: number;
    ends_at: number;
    phases: SchedulePhase[];
};
export type ScheduleLive = {
    server_now: number;
    day_start: number;
    day_end: number;
    bookings: Record<number, ScheduleTiming>;
};

// Only selects a display interval; all boundaries and labels come from PHP.
export function phaseAt(
    timing: ScheduleTiming | undefined,
    now: number,
): SchedulePhase | undefined {
    return timing?.phases.find(
        (phase) =>
            (phase.from === null || now >= phase.from) &&
            (phase.until === null || now < phase.until),
    );
}

export function countdown(deadline: number, now: number): string {
    const seconds = Math.max(0, Math.ceil((deadline - now) / 1000));
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const remainder = seconds % 60;
    return `${hours ? `${hours}:` : ''}${String(minutes).padStart(2, '0')}:${String(remainder).padStart(2, '0')}`;
}
