<?php

declare(strict_types=1);

namespace App\Services\Communities;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CommunityFollowUpService
{
    /** @param list<array<string, mixed>> $rows
     * @return list<array{id: int, name: string, priority: int, message: string}>
     */
    public function alerts(array $rows, bool $canReadContacts): array
    {
        $today = CarbonImmutable::today('Asia/Jakarta');
        $contacts = $canReadContacts
            ? DB::table('community_contacts')->whereIn('community_id', array_column($rows, 'id'))
                ->orderByDesc('contacted_on')->get()->groupBy('community_id')
            : collect();

        $alerts = [];
        foreach ($rows as $row) {
            $add = static function (int $priority, string $message) use (&$alerts, $row): void {
                $alerts[] = ['id' => $row['id'], 'name' => $row['name'], 'priority' => $priority, 'message' => $message];
            };
            if ($row['status'] === 'Lama tidak main') {
                $add(1, "Terakhir main {$row['days_since']} hari lalu.");
            }
            if ($row['status'] === 'Telat dari pola') {
                $add(2, "Biasanya main tiap ±{$row['average_gap']} hari, sekarang sudah {$row['days_since']} hari.");
            }
            if ($row['total'] >= 4 && $row['top_share'] >= 0.8) {
                $share = round($row['top_share'] * 100);
                $add(2, "{$share}% booking hanya lewat {$row['top_booker']}.");
            }
            if ($row['total'] >= 4 && $row['historic_promo_share'] >= 0.7) {
                $share = round($row['historic_promo_share'] * 100);
                $add(2, "{$share}% main pakai promo.");
            }
            if (! $canReadContacts) {
                continue;
            }
            $history = $contacts->get($row['id'], collect());
            foreach ($history as $contact) {
                if (! $contact->next_action_done && $contact->next_action_on !== null && $contact->next_action_on <= $today->toDateString()) {
                    $add(1, "Tindak lanjut {$contact->next_action_on}: {$contact->next_action}.");
                }
            }
            if ($row['relationship_status'] === 'prospek') {
                $last = $history->first()?->contacted_on;
                if ($last === null) {
                    $add(3, 'Prospek, belum pernah dihubungi.');
                } else {
                    $since = (int) CarbonImmutable::parse($last, 'Asia/Jakarta')->diffInDays($today);
                    if ($since > 21) {
                        $add(3, "Prospek, terakhir dihubungi {$since} hari lalu.");
                    }
                }
            }
        }

        usort($alerts, fn ($left, $right) => [$left['priority'], $left['name'], $left['id']] <=> [$right['priority'], $right['name'], $right['id']]);

        return array_slice($alerts, 0, 10);
    }
}
