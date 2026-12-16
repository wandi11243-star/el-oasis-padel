/** Baris event dari EventBoardService (BR-117). */
export type EventRow = {
    id: number;
    name: string;
    type: App.Enums.EventType;
    status: App.Enums.EventStatus;
    audience: string;
    visibility: App.Enums.EventVisibility;
    // Hanya dikirim bagi yang boleh melihat data pelanggan.
    client_name?: string | null;
    client_phone?: string | null;
    start_date: string;
    end_date: string;
    court_ids: number[];
    court_names: string[];
    start_hour: number | null;
    end_hour: number | null;
    target_participants: number;
    registered_count: number;
    registration_fee: number | null;
    description: string | null;
    poster_url: string | null;
    academy_tournament_id: number | null;
    // Hanya dikirim bila pengguna boleh melihat keuangan event.
    budget?: number;
    actual_cost?: number;
    sponsor?: string | null;
    projected_income?: number;
    received_amount?: number;
    spent_amount?: number;
    cost?: number;
    posted?: boolean;
    legacy_posted?: boolean;
    finance_entries?: {
        id: number;
        type: string;
        date: string;
        amount: number;
        description: string;
        method: string;
    }[];
};

export type EventAbilities = {
    manage: boolean;
    post: boolean;
    finance: boolean;
    academy: boolean;
};

export type EventCalendarData = {
    month: string;
    label: string;
    previous: string;
    next: string;
    current: string;
    start: string;
    end: string;
    days: {
        date: string;
        day: number;
        in_month: boolean;
        is_today: boolean;
        label: string;
    }[];
};
