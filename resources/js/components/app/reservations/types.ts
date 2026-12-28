export type CourtOption = { id: number; name: string };
export type CoachingCoachOption = {
    id: number;
    name: string;
    rate_per_participant_session: number | null;
};
export type BookingCoaching = {
    id: number;
    coach_id: number;
    coach_name: string;
    booking_managed: boolean;
    participant_count: number;
    participant_rate_snapshot: number | null;
    amount: number;
    status: App.Enums.CoachSessionStatus;
};

export type SchedulePeriod = 'daily' | 'weekly' | 'monthly';
export type ScheduleView = 'map' | 'grid' | 'table';
export type ScheduleDay = {
    date: string;
    label: string;
    weekday_label: string;
    day_number: number;
    in_period: boolean;
    is_today: boolean;
    is_weekend: boolean;
    bookings: number;
    blocks: number;
};
export type ScheduleRange = {
    type: SchedulePeriod;
    label: string;
    start_date: string;
    end_date: string;
    previous_date: string;
    next_date: string;
};

export type ReservationRow = {
    coaching?: BookingCoaching | null;
    id: number;
    code: string;
    date: string;
    court_id: number;
    court_name: string;
    start_hour: number;
    duration_hours: number;
    community_id?: number | null;
    /** Sewa lapangan dibayar dari jam paket member (BR-141). */
    use_member_package?: boolean;
    /** Booking trial pemain baru (BR-140). */
    is_trial?: boolean;
    trial_followed_up_at?: string | null;
    customer_id: number | null;
    customer_name: string;
    customer_phone: string | null;
    source: App.Enums.BookingSource;
    racket_qty: number;
    court_amount: number;
    racket_amount: number;
    /** Potongan promo otomatis (BR-142). */
    promo_amount?: number;
    discount_amount: number;
    total_amount: number;
    paid_amount: number;
    remaining_amount: number;
    payment_state: App.Enums.PaymentState;
    forfeited_amount: number;
    status: App.Enums.ReservationStatus;
    attendance: App.Enums.Attendance | null;
    cancelled_reason: string | null;
    notes: string | null;
};

export type PaymentRow = {
    id: number;
    kind: App.Enums.PaymentKind;
    amount: number;
    method: App.Enums.PaymentMethod;
    paid_at: string;
    received_by: string | null;
    notes: string | null;
};

export type ReservationAbilities = {
    coaching?: boolean;
    create: boolean;
    update: boolean;
    cancel: boolean;
    delete: boolean;
};

/** Nilai awal form booking baru (dari klik sel kosong di jadwal). */
export type NewBookingPreset = {
    coaching_enabled?: boolean;
    date: string;
    court_id: number;
    start_hour: number;
};

/** Aksi yang sedang dibuka di ReservationActionDialogs. */
export type ReservationAction = {
    type: 'pay' | 'cancel' | 'delete';
    reservation: ReservationRow;
} | null;
