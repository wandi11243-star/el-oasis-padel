<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Pengaturan absensi HRIS (docs/25 §6, §8, BR-112).
 */
class AttendanceSettings extends Settings
{
    /** Titik pusat klub; null = belum diatur, pemeriksaan radius dilewati. */
    public ?float $venue_lat;

    public ?float $venue_lng;

    /** 30–2000 meter. */
    public int $radius_m;

    /** Akurasi GPS di atas ini dianggap di luar area. */
    public int $max_accuracy_m;

    /** Absen masuk sah mulai N menit sebelum shift. */
    public int $early_window_minutes;

    public int $late_tolerance_minutes;

    /** Pulang lewat dari jam selesai + N menit → menunggu persetujuan. */
    public int $late_clock_out_minutes;

    /** Jarak kosinus maksimum untuk wajah cocok (SFace). */
    public float $face_threshold;

    public static function group(): string
    {
        return 'attendance';
    }

    public function hasVenue(): bool
    {
        return $this->venue_lat !== null && $this->venue_lng !== null;
    }
}
