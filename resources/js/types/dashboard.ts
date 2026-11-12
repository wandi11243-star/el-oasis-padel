export type CategoryAmount = {
    category_id: number;
    name: string;
    slug: string;
    amount: number;
};
export type BookingSourceSummary = {
    source: App.Enums.BookingSource;
    count: number;
    amount: number;
};
export type UpcomingEvent = {
    id: number;
    name: string;
    type: App.Enums.EventType;
    start_date: string;
    end_date: string;
    status: App.Enums.EventStatus;
};
export type ActivePartnership = {
    id: number;
    name: string;
    type: App.Enums.PartnershipType;
    partner_name: string | null;
    start_date: string;
    end_date: string | null;
    status: App.Enums.PartnershipStatus;
};
