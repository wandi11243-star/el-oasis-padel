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
    /** BR-141: paket bawaan; harga = jam × Rp 325.000 (prime time) × (100% − diskon). */
    public const DEFAULT_MEMBER_PACKAGES = [
        ['hours' => 10, 'discount_percent' => 30, 'price' => 2275000],
        ['hours' => 20, 'discount_percent' => 50, 'price' => 3250000],
    ];

    /** BR-140: isi bawaan template follow-up trial. */
    public const DEFAULT_TRIAL_MESSAGE = "Halo {nama}, terima kasih sudah mencoba main padel di {klub} pada {tanggal}. Semoga pengalaman pertamanya menyenangkan!\n\nKalau ingin main lagi, kami siap bantu atur jadwal lapangan atau latihan bersama coach. Cukup balas chat ini ya. Sampai ketemu lagi di lapangan!";

    public string $club_name;

    /** Jam buka (0–23), inklusif. */
    public int $open_hour;

    /** Jam tutup (1–24), eksklusif: booking harus selesai ≤ jam ini. */
    public int $close_hour;

    public int $racket_price;

    // BR-141: paket member jam dibayar di muka, berlaku 1 bulan. Harga nominal
    // tetap; persen diskon hanya untuk ditampilkan.
    /** @phpstan-var list<array{hours: int, discount_percent: int, price: int}> */
    public array $member_packages;

    /** BR-142: promo otomatis atas sewa lapangan, mis. pre-opening. */
    public bool $promo_enabled;

    public int $promo_percent;

    public string $promo_label;

    public int $investment_amount;

    /** Y-m-d */
    public string $operation_start_date;

    public int $target_monthly_revenue;

    public int $target_monthly_profit;

    /** BR-31, ADR-005 */
    public RevenueRecognition $revenue_recognition;

    /** BR-140: template WhatsApp follow-up trial; {nama}, {tanggal}, {jam}, {lapangan}, {klub}. */
    public string $trial_follow_up_message;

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

    /** @return array{hours: int, discount_percent: int, price: int}|null */
    public function memberPackage(int $hours): ?array
    {
        foreach ($this->member_packages as $package) {
            if ((int) $package['hours'] === $hours) {
                return ['hours' => (int) $package['hours'], 'discount_percent' => (int) $package['discount_percent'], 'price' => (int) $package['price']];
            }
        }

        return null;
    }

    /** BR-142: persen promo yang berlaku sekarang; 0 bila mati. */
    public function activePromoPercent(): int
    {
        return $this->promo_enabled ? max(0, min(100, $this->promo_percent)) : 0;
    }

    /** Jumlah jam operasional per hari per lapangan. */
    public function operatingHours(): int
    {
        return max(0, $this->close_hour - $this->open_hour);
    }
}
