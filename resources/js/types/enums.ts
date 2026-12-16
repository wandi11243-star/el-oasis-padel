/** Opsi enum dari shared prop `enums` (App\Enums\EnumRegistry). */
export type BadgeColor = App.Enums.BadgeColor;

export type EnumOption<V extends string = string> = {
    value: V;
    label: string;
    color: BadgeColor;
};

export type EnumRegistry = {
    reservationStatus: EnumOption<App.Enums.ReservationStatus>[];
    bookingSource: EnumOption<App.Enums.BookingSource>[];
    attendance: EnumOption<App.Enums.Attendance>[];
    paymentMethod: EnumOption<App.Enums.PaymentMethod>[];
    paymentKind: EnumOption<App.Enums.PaymentKind>[];
    paymentState: EnumOption<App.Enums.PaymentState>[];
    revenueRecognition: EnumOption<App.Enums.RevenueRecognition>[];
    coachLevel: EnumOption<App.Enums.CoachLevel>[];
    coachSessionStatus: EnumOption<App.Enums.CoachSessionStatus>[];
    eventType: EnumOption<App.Enums.EventType>[];
    eventStatus: EnumOption<App.Enums.EventStatus>[];
    eventVisibility: EnumOption<App.Enums.EventVisibility>[];
    partnershipType: EnumOption<App.Enums.PartnershipType>[];
    partnershipStatus: EnumOption<App.Enums.PartnershipStatus>[];
    transactionType: EnumOption<App.Enums.TransactionType>[];
};

export type EnumKey = keyof EnumRegistry;
