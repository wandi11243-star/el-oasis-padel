<?php

declare(strict_types=1);

namespace App\Authorization;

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
    /**
     * Grup (modul) → label tampil, sesuai urutan checklist di halaman Peran & Izin.
     *
     * @var array<string, string>
     */
    public const array GROUPS = [
        'dashboard' => 'Dashboard',
        'reservation' => 'Reservasi',
        'customer' => 'Pelanggan',
        'coach' => 'Coach',
        'event' => 'Event & Turnamen',
        'partnership' => 'Promo & Partner',
        'member' => 'Member',
        'finance' => 'Keuangan',
        'employee' => 'Karyawan',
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
        'dashboard.view-financials' => ['dashboard', 'Lihat data keuangan, BEP & ROI di dashboard'],

        'reservation.view' => ['reservation', 'Lihat jadwal & daftar reservasi'],
        'reservation.create' => ['reservation', 'Buat reservasi'],
        'reservation.update' => ['reservation', 'Ubah reservasi & catat pembayaran'],
        'reservation.cancel' => ['reservation', 'Batalkan reservasi'],
        'reservation.delete' => ['reservation', 'Hapus reservasi permanen'],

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
        'coach' => ['Coach', 'Pelatih — jadwal & sesi milik sendiri'],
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
                'coach-session.view-own',
                'coach-session.complete-own',
                'settings.investment',
                'settings.revenue-recognition',
                'user.manage',
                'role.manage',
            ])),
            'cashier' => [
                'dashboard.view',
                'reservation.view',
                'reservation.create',
                'reservation.update',
                'reservation.cancel',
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
            ],
            'investor' => [
                'dashboard.view',
                'dashboard.view-financials',
                'event.view',
                'partnership.view',
                'income.view',
                'expense.view',
                'report.view',
                'report.export',
            ],
            'coach' => [
                'coach-session.view-own',
                'coach-session.complete-own',
            ],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        return array_keys(self::CATALOG);
    }
}
