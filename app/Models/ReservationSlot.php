<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu jam lapangan yang dipakai reservasi. UNIQUE(court_id, date, hour)
 * menjamin tidak ada double-booking walau 2 kasir menyimpan bersamaan (BR-12).
 *
 * @property int $id
 * @property int $reservation_id
 * @property int $court_id
 * @property Carbon $date
 * @property int $hour
 */
class ReservationSlot extends Model
{
    public $timestamps = false;

    protected $fillable = ['reservation_id', 'court_id', 'date', 'hour'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'hour' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
