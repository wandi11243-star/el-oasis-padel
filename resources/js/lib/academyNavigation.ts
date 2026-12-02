import {
    BookOpen,
    CalendarDays,
    ChartNoAxesCombined,
    ClipboardCheck,
    GraduationCap,
    LayoutDashboard,
    Settings,
    Trophy,
    Users,
    Wallet,
} from '@lucide/vue';
import { index } from '@/routes/academy';
import type { NavGroup } from '@/types';

/** Murid = punya portal murid tetapi bukan staf Academy (sama dengan sidebar). */
export function isAcademyStudent(permissions: string[]): boolean {
    return (
        permissions.includes('academy.portal') &&
        !permissions.some((p) =>
            ['academy.view', 'academy.manage', 'academy.teach'].includes(p),
        )
    );
}

/** Menu bawah di HP untuk murid (plan 27 A2). Akun membuka halaman profil. */
export const STUDENT_BOTTOM_NAV = [
    { section: 'overview', title: 'Beranda', icon: LayoutDashboard },
    { section: 'schedule', title: 'Jadwal', icon: CalendarDays },
    { section: 'progress', title: 'Progres', icon: ChartNoAxesCombined },
    { section: 'play', title: 'Main', icon: Trophy },
] as const;

export function academyNavigation(staff: boolean): NavGroup[] {
    const items = staff
        ? [
              {
                  section: 'overview',
                  title: 'Dashboard',
                  icon: LayoutDashboard,
              },
              {
                  section: 'schedule',
                  title: 'Jadwal Latihan',
                  icon: CalendarDays,
              },
              {
                  section: 'classes',
                  title: 'Kelas & Siklus',
                  icon: GraduationCap,
              },
              { section: 'students', title: 'Murid', icon: Users },
              {
                  section: 'requests',
                  title: 'Permintaan masuk',
                  icon: ClipboardCheck,
              },
              {
                  section: 'assessments',
                  title: 'Evaluasi',
                  icon: ClipboardCheck,
              },
              {
                  section: 'performance',
                  title: 'Performa & Rating',
                  icon: ChartNoAxesCombined,
              },
              {
                  section: 'tournaments',
                  title: 'Event & Turnamen',
                  icon: Trophy,
              },
              {
                  section: 'packages',
                  title: 'Paket & Pembayaran',
                  icon: Wallet,
              },
              {
                  section: 'programs',
                  title: 'Program & Kurikulum',
                  icon: BookOpen,
              },
              {
                  section: 'settings',
                  title: 'Pengaturan Academy',
                  icon: Settings,
              },
          ]
        : [
              { section: 'overview', title: 'Beranda', icon: LayoutDashboard },
              { section: 'schedule', title: 'Latihan', icon: CalendarDays },
              {
                  section: 'progress',
                  title: 'Progres Saya',
                  icon: ChartNoAxesCombined,
              },
              { section: 'play', title: 'Main & Teman Main', icon: Trophy },
              { section: 'packages', title: 'Paket Saya', icon: Wallet },
              { section: 'programs', title: 'Program Academy', icon: BookOpen },
              {
                  section: 'settings',
                  title: 'Aturan & Persetujuan',
                  icon: Settings,
              },
          ];
    return [
        {
            label: 'El Oasis Academy',
            items: items.map(({ section, title, icon }) => ({
                title,
                icon,
                href: index({ query: { section } }),
                permissions: ['academy.access'],
            })),
        },
    ];
}
