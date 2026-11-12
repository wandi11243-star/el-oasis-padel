<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * Permission. Dibuat hanya oleh RolesAndPermissionsSeeder dari App\Authorization\Permissions.
 *
 * @property int $id
 * @property string $name mis. "reservation.create"
 * @property string|null $group modul, mis. "reservation"
 * @property string|null $label
 * @property string $guard_name
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Permission extends SpatiePermission
{
    protected $fillable = ['name', 'group', 'label', 'guard_name'];
}
