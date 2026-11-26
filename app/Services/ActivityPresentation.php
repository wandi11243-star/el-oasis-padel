<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

final class ActivityPresentation
{
    private const array EVENTS = [
        'created' => ['Dibuat', 'success'],
        'updated' => ['Diubah', 'info'],
        'deleted' => ['Dihapus', 'danger'],
        'login' => ['Masuk', 'muted'],
        'logout' => ['Keluar', 'muted'],
        'schedule_synced' => ['Jadwal disinkronkan', 'info'],
        'blocked' => ['Jadwal diblokir', 'warning'],
        'unblocked' => ['Blokir dibuka', 'info'],
        'completed' => ['Diselesaikan', 'success'],
        'cancelled' => ['Dibatalkan', 'danger'],
        'posted' => ['Dicatat ke keuangan', 'success'],
        'export' => ['Ekspor diminta', 'info'],
        'download' => ['Diunduh', 'info'],
        'registered' => ['Didaftarkan', 'success'],
        'renewed' => ['Diperpanjang', 'success'],
        'role' => ['Peran diubah', 'info'],
        'permissions' => ['Izin diperbarui', 'info'],
        'restored' => ['Dipulihkan', 'success'],
        'attendance_updated' => ['Kehadiran diperbarui', 'info'],
        'finance_reconciled' => ['Keuangan direkonsiliasi', 'info'],
        'recurring_created' => ['Jadwal berulang dibuat', 'success'],
        'imported' => ['Data diimpor', 'info'],
        'seeded' => ['Data contoh dimuat', 'info'],
        'reminders_sent' => ['Pengingat dibuat', 'info'],
    ];

    private const array LABELS = [
        'auth' => 'Akun', 'user' => 'User', 'role' => 'Peran', 'permission' => 'Izin',
        'reservation' => 'Reservasi', 'club_event' => 'Event', 'event' => 'Event',
        'event_finance_entry' => 'Keuangan event', 'coach' => 'Coach', 'coach_session' => 'Sesi Coach',
        'community' => 'Komunitas', 'customer' => 'Pelanggan', 'member' => 'Member',
        'membership_period' => 'Periode member', 'partnership' => 'Promo & Partner',
        'employee' => 'Karyawan', 'payroll' => 'Payroll', 'payroll_run' => 'Payroll',
        'court' => 'Lapangan', 'court_block' => 'Blokir lapangan', 'price_slot' => 'Tarif',
        'holiday' => 'Hari libur', 'transaction' => 'Transaksi', 'transaction_category' => 'Kategori transaksi',
        'settings' => 'Pengaturan', 'report' => 'Laporan', 'report_export' => 'Ekspor laporan',
        'inventory' => 'Inventaris', 'inventory_item' => 'Barang inventaris', 'academy' => 'Academy',
        'legacy_import' => 'Impor data', 'legacy_import_run' => 'Impor data',
        'notification' => 'Notifikasi', 'demo' => 'Data contoh',
    ];

    /** @return array{label: string, color: string} */
    public function event(?string $event): array
    {
        [$label, $color] = self::EVENTS[$event ?? ''] ?? ['Aktivitas tercatat', 'muted'];

        return ['label' => $label, 'color' => $color];
    }

    public function label(?string $key): string
    {
        return self::LABELS[$key ?? ''] ?? 'Lainnya';
    }

    /**
     * @param  Collection<int, Activity>  $activities
     * @return array<int, string>
     */
    public function subjects(Collection $activities): array
    {
        $result = [];
        $types = Relation::morphMap();

        foreach ($activities->whereNotNull('subject_id')->groupBy('subject_type') as $type => $rows) {
            $alias = array_search($type, $types, true) ?: $type;
            $class = $types[$alias] ?? null;
            $subjects = $class !== null && is_subclass_of($class, Model::class)
                ? $class::query()->whereKey($rows->pluck('subject_id')->all())->get()->keyBy(fn (Model $model): string => (string) $model->getKey())
                : collect();

            foreach ($rows as $row) {
                $attributes = $subjects->get($row->subject_id)?->getAttributes() ?? [];
                $changes = $row->changes();
                $snapshot = $changes->get('attributes', []) + $changes->get('old', []);
                $name = $this->name($attributes + $snapshot) ?? '#'.$row->subject_id;
                $result[$row->id] = $this->label((string) $alias).' · '.$name;
            }
        }

        return $result;
    }

    /** @param  array<string, mixed>  $attributes */
    private function name(array $attributes): ?string
    {
        foreach (['name', 'title', 'code', 'period', 'label'] as $field) {
            $value = $attributes[$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return null;
    }
}
