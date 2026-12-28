declare namespace App {
namespace Data {
export type BreakEvenSummary = {
investment_amount: number,
operation_start_date: string,
operating_months: number,
accumulated_profit: number,
average_monthly_profit: number,
remaining_amount: number | null,
progress_percentage: number | null,
progress_bar_percentage: number | null,
annual_roi_percentage: number | null,
estimated_months: number | null,
estimate_label: string,
};
export type PriceQuote = {
court_amount: number,
racket_amount: number,
promo_amount: number,
discount_amount: number,
total_amount: number,
is_weekend: boolean,
slot_name: string,
hours: {
hour: number,
slot: string,
price: number,
}[],
promo_label: string | null,
member_package: boolean,
trial: boolean,
};
export type RecurringReservationResult = {
recurring_group: string,
created: {
id: number,
code: string,
date: string,
total_amount: number,
paid_amount: number,
}[],
skipped: {
date: string,
reason: string,
}[],
};
}
namespace Enums {
export type Attendance = 'checked_in' | 'no_show';
export type BadgeColor = 'success' | 'warning' | 'danger' | 'muted' | 'info';
export type BookingSource = 'ayo_app' | 'whatsapp' | 'walk_in' | 'instagram' | 'other';
export type CoachLevel = 'beginner' | 'intermediate' | 'advanced' | 'all';
export type CoachSessionStatus = 'scheduled' | 'completed' | 'cancelled';
export type EventStatus = 'planned' | 'registration_open' | 'ongoing' | 'completed' | 'cancelled';
export type EventType = 'tournament' | 'competition' | 'fun_games' | 'coaching_clinic' | 'community_day' | 'meeting' | 'training' | 'gathering' | 'maintenance' | 'corporate' | 'birthday' | 'venue_rental' | 'other';
export type EventVisibility = 'public' | 'internal' | 'private';
export type PartnershipStatus = 'draft' | 'active' | 'completed' | 'cancelled';
export type PartnershipType = 'discount_promo' | 'brand_collab' | 'sponsorship' | 'endorsement' | 'media_partner' | 'community' | 'other';
export type PaymentKind = 'payment' | 'refund';
export type PaymentMethod = 'cash' | 'transfer' | 'qris' | 'ayo' | 'other';
export type PaymentState = 'unpaid' | 'partial' | 'paid' | 'cancelled';
export type ReservationStatus = 'down_payment' | 'paid' | 'cancelled';
export type RevenueRecognition = 'full' | 'paid';
export type TransactionType = 'income' | 'expense';
}
}
