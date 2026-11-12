<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\CourtFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Lapangan padel. Nonaktif = tidak tampil di jadwal & tidak dihitung kapasitas.
 *
 * @property int $id
 * @property string $name
 * @property string|null $type
 * @property bool $is_active
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Court extends Model
{
    /** @use HasFactory<CourtFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = ['name', 'type', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<Court>  $query
     * @return Builder<Court>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<Court>  $query
     * @return Builder<Court>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('settings')
            ->logOnly(['name', 'type', 'is_active', 'sort_order'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
