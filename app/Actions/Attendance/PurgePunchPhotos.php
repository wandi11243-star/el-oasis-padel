<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\AttendancePunch;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * HRIS H5: hapus foto absen yang lebih lama dari N bulan (docs/25 §11,
 * keputusan 6 bulan). Catatan jam, lokasi, dan status tetap disimpan.
 */
final class PurgePunchPhotos
{
    public const array MONTHS = [6, 12, 24];

    /** @return Builder<AttendancePunch> */
    public function query(int $months): Builder
    {
        return AttendancePunch::query()->whereNotNull('photo_path')
            ->where('punched_at', '<', CarbonImmutable::now()->subMonths($months)->startOfDay());
    }

    /** @return array<int, int> bulan → jumlah foto */
    public function preview(): array
    {
        $out = [];
        foreach (self::MONTHS as $m) {
            $out[$m] = $this->query($m)->count();
        }

        return $out;
    }

    public function handle(int $months, User $by): int
    {
        $deleted = 0;
        $this->query($months)->orderBy('id')->chunkById(200, function ($rows) use (&$deleted): void {
            foreach ($rows as $punch) {
                /** @var AttendancePunch $punch */
                Storage::disk('local')->delete((string) $punch->photo_path);
                $punch->forceFill(['photo_path' => null])->save();
                $deleted++;
            }
        });

        activity('attendance')->causedBy($by)->event('photos_purged')
            ->withProperties(['months' => $months, 'count' => $deleted])
            ->log("Menghapus {$deleted} foto absen lebih lama dari {$months} bulan");

        return $deleted;
    }
}
