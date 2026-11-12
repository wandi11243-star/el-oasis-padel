<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ReportExport> */
class ReportExportFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory(), 'from' => '2026-11-01', 'to' => '2026-11-30', 'status' => 'queued', 'sheets' => ['Reservasi', 'Pendapatan', 'Pengeluaran', 'Ringkasan Bulanan']];
    }
}
