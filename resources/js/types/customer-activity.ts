/** Kunjungan & lama main pelanggan (BR-110), dihitung server. */
export type CoachUsage = { name: string; count: number; minutes: number };
export type CustomerActivity = {
    visits: number;
    play_minutes: number;
    average_minutes: number;
    first_visit: string | null;
    last_visit: string | null;
};
export type TopPlayer = {
    id: number;
    name: string;
    is_member: boolean;
    visits: number;
    play_minutes: number;
};
