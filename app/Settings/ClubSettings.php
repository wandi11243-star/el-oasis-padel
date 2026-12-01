<?php

declare(strict_types=1);

namespace App\Settings;

use App\Enums\RevenueRecognition;
use Spatie\LaravelSettings\Settings;
use Spatie\LaravelSettings\SettingsCasts\EnumCast;

/**
 * Pengaturan klub (docs/03 §ClubSettings). Uang = integer Rupiah.
 */
class ClubSettings extends Settings
{
    public string $club_name;

    /** Jam buka (0–23), inklusif. */
    public int $open_hour;

    /** Jam tutup (1–24), eksklusif: booking harus selesai ≤ jam ini. */
    public int $close_hour;

    public int $racket_price;

    public int $default_member_fee;

    /** BR-125: main gratis per bulan membership; 0 = tidak ada. */
    public int $member_free_plays;

    public int $investment_amount;

    /** Y-m-d */
    public string $operation_start_date;

    public int $target_monthly_revenue;

    public int $target_monthly_profit;

    /** BR-31, ADR-005 */
    public RevenueRecognition $revenue_recognition;

    public static function group(): string
    {
        return 'club';
    }

    /**
     * @return array<string, string>
     */
    public static function casts(): array
    {
        return [
            'revenue_recognition' => EnumCast::class.':'.RevenueRecognition::class,
        ];
    }

    /** Jumlah jam operasional per hari per lapangan. */
    public function operatingHours(): int
    {
        return max(0, $this->close_hour - $this->open_hour);
    }
}
