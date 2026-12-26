import {
    CalendarDays,
    Fingerprint,
    Package,
    Clock,
    FileSpreadsheet,
    GraduationCap,
    Handshake,
    History,
    IdCard,
    LayoutDashboard,
    MapPinned,
    MessageCircleHeart,
    Receipt,
    Settings,
    ShieldCheck,
    Ticket,
    TrendingUp,
    Trophy,
    UserCog,
    UserPlus,
    Users,
    Wallet,
} from '@lucide/vue';
import { index as inventoryIndex } from '@/routes/inventory';
import { dashboard } from '@/routes';
import { index as activityLogIndex } from '@/routes/activity-log';
import { index as attendanceIndex } from '@/routes/attendance';
import { show as clubSettingsShow } from '@/routes/club-settings';
import { index as coachSessionsIndex } from '@/routes/coach-sessions';
import { index as coachesIndex } from '@/routes/coaches';
import { analytics as communityAnalytics } from '@/routes/communities';
import { index as directoryIndex } from '@/routes/customer-directory';
import { index as investmentIndex } from '@/routes/investment';
import { index as eventsIndex } from '@/routes/events';
import { index as employeesIndex } from '@/routes/employees';
import { index as membersIndex } from '@/routes/members';
import { index as partnershipsIndex } from '@/routes/partnerships';
import { index as competitorsIndex } from '@/routes/competitors';
import { index as financeIndex } from '@/routes/finance';
import {
    index as reservationIndex,
    schedule as reservationSchedule,
} from '@/routes/reservations';
import { index as trialFollowUps } from '@/routes/reservations/trials';
import { index as rolesIndex } from '@/routes/roles';
import { index as reportsIndex } from '@/routes/reports';
import { index as usersIndex } from '@/routes/users';
import type { NavGroup } from '@/types';

/**
 * Menu sidebar lengkap (docs/05 §Navigasi). Item tampil bila user punya salah
 * satu `permissions`. Modul yang belum dibangun diberi `soon` (label fase,
 * lihat docs/07) → tampil non-aktif dengan badge "Segera".
 * Saat modul selesai: ganti `href: '#'` dengan route Wayfinder & hapus `soon`.
 */
export const navigation: NavGroup[] = [
    {
        label: 'Utama',
        items: [
            {
                title: 'Dashboard',
                href: dashboard(),
                icon: LayoutDashboard,
                permissions: ['dashboard.view'],
            },
            {
                title: 'Investasi',
                href: investmentIndex(),
                icon: TrendingUp,
                permissions: ['investment.view'],
            },
        ],
    },
    {
        label: 'Operasional',
        items: [
            {
                title: 'Jadwal Lapangan',
                href: reservationSchedule(),
                icon: CalendarDays,
                permissions: ['reservation.view'],
            },
            {
                title: 'Reservasi',
                href: reservationIndex(),
                icon: Ticket,
                permissions: ['reservation.view'],
            },
            {
                title: 'Follow-up Trial',
                href: trialFollowUps(),
                icon: MessageCircleHeart,
                permissions: ['reservation.view'],
            },
            {
                title: 'Inventaris',
                href: inventoryIndex(),
                icon: Package,
                permissions: ['inventory.view'],
            },
            {
                title: 'Member & Komunitas',
                href: communityAnalytics(),
                icon: Users,
                permissions: ['community.analytics'],
            },
            {
                title: 'Member & Komunitas',
                hiddenWhen: ['community.analytics'],
                href: directoryIndex(),
                icon: Users,
                permissions: ['customer.view', 'community.view'],
            },
            {
                title: 'Member & Komunitas',
                hiddenWhen: [
                    'community.analytics',
                    'customer.view',
                    'community.view',
                ],
                href: membersIndex(),
                icon: IdCard,
                permissions: ['member.view'],
            },
        ],
    },
    {
        label: 'Coach & Event',
        items: [
            {
                title: 'Coach',
                href: coachesIndex(),
                icon: GraduationCap,
                permissions: ['coach.view'],
            },
            {
                title: 'Sesi Coach',
                href: coachSessionsIndex(),
                icon: Clock,
                permissions: [
                    'coach-session.view-all',
                    'coach-session.view-own',
                ],
            },
            {
                title: 'Event & Turnamen',
                href: eventsIndex(),
                icon: Trophy,
                permissions: ['event.view'],
            },
            {
                title: 'Promo & Partner',
                href: partnershipsIndex(),
                icon: Handshake,
                permissions: ['partnership.view'],
            },
            {
                title: 'Kompetitor',
                href: competitorsIndex(),
                icon: MapPinned,
                permissions: ['competitor.view'],
            },
        ],
    },
    {
        label: 'Keuangan',
        items: [
            {
                title: 'Pendapatan',
                href: financeIndex('income'),
                icon: Wallet,
                permissions: ['income.view', 'income.create-basic'],
            },
            {
                title: 'Pengeluaran',
                href: financeIndex('expenses'),
                icon: Receipt,
                permissions: ['expense.view'],
            },
            {
                title: 'Karyawan & Akun',
                href: employeesIndex(),
                icon: UserCog,
                permissions: ['employee.view'],
            },
            {
                title: 'Absensi',
                href: attendanceIndex(),
                icon: Fingerprint,
                permissions: ['attendance.view', 'attendance.manage'],
            },
            {
                title: 'Laporan',
                href: reportsIndex(),
                icon: FileSpreadsheet,
                permissions: ['report.view'],
            },
        ],
    },
    {
        label: 'Sistem',
        items: [
            {
                title: 'Pengaturan',
                href: clubSettingsShow(),
                icon: Settings,
                permissions: ['settings.operational', 'settings.investment'],
            },
            {
                title: 'Kelola User',
                href: usersIndex(),
                icon: UserPlus,
                permissions: ['user.manage'],
            },
            {
                title: 'Peran & Izin',
                href: rolesIndex(),
                icon: ShieldCheck,
                permissions: ['role.manage'],
            },
            {
                title: 'Log Aktivitas',
                href: activityLogIndex(),
                icon: History,
                permissions: ['activity-log.view'],
            },
        ],
    },
];
