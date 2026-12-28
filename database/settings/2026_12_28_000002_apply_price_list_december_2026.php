<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Price list El Oasis Desember 2026 (permintaan pengguna 28 Desember 2026).
 * Hanya diterapkan bila tarif masih tarif awal pemasangan, agar tarif yang
 * sudah diubah sendiri tidak tertimpa: slot baru, tutup pukul 24.00, dan
 * promo pre-opening 20% menyala.
 */
return new class extends SettingsMigration
{
    private const OLD = [[6, 10, 150000, 200000], [10, 15, 120000, 150000], [15, 18, 180000, 250000], [18, 23, 250000, 300000]];

    private const NEW = [
        ['Pagi', 6, 12, 200000, 200000],
        ['Siang', 12, 17, 250000, 250000],
        ['Prime time', 17, 22, 325000, 350000],
        ['Malam', 22, 24, 200000, 200000],
    ];

    public function up(): void
    {
        $current = DB::table('price_slots')->orderBy('start_hour')->get(['start_hour', 'end_hour', 'weekday_price', 'weekend_price'])
            ->map(fn (object $s): array => [(int) $s->start_hour, (int) $s->end_hour, (int) $s->weekday_price, (int) $s->weekend_price])->all();
        if ($current !== self::OLD) {
            return;
        }

        DB::table('price_slots')->delete();
        $now = now();
        foreach (self::NEW as [$name, $start, $end, $weekday, $weekend]) {
            DB::table('price_slots')->insert(['name' => $name, 'start_hour' => $start, 'end_hour' => $end,
                'weekday_price' => $weekday, 'weekend_price' => $weekend, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->migrator->update('club.close_hour', fn (int $hour): int => max($hour, 24));
        $this->migrator->update('club.promo_enabled', fn (): bool => true);
    }

    public function down(): void
    {
        // Tarif tidak dikembalikan otomatis; ubah lewat Pengaturan → Tarif.
    }
};
