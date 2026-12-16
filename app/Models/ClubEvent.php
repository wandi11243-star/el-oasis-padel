<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\PostsToLedger;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\EventVisibility;
use App\Models\Concerns\HasFinancialPostings;
use Database\Factories\ClubEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Event & turnamen (M5, ADR-010). Posting keuangan manual (BR-33).
 *
 * @property int $id
 * @property string $name
 * @property EventType $type
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property int $target_participants
 * @property int|null $registration_fee
 * @property int $registered_count
 * @property int $budget
 * @property int $actual_cost
 * @property string|null $sponsor
 * @property string|null $description
 * @property string|null $poster_path
 * @property EventStatus $status
 * @property int|null $created_by
 * @property array<int,int>|null $court_ids
 * @property int|null $start_hour
 * @property int|null $end_hour
 * @property string $audience
 * @property EventVisibility $visibility
 * @property string|null $client_name
 * @property string|null $client_phone
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ClubEvent extends Model implements PostsToLedger
{
    /** @use HasFactory<ClubEventFactory> */
    use HasFactory, HasFinancialPostings, LogsActivity;

    protected $fillable = [
        'name', 'type', 'start_date', 'end_date', 'target_participants', 'registration_fee',
        'registered_count', 'budget', 'actual_cost', 'sponsor', 'description', 'status', 'created_by',
        'court_ids', 'start_hour', 'end_hour', 'audience', 'visibility', 'client_name', 'client_phone',
    ];

    protected $attributes = ['visibility' => 'public'];

    /** @return HasOne<AcademyTournament, $this> */
    public function academyTournament(): HasOne
    {
        return $this->hasOne(AcademyTournament::class);
    }

    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'status' => EventStatus::class,
            'visibility' => EventVisibility::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'target_participants' => 'integer',
            'registration_fee' => 'integer',
            'registered_count' => 'integer',
            'budget' => 'integer',
            'actual_cost' => 'integer',
            'court_ids' => 'array', 'start_hour' => 'integer', 'end_hour' => 'integer',
        ];
    }

    /** Keterangan blokir lapangan; nama acara internal/private tidak ikut tampil di jadwal (BR-139). */
    public function blockReason(): string
    {
        return match ($this->visibility) {
            EventVisibility::Public => 'Event · '.$this->name,
            EventVisibility::Internal => 'Event internal',
            EventVisibility::Private => 'Event private',
        };
    }

    /** Proyeksi masuk = pendaftar × biaya (BR-33). */
    public function projectedIncome(): int
    {
        return $this->registered_count * ($this->registration_fee ?? 0);
    }

    /** Biaya dari pengeluaran aktual, bukan anggaran (BR-33). */
    public function effectiveCost(): int
    {
        return (int) $this->financeEntries()->where('type', 'expense')->sum('amount');
    }

    /** @return HasMany<EventFinanceEntry,$this> */
    public function financeEntries(): HasMany
    {
        return $this->hasMany(EventFinanceEntry::class);
    }

    /**
     * Alamat poster. File upload hanya ada di folder publik Team, sedangkan
     * Academy dan website memakai folder publik sendiri, jadi alamatnya selalu
     * diarahkan ke host Team bila TEAM_URL diisi.
     */
    public function posterUrl(): ?string
    {
        if ($this->poster_path === null) {
            return null;
        }

        $path = Storage::disk('public_uploads')->url($this->poster_path);
        $team = config('academy.team_url');

        return is_string($team) && $team !== '' && str_starts_with($path, '/')
            ? rtrim($team, '/').$path
            : $path;
    }

    public function financialSourceLabel(): string
    {
        return 'Event '.$this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('event')
            ->logOnly(['name', 'start_date', 'end_date', 'registered_count', 'registration_fee', 'budget', 'actual_cost', 'status', 'court_ids', 'start_hour', 'end_hour', 'audience', 'visibility', 'client_name', 'poster_path'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
