<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Legacy\ImportLegacyBackup as ImportAction;
use App\Models\User;
use App\Services\Reports\ReportFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportLegacyBackup extends Command
{
    protected $signature = 'eloasis:import-legacy {path : File backup JSON prototype} {--dry-run : Validasi dan simulasi tanpa menyimpan} {--user= : ID akun pelaksana yang aktif dan berizin}';

    protected $description = 'Impor sekali backup JSON prototype ke database operasional kosong.';

    public function handle(ImportAction $action): int
    {
        $id = filter_var($this->option('user'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $by = $id !== false ? User::query()->find($id) : null;
        if (! $by) {
            $this->error('Tentukan --user=ID akun pelaksana yang aktif dan berizin.');

            return self::FAILURE;
        }
        try {
            $result = $action->handle((string) $this->argument('path'), $by, (bool) $this->option('dry-run'));
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->error($field.': '.implode(' ', $messages));
            }

            return self::FAILURE;
        } catch (AuthorizationException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            report($e);
            $this->error('Impor tidak selesai. Periksa log aplikasi dan status penanda impor.');

            return self::FAILURE;
        }
        $this->info($this->option('dry-run') ? 'Simulasi selesai; tidak ada data impor yang disimpan.' : 'Impor selesai.');
        $labels = ['tarif' => 'Slot tarif', 'employees' => 'Karyawan', 'resv' => 'Reservasi lama', 'income' => 'Baris pendapatan lama', 'expense' => 'Baris pengeluaran lama', 'coaches' => 'Coach', 'coachBookings' => 'Sesi coach', 'events' => 'Event', 'promos' => 'Promo & partner', 'members' => 'Member', 'customers' => 'Pelanggan', 'reservations_total' => 'Total reservasi (termasuk sesi)'];
        $this->table(['Modul', 'Jumlah'], collect($result['counts'])->map(fn (int $count, string $key) => [$labels[$key], $count])->values()->all());
        $this->line('Transaksi link diabaikan dan sumber disinkronkan: '.$result['ignored_linked']);
        $this->line('Omset prototype: '.ReportFormatter::rupiah($result['old_revenue']));
        $this->line('Omset hasil impor: '.ReportFormatter::rupiah($result['new_revenue']));
        $this->line('Selisih omset: '.ReportFormatter::rupiah($result['difference']));
        $this->line('PIN/log lama tidak diimpor; metode Lunas memakai Lainnya, tanggal pembayaran memakai tanggal main.');

        return self::SUCCESS;
    }
}
