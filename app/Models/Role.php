<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Peran user. Enam peran sistem (is_system) di-seed dari App\Authorization\Permissions;
 * Owner bisa menambah peran custom lewat UI (ADR-014).
 *
 * @property int $id
 * @property string $name slug, mis. "cashier"
 * @property string|null $label nama tampil, mis. "Kasir"
 * @property string|null $description
 * @property bool $is_system
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Role extends SpatieRole
{
    use LogsActivity;

    /** Satu-satunya nama peran yang boleh dicek di kode (Gate::before). */
    public const string OWNER = 'owner';

    protected $fillable = ['name', 'label', 'description', 'is_system', 'guard_name'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    public function displayName(): string
    {
        return $this->label ?? $this->name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('role')
            ->logOnly(['name', 'label', 'description'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
