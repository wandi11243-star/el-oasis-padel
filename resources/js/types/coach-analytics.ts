export type CoachCustomer = {
    customer_id: number | null;
    name: string;
    is_member: boolean;
    calls: number;
    minutes: number;
    last_session: string;
};
export type CoachAnalyticsRow = {
    id: number;
    name: string;
    level: string;
    is_active: boolean;
    calls: number;
    minutes: number;
    average_minutes: number;
    completed: number;
    scheduled: number;
    cancelled: number;
    participants: number;
    customers_count: number;
    members_count: number;
    last_session: string | null;
    customers: CoachCustomer[];
};
export type CoachAnalytics = {
    totals: {
        calls: number;
        minutes: number;
        average_minutes: number;
        completed: number;
        scheduled: number;
        cancelled: number;
        customers: number;
        members: number;
        participants: number;
    };
    coaches: CoachAnalyticsRow[];
};
