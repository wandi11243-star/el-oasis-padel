<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Authorization\Permissions;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M12b — Peran & Izin (F1-11b, ADR-014). Butuh `role.manage`.
 * - Peran sistem: tidak bisa dihapus/ganti slug; izin boleh diubah & di-reset.
 * - Owner: selalu semua akses, tidak bisa diedit.
 * - Permission TIDAK dibuat di sini (hanya lewat seeder/katalog kode).
 */
class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::query()->with('permissions:id,name')->withCount('users')
            ->orderByDesc('is_system')->orderBy('id')->get()
            ->map(fn (Role $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'label' => $r->displayName(),
                'description' => $r->description,
                'is_system' => $r->is_system,
                'is_owner' => $r->name === Role::OWNER,
                'users_count' => (int) $r->getAttribute('users_count'),
                'permissions' => $r->name === Role::OWNER ? Permissions::all() : $r->permissions->pluck('name')->values(),
            ]);

        $labels = Permission::query()->pluck('label', 'name');
        $groups = collect(Permissions::GROUPS)->map(fn (string $label, string $key): array => [
            'key' => $key,
            'label' => $label,
            'permissions' => collect(Permissions::CATALOG)
                ->filter(fn (array $def) => $def[0] === $key)
                ->map(fn (array $def, string $name) => ['name' => $name, 'label' => $labels[$name] ?? $def[1]])
                ->values(),
        ])->values();

        return Inertia::render('roles/Index', ['roles' => $roles, 'groups' => $groups]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $base = Str::slug($data['label']) ?: 'peran';
        $slug = $base;
        for ($i = 2; Role::query()->where('name', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        $role = Role::query()->create([
            'name' => $slug,
            'label' => $data['label'],
            'description' => $data['description'],
            'is_system' => false,
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($data['permissions']);
        $this->logPermissions($request, $role, [], $data['permissions']);

        return $this->toast(__('Peran :label dibuat.', ['label' => $role->label]));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->ensureEditable($role);
        $data = $this->validated($request, $role);

        $before = $this->permissionNames($role);
        $role->update(['label' => $data['label'], 'description' => $data['description']]);
        $role->syncPermissions($data['permissions']);
        $this->logPermissions($request, $role, $before, $data['permissions']);

        return $this->toast(__('Peran :label diperbarui.', ['label' => $role->label]));
    }

    public function reset(Request $request, Role $role): RedirectResponse
    {
        $this->ensureEditable($role);

        if (! $role->is_system) {
            throw ValidationException::withMessages(['role' => __('Hanya peran sistem yang punya izin default.')]);
        }

        $before = $this->permissionNames($role);
        $defaults = Permissions::defaultsFor($role->name);
        $role->syncPermissions($defaults);
        $this->logPermissions($request, $role, $before, $defaults);

        return $this->toast(__('Izin :label dikembalikan ke default.', ['label' => $role->displayName()]));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            throw ValidationException::withMessages(['role' => __('Peran sistem tidak bisa dihapus.')]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['role' => __('Peran masih dipakai user — pindahkan user dulu.')]);
        }

        $role->delete();

        return $this->toast(__('Peran dihapus.'), 'info');
    }

    /**
     * @return list<string>
     */
    private function permissionNames(Role $role): array
    {
        return array_values(array_map(strval(...), $role->permissions()->pluck('name')->all()));
    }

    private function ensureEditable(Role $role): void
    {
        if ($role->name === Role::OWNER) {
            throw ValidationException::withMessages(['role' => __('Peran Owner selalu punya semua akses dan tidak bisa diubah.')]);
        }
    }

    /**
     * @return array{label: string, description: string|null, permissions: list<string>}
     */
    private function validated(Request $request, ?Role $role = null): array
    {
        $request->validate([
            'label' => ['required', 'string', 'max:50', Rule::unique('roles', 'label')->ignore($role?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::all())],
        ], [], ['label' => 'nama peran']);

        /** @var list<string> $permissions */
        $permissions = array_values(array_unique($request->array('permissions')));

        return [
            'label' => $request->string('label')->trim()->toString(),
            'description' => $request->filled('description') ? $request->string('description')->toString() : null,
            'permissions' => $permissions,
        ];
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     */
    private function logPermissions(Request $request, Role $role, array $before, array $after): void
    {
        $added = array_values(array_diff($after, $before));
        $removed = array_values(array_diff($before, $after));

        if ($added === [] && $removed === []) {
            return;
        }

        /** @var User $by */
        $by = $request->user();
        activity('role')->performedOn($role)->causedBy($by)->event('permissions')
            ->withProperties(['attributes' => ['ditambah' => $added, 'dicabut' => $removed]])
            ->log("Mengubah izin peran {$role->displayName()}");
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
