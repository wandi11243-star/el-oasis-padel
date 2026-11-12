<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Authorization\Permissions;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Sinkronisasi permission & peran sistem dari App\Authorization\Permissions.
 * Aman dijalankan berulang (idempoten) dan TIDAK menimpa kustomisasi Owner:
 * - peran sistem baru → diberi permission default;
 * - permission baru → ditambahkan ke peran sistem yang default-nya memuatnya;
 * - permission lama yang dicabut Owner dari suatu peran tidak dikembalikan.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $newPermissions = [];

        foreach (Permissions::CATALOG as $name => [$group, $label]) {
            $permission = Permission::query()->firstOrNew(['name' => $name, 'guard_name' => 'web']);
            if (! $permission->exists) {
                $newPermissions[] = $name;
            }
            $permission->fill(['group' => $group, 'label' => $label])->save();
        }

        foreach (Permissions::SYSTEM_ROLES as $slug => [$label, $description]) {
            $role = Role::query()->firstOrNew(['name' => $slug, 'guard_name' => 'web']);
            $isNew = ! $role->exists;
            $role->fill(['label' => $label, 'description' => $description, 'is_system' => true])->save();

            $defaults = Permissions::defaultsFor($slug);

            $role->givePermissionTo(
                $isNew ? $defaults : array_values(array_intersect($defaults, $newPermissions)),
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
