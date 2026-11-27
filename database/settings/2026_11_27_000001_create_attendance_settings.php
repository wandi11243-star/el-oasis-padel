<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * HRIS H1 (docs/25 §6, §8). Bawaan mengikuti HRIS Laksamana, radius 30 m
 * keputusan pengguna. Lokasi klub kosong sampai diatur admin.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('attendance.venue_lat', null);
        $this->migrator->add('attendance.venue_lng', null);
        $this->migrator->add('attendance.radius_m', 30);
        $this->migrator->add('attendance.max_accuracy_m', 100);
        $this->migrator->add('attendance.early_window_minutes', 180);
        $this->migrator->add('attendance.late_tolerance_minutes', 5);
        $this->migrator->add('attendance.late_clock_out_minutes', 180);
        $this->migrator->add('attendance.face_threshold', 0.637);
    }
};
