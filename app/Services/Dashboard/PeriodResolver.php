<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Reservation;
use App\Models\Transaction;
use Carbon\CarbonImmutable;

/**
 * Filter periode dashboard → Period (docs/04 BR-50, BR-51).
 */
final class PeriodResolver
{
    private const array MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    private const array MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    private const array DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    public function resolve(string $type, ?string $date, ?int $month, ?int $year): Period
    {
        $anchor = $date ? CarbonImmutable::parse($date) : $this->latestDataDate();
        $year ??= $anchor->year;
        $month ??= $anchor->month;

        return match ($type) {
            'daily' => new Period('daily', $anchor->startOfDay(), $anchor->startOfDay(), sprintf(
                'Harian — %s, %d %s %d', self::DAYS[$anchor->dayOfWeek], $anchor->day, self::MONTHS[$anchor->month - 1], $anchor->year,
            )),
            'weekly' => $this->weekly($anchor),
            'yearly' => new Period(
                'yearly',
                CarbonImmutable::create($year, 1, 1)->startOfDay(),
                CarbonImmutable::create($year, 12, 31)->startOfDay(),
                "Tahunan — {$year}",
            ),
            default => new Period(
                'monthly',
                CarbonImmutable::create($year, $month, 1)->startOfDay(),
                CarbonImmutable::create($year, $month, 1)->endOfMonth()->startOfDay(),
                sprintf('Bulanan — %s %d', self::MONTHS[$month - 1], $year),
            ),
        };
    }

    /**
     * BR-51: default = tanggal data terakhir (reservasi/transaksi), atau hari ini.
     */
    public function latestDataDate(): CarbonImmutable
    {
        $latest = collect([
            Reservation::query()->max('date'),
            Transaction::query()->max('date'),
        ])->filter()->max();

        return $latest ? CarbonImmutable::parse((string) $latest) : CarbonImmutable::today();
    }

    public static function shortMonth(int $month): string
    {
        return self::MONTHS_SHORT[$month - 1];
    }

    private function weekly(CarbonImmutable $anchor): Period
    {
        $start = $anchor->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $end = $start->addDays(6);

        return new Period('weekly', $start, $end, sprintf(
            'Mingguan — %d %s s/d %d %s %d',
            $start->day, self::MONTHS_SHORT[$start->month - 1],
            $end->day, self::MONTHS_SHORT[$end->month - 1], $end->year,
        ));
    }
}
