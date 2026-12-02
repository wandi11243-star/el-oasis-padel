<?php

declare(strict_types=1);

namespace App\Authorization;

use App\Models\Permission;

/**
 * Katalog permission — SATU-SATUNYA sumber daftar izin (docs/02-roles-permissions.md).
 *
 * - Permission tidak dibuat lewat UI, hanya lewat kode ini + RolesAndPermissionsSeeder.
 * - Kode aplikasi selalu mengecek permission, tidak pernah nama peran (ADR-014),
 *   kecuali Role::OWNER di Gate::before.
 * - Menambah permission baru: tambahkan di CATALOG (+ DEFAULTS bila perlu),
 *   perbarui docs/02, lalu jalankan `php artisan db:seed --class=RolesAndPermissionsSeeder`.
 */
final class Permissions
{
    /** Peran sistem Karyawan (HRIS H1, docs/25 §8). */
    public const string STAFF_ROLE = 'staff';

    /**
     * Grup (modul) → label tampil, sesuai urutan checklist di halaman Peran & Izin.
     *
     * @var array<string, string>
     */
    public const array GROUPS = [
        'dashboard' => 'Dashboard',
        'investment' => 'Investasi',
        'reservation' => 'Reservasi',
        'customer' => 'Pelanggan',
        'community' => 'Komunitas',
        'inventory' => 'Inventaris',
        'academy' => 'Academy',
        'coach' => 'Coach',
        'event' => 'Event & Turnamen',
        'partnership' => 'Promo & Partner',
        'competitor' => 'Kompetitor',
        'member' => 'Member',
        'finance' => 'Keuangan',
        'employee' => 'Karyawan',
        'attendance' => 'Absensi',
        'report' => 'Laporan',
        'settings' => 'Pengaturan',
        'system' => 'Sistem',
    ];

