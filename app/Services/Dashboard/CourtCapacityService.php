<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Models\Court;
use App\Models\CourtBlock;
use App\Settings\ClubSettings;
use Carbon\CarbonInterface;

final class CourtCapacityService
{
    public function __construct(private readonly ClubSettings $settings) {}

    /** @return array<string, int> Tanggal => kapasitas jam, setelah blokir (BR-55). */
    public function daily(CarbonInterface $start, CarbonInterface $end): array
    {
        $courtIds = Court::query()->active()->pluck('id');
        $base = $courtIds->count() * $this->settings->operatingHours();
        $days = [];
        for ($date = $start->toImmutable()->startOfDay(); $date->lte($end); $date = $date->addDay()) {
            $days[$date->toDateString()] = $base;
        }

        $blocks = CourtBlock::query()->whereIn('court_id', $courtIds)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])->get();
        $occupied = [];
        foreach ($blocks as $block) {
            $date = $block->date->toDateString();
            for ($hour = max($block->start_hour, $this->settings->open_hour); $hour < min($block->end_hour, $this->settings->close_hour); $hour++) {
                $key = $date.'-'.$block->court_id.'-'.$hour;
                if (! isset($occupied[$key])) {
                    $occupied[$key] = true;
                    $days[$date]--;
                }
            }
        }

        return $days;
    }
}
