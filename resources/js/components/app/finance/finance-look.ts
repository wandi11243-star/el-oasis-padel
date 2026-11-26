import {
    BookOpen,
    CircleDollarSign,
    Coffee,
    Dumbbell,
    GraduationCap,
    Handshake,
    IdCard,
    LandPlot,
    MapPin,
    Megaphone,
    Package,
    ReceiptText,
    ShoppingBag,
    Tag,
    Trophy,
    UserMinus,
    Users,
    Wifi,
    Wrench,
    Zap,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { MONTHS_ID } from '@/lib/format';

/** Ikon kategori bawaan; kategori buatan pengguna memakai ikon label. */
const CATEGORY_ICONS: Record<string, LucideIcon> = {
    court_rental: LandPlot,
    racket_rental: Dumbbell,
    fnb: Coffee,
    pro_shop: ShoppingBag,
    coach_booking: GraduationCap,
    event_registration: Trophy,
    membership: IdCard,
    sponsorship: Handshake,
    forfeited_deposit: UserMinus,
    other_income: CircleDollarSign,
    academy_fees: BookOpen,
    salary: Users,
    utilities: Zap,
    internet: Wifi,
    maintenance: Wrench,
    marketing: Megaphone,
    land_rent: MapPin,
    coach_fee: GraduationCap,
    equipment: Package,
    event_cost: Trophy,
    other_expense: ReceiptText,
};

export function categoryIcon(slug: string): LucideIcon {
    return CATEGORY_ICONS[slug] ?? Tag;
}

/** "2026-12" digeser +1 → "2027-01". */
export function shiftMonth(month: string, step: number): string {
    const [year, number] = month.split('-').map(Number);
    const index = year * 12 + (number - 1) + step;

    return `${Math.floor(index / 12)}-${String((index % 12) + 1).padStart(2, '0')}`;
}

/** "2026-11" → "Nov 2026". */
export function monthName(month: string): string {
    const [year, number] = month.split('-').map(Number);

    return `${MONTHS_ID[number - 1]} ${year}`;
}

/** Browser tanpa pemilih bulan memberi kotak teks, jadi bentuknya diperiksa. */
export function isMonth(value: string): boolean {
    return /^20\d{2}-(0[1-9]|1[0-2])$/.test(value);
}
