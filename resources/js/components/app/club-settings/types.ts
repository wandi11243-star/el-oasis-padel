export type ClubSettingsForm = {
    club_name: string;
    open_hour: number;
    close_hour: number;
    racket_price: number;
    member_packages: MemberPackage[];
    promo_enabled: boolean;
    promo_percent: number;
    promo_label: string;
    revenue_recognition: App.Enums.RevenueRecognition;
    investment_amount?: number;
    operation_start_date?: string;
    target_monthly_revenue?: number;
    target_monthly_profit?: number;
};

/** Paket member jam dibayar di muka (BR-141). */
export type MemberPackage = {
    hours: number;
    discount_percent: number;
    price: number;
};

export type CourtRow = {
    id: number;
    name: string;
    type: string | null;
    is_active: boolean;
    sort_order: number;
};

export type PriceSlotRow = {
    id?: number;
    name: string;
    start_hour: number;
    end_hour: number;
    weekday_price: number;
    weekend_price: number;
};

export type HolidayRow = { id: number; date: string; name: string };

export type CategoryRow = {
    id: number;
    name: string;
    slug: string;
    type: App.Enums.TransactionType;
    is_system: boolean;
    transactions_count: number;
};

/** Pilihan jam 00..24 untuk select. */
export const HOURS = Array.from({ length: 25 }, (_, h) => ({
    value: h,
    label: `${String(h).padStart(2, '0')}:00`,
}));
