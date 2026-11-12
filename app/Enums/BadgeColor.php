<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Warna badge status di UI (mengikuti prototype):
 * success = hijau, warning = kuning, danger = merah, muted = abu, info = biru.
 */
enum BadgeColor: string
{
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';
    case Muted = 'muted';
    case Info = 'info';
}
