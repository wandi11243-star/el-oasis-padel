<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Keadaan pembayaran booking untuk tampilan (BR-114). Turunan, tidak
 * disimpan: status reservasi hanya membedakan DP/Lunas/Batal, sedangkan kasir
 * perlu membedakan "belum bayar sama sekali" dari "sudah DP".
 */
enum PaymentState: string
{
    use HasOptions;

    case Unpaid = 'unpaid';
    case Partial = 'partial';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum bayar',
            self::Partial => 'DP, belum lunas',
            self::Paid => 'Lunas',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): BadgeColor
    {
        return match ($this) {
            self::Unpaid => BadgeColor::Danger,
            self::Partial => BadgeColor::Warning,
            self::Paid => BadgeColor::Success,
            self::Cancelled => BadgeColor::Muted,
        };
    }
}
