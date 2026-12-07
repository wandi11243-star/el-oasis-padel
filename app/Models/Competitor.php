<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Kompetitor padel di sekitar El Oasis (BR-127). Harga dalam Rupiah per jam per lapangan.
 *
 * @property int $id
 * @property string $name
 * @property string $status
 * @property string|null $area
 * @property string|null $address
 * @property string|null $maps_url
 * @property float|null $distance_km
 * @property int|null $courts_count
 * @property string|null $court_type
 * @property string|null $open_time
 * @property string|null $close_time
 * @property int|null $offpeak_price
 * @property int|null $peak_price
 * @property list<string>|null $facilities
 * @property string|null $phone
 * @property string|null $instagram
 * @property string|null $website
 * @property Carbon|null $opened_on
 * @property Carbon|null $checked_on
 * @property list<string>|null $membership_promos
 * @property list<array{name: string, price_per_session: int|null}>|null $membership_coaches
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Competitor extends Model
{
    use LogsActivity;

    /** @var list<string> */
    public const array STATUSES = ['operating', 'coming_soon', 'closed'];

    /** @var list<string> */
    public const array COURT_TYPES = ['indoor', 'outdoor', 'mixed'];

    /** @var list<string> */
    public const array FACILITIES = ['racket_rental', 'coaching', 'cafe', 'parking', 'shower', 'shop', 'prayer_room', 'tournament'];

    protected $fillable = [
        'name', 'status', 'area', 'address', 'maps_url', 'distance_km', 'courts_count', 'court_type',
        'open_time', 'close_time', 'offpeak_price', 'peak_price', 'facilities', 'phone', 'instagram',
        'website', 'opened_on', 'checked_on', 'membership_promos', 'membership_coaches', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'float',
            'courts_count' => 'integer',
            'offpeak_price' => 'integer',
            'peak_price' => 'integer',
            'facilities' => 'array',
            'membership_promos' => 'array',
            'membership_coaches' => 'array',
            'opened_on' => 'date',
            'checked_on' => 'date',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('competitor')->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