    /**
     * permission => [grup, label].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const array CATALOG = [
        'dashboard.view' => ['dashboard', 'Lihat dashboard (KPI operasional)'],
        'dashboard.view-financials' => ['dashboard', 'Lihat data keuangan di dashboard'],

        'investment.view' => ['investment', 'Lihat halaman Investasi (BEP & ROI)'],
        'investment.view-reports' => ['investment', 'Lihat laporan keuangan, pendapatan & pengeluaran di halaman Investasi'],

        'reservation.view' => ['reservation', 'Lihat jadwal & daftar reservasi'],
        'reservation.create' => ['reservation', 'Buat reservasi'],
        'reservation.update' => ['reservation', 'Ubah reservasi & catat pembayaran'],
        'reservation.cancel' => ['reservation', 'Batalkan reservasi'],
        'reservation.delete' => ['reservation', 'Hapus reservasi permanen'],

        'academy.access' => ['academy', 'Masuk ke website Academy'],
        'academy.view' => ['academy', 'Lihat operasional Academy'],
        'academy.manage' => ['academy', 'Kelola program, kelas, murid, paket, dan turnamen'],
        'academy.teach' => ['academy', 'Absensi dan evaluasi kelas yang diajar'],
        'academy.finance' => ['academy', 'Catat pembayaran paket Academy'],
        'academy.portal' => ['academy', 'Portal murid untuk profil sendiri'],

        'inventory.view' => ['inventory', 'Lihat stok dan riwayat inventaris'],
        'inventory.manage' => ['inventory', 'Kelola data barang inventaris'],
        'inventory.move' => ['inventory', 'Catat pergerakan inventaris'],

        'community.view' => ['community', 'Lihat komunitas'],
        'community.manage' => ['community', 'Kelola komunitas, pengurus, dan anggota'],
        'community.play' => ['community', 'Catat main dan kehadiran'],
        'community.contact' => ['community', 'Kelola kontak dan tindak lanjut'],
        'community.analytics' => ['community', 'Lihat analisa komunitas'],
        'community.delete' => ['community', 'Hapus data komunitas'],

        'customer.view' => ['customer', 'Lihat pelanggan'],
        'customer.manage' => ['customer', 'Kelola pelanggan'],

        'coach.view' => ['coach', 'Lihat profil coach'],
        'coach.manage' => ['coach', 'Kelola profil coach'],
        'coach-session.view-all' => ['coach', 'Lihat semua sesi coach'],
        'coach-session.view-own' => ['coach', 'Lihat sesi coach milik sendiri'],
        'coach-session.manage' => ['coach', 'Kelola sesi coach'],
        'coach-session.complete-own' => ['coach', 'Tandai selesai sesi milik sendiri'],

        'event.view' => ['event', 'Lihat event'],
        'event.manage' => ['event', 'Kelola event'],
        'event.post-finance' => ['event', 'Posting event ke keuangan'],

        'partnership.view' => ['partnership', 'Lihat promo & partner'],
        'partnership.manage' => ['partnership', 'Kelola promo & partner'],
        'partnership.post-finance' => ['partnership', 'Posting promo & partner ke keuangan'],

        'competitor.view' => ['competitor', 'Lihat data kompetitor padel'],
        'competitor.manage' => ['competitor', 'Tambah, ubah, dan hapus data kompetitor'],

        'member.view' => ['member', 'Lihat member'],
        'member.manage' => ['member', 'Kelola member'],
        'member.renew' => ['member', 'Perpanjang member'],

        'income.view' => ['finance', 'Lihat pendapatan'],
        'income.create-basic' => ['finance', 'Input pendapatan F&B / Pro Shop'],
        'income.manage' => ['finance', 'Kelola semua pendapatan manual'],
        'expense.view' => ['finance', 'Lihat pengeluaran'],
        'expense.manage' => ['finance', 'Kelola pengeluaran'],

        'employee.view' => ['employee', 'Lihat karyawan'],
        'employee.manage' => ['employee', 'Kelola karyawan'],
        'payroll.run' => ['employee', 'Catat gaji ke pengeluaran'],

        'attendance.self' => ['attendance', 'Daftar wajah, absen, dan riwayat absen sendiri (HRIS)'],
        'attendance.view' => ['attendance', 'Lihat rekap dan foto absensi karyawan'],
        'attendance.manage' => ['attendance', 'Kelola absensi: akun karyawan, persetujuan, shift, pengaturan'],

        'report.view' => ['report', 'Lihat laporan'],
        'report.export' => ['report', 'Unduh laporan Excel/PDF'],

        'settings.operational' => ['settings', 'Pengaturan operasional, lapangan & tarif'],
        'settings.investment' => ['settings', 'Pengaturan investasi & target'],
        'settings.revenue-recognition' => ['settings', 'Ganti mode pengakuan omset'],

        'user.manage' => ['system', 'Kelola akun user'],
        'role.manage' => ['system', 'Kelola peran & izin'],
        'activity-log.view' => ['system', 'Lihat log aktivitas'],
    ];

    /**
     * Peran sistem: slug => [label, deskripsi].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const array SYSTEM_ROLES = [
        'owner' => ['Owner', 'Pemilik — semua akses, termasuk kelola user & investasi'],
        'manager' => ['Manager', 'Club manager — semua operasional & keuangan'],
        'cashier' => ['Kasir', 'Admin / front desk — reservasi, pelanggan, member, pendapatan F&B'],
        'investor' => ['Investor', 'Pemegang saham — lihat dashboard & laporan (read-only)'],
        'student' => ['Murid Academy', 'Murid - portal Academy milik sendiri'],
        'coach' => ['Coach', 'Pelatih — jadwal & sesi milik sendiri'],
        self::STAFF_ROLE => ['Karyawan', 'Karyawan — absen lewat HRIS, tanpa akses Team'],
    ];

    /**
     * Permission default per peran sistem (matriks docs/02). Owner = semua.
     *
     * @return list<string>
     */
    public static function defaultsFor(string $role): array
    {
        $all = array_keys(self::CATALOG);

        return match ($role) {
            'owner' => $all,
            'manager' => array_values(array_diff($all, [
                'academy.portal',
                'coach-session.view-own',
                'coach-session.complete-own',
                'settings.investment',
                'settings.revenue-recognition',
                'user.manage',
                'role.manage',
            ])),
            'student' => ['academy.access', 'academy.portal'],
            self::STAFF_ROLE => ['attendance.self'],
            'cashier' => [
                'academy.access',
                'academy.view',
                'academy.finance',
                'dashboard.view',
                'reservation.view',
                'reservation.create',
                'reservation.update',
                'reservation.cancel',
                'inventory.view',
                'inventory.move',
                'community.view',
                'community.manage',
                'community.play',
                'community.contact',
                'community.analytics',
                'customer.view',
                'customer.manage',
                'coach.view',
                'coach-session.view-all',
                'coach-session.manage',
                'event.view',
                'member.view',
                'member.manage',
                'member.renew',
                'income.create-basic',
                'attendance.self',
            ],
            'investor' => [
                'academy.access',
                'dashboard.view',
                'dashboard.view-financials',
                'investment.view',
                'investment.view-reports',
                'event.view',
                'partnership.view',
                'income.view',
                'expense.view',
                'report.view',
                'report.export',
            ],
            'coach' => [
                'academy.access',
                'academy.teach',
                'coach-session.view-own',
                'coach-session.complete-own',
            ],
            default => [],
        };
    }

