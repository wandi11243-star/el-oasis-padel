<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CoachLevel;
use App\Enums\CoachSessionStatus;
use Database\Factories\CoachFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Coach (M4). rate = tarif ke customer/jam, fee = bagian coach/jam (biaya klub).
 *
 * @property int $id
 * @property int|null $user_id akun login coach (scope "sesi milik sendiri")
 * @property string $name
 * @property string|null $specialization
 * @property CoachLevel $level
 * @property string|null $phone
 * @property int $rate_per_hour
 * @property int|null $rate_per_participant_session
 * @property int $fee_per_hour
 * @property string|null $available_days
 * @property string|null $available_hours
 * @property string|null $bio
 * @property string|null $photo_path
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
class Coach extends Model
{
    /** @use HasFactory<CoachFactory> */
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id', 'name', 'specialization', 'level', 'phone', 'rate_per_hour', 'fee_per_hour',
        'available_days', 'available_hours', 'bio', 'photo_path', 'is_active', 'rate_per_participant_session',
    ];

    protected function casts(): array
    {
        return [
            'level' => CoachLevel::class,
            'rate_per_hour' => 'integer',
            'rate_per_participant_session' => 'integer',
            'fee_per_hour' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CoachSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(CoachSession::class);
    }

    /**
     * @return HasMany<CoachSession, $this>
     */
    public function upcomingSessions(): HasMany
    {
        return $this->sessions()->where('date', '>=', today()->toDateString())
            ->where('status', CoachSessionStatus::Scheduled)
            ->orderBy('date')->orderBy('start_hour')->orderBy('id')->limit(5);
    }

    /** @return HasMany<CoachSession, $this> */
    public function recentSessions(): HasMany
    {
        return $this->sessions()->where(fn ($query) => $query->where('date', '<', today()->toDateString())
            ->orWhere('status', '!=', CoachSessionStatus::Scheduled))
            ->orderByDesc('date')->orderByDesc('start_hour')->orderByDesc('id')->limit(5);
    }

    /**
     * @param  Builder<Coach>  $query
     * @return Builder<Coach>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function marginPerHour(): int
    {
        return $this->rate_per_hour - $this->fee_per_hour;
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public_uploads')->url($this->photo_path) : null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('coach')
            ->logOnly(['name', 'level', 'rate_per_hour', 'rate_per_participant_session', 'fee_per_hour', 'is_active', 'user_id'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
