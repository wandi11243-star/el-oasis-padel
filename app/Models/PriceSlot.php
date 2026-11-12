<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PriceSlotFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Slot tarif per jam per lapangan (BR-01). start_hour inklusif, end_hour eksklusif.
 *
 * @property int $id
 * @property string $name
 * @property int $start_hour
 * @property int $end_hour
 * @property int $weekday_price
 * @property int $weekend_price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class PriceSlot extends Model
{
    /** @use HasFactory<PriceSlotFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['name', 'start_hour', 'end_hour', 'weekday_price', 'weekend_price'];

    protected function casts(): array
    {
        return [
            'start_hour' => 'integer',
            'end_hour' => 'integer',
            'weekday_price' => 'integer',
            'weekend_price' => 'integer',
        ];
    }

    public function covers(int $hour): bool
    {
        return $hour >= $this->start_hour && $hour < $this->end_hour;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('settings')
            ->logOnly(['name', 'start_hour', 'end_hour', 'weekday_price', 'weekend_price'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