    /**
     * Preset izin grup Academy untuk Kelola User (BR-132). Hanya izin grup Academy;
     * izin grup lain tidak disentuh saat preset dipakai.
     *
     * @var array<string, array{label: string, hint: string, permissions: list<string>}>
     */
    public const array ACADEMY_PRESETS = [
        'student' => ['label' => 'Murid', 'hint' => 'Membuka portal murid: jadwal, progres, dan data dirinya sendiri.', 'permissions' => ['academy.access', 'academy.portal']],
        'coach' => ['label' => 'Coach', 'hint' => 'Membuka Academy untuk absen dan menilai kelas yang ia ajar.', 'permissions' => ['academy.access', 'academy.teach']],
        'admin' => ['label' => 'Admin Academy', 'hint' => 'Mengelola program, kelas, murid, paket, turnamen, dan pembayaran.', 'permissions' => ['academy.access', 'academy.view', 'academy.manage', 'academy.teach', 'academy.finance']],
    ];

    /**
     * Sebutan peran Academy dari izin efektif akun; null bila tidak punya akses Academy.
     *
     * @param  list<string>  $permissions
     */
    public static function academyLabel(array $permissions): ?string
    {
        $has = fn (string $p): bool => in_array($p, $permissions, true);

        return match (true) {
            ! $has('academy.access') => null,
            $has('academy.manage') => 'Admin Academy',
            $has('academy.finance') => 'Keuangan Academy',
            $has('academy.teach') => 'Coach',
            $has('academy.portal') => 'Murid',
            $has('academy.view') => 'Pengamat Academy',
            default => 'Akses Academy',
        };
    }

    /**
     * Grup izin untuk layar centang (Peran & Izin, Kelola User). Label dari database bila sudah diubah.
     *
     * @return list<array{key: string, label: string, permissions: list<array{name: string, label: string}>}>
     */
    public static function groupsForUi(): array
    {
        $labels = Permission::query()->pluck('label', 'name');
        $groups = [];
        foreach (self::GROUPS as $key => $label) {
            $items = [];
            foreach (self::CATALOG as $name => [$group, $default]) {
                if ($group === $key) {
                    $items[] = ['name' => $name, 'label' => (string) ($labels[$name] ?? $default)];
                }
            }
            $groups[] = ['key' => $key, 'label' => $label, 'permissions' => $items];
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::CATALOG);
    }
}
