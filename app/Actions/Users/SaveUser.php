<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\Role;
use App\Models\User;
use App\Settings\AccountSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * M12 — buat/ubah akun user + tetapkan SATU peran (docs/02) dan, bila dikirim,
 * modul yang boleh dibuka akun ini (BR-130).
 * Menjaga invarian: selalu ada minimal satu Owner aktif.
 */
final class SaveUser
{
    /**
     * `permissions` = izin efektif yang diinginkan. Selisih dengan peran disimpan sebagai
     * izin tambahan (direct permission) dan izin dicabut (`denied_permissions`).
     * Tanpa `permissions`, akses khusus dipertahankan kecuali perannya berganti.
     *
     * Password kosong pada akun baru = password default (AccountSettings). Password yang
     * ditetapkan admin untuk akun orang lain wajib diganti saat login berikutnya (BR-131).
     *
     * @param  array{name: string, username: string, email: string|null, phone: string|null, role: string, password: string|null, permissions?: list<string>|null}  $data
     */
    public function handle(?User $user, array $data, User $by): User
    {
        return DB::transaction(function () use ($user, $data, $by): User {
            $isNew = $user === null;
            $user ??= new User;

            if (! $isNew && $user->isOwner() && $data['role'] !== Role::OWNER) {
                self::ensureAnotherActiveOwner($user);
            }

            $beforeAccess = $isNew ? [] : $user->permissionNames();

            $user->fill([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);

            $password = $data['password'] ?? null;
            if ($isNew && ! $password) {
                $password = app(AccountSettings::class)->default_password
                    ?? throw ValidationException::withMessages(['password' => __('Isi password awal, atau atur password default di Kelola User dahulu.')]);
            }
            if ($password) {
                $user->password = Hash::make($password);
                $user->must_change_password = ! $user->is($by);
            }

            if ($isNew) {
                $user->is_active = true;
                $user->forceFill(['email_verified_at' => now()]);
            }

            $user->save();

            $before = $user->roles()->value('name');
            $user->syncRoles([$data['role']]);

            if ($before !== $data['role']) {
                activity('user')->performedOn($user)->causedBy($by)->event('role')
                    ->withProperties(['old' => ['role' => $before], 'attributes' => ['role' => $data['role']]])
                    ->log("Menetapkan peran {$data['role']} untuk {$user->name}");
            }

            $wanted = $data['permissions'] ?? null;
            if ($data['role'] === Role::OWNER) {
                $this->applyAccess($user, [], []);
            } elseif ($wanted !== null) {
                /** @var list<string> $fromRole */
                $fromRole = Role::findByName($data['role'])->permissions->pluck('name')->all();
                $this->applyAccess($user, array_values(array_diff($wanted, $fromRole)), array_values(array_diff($fromRole, $wanted)));
            } elseif ($before !== $data['role']) {
                // Ganti peran tanpa daftar modul: mulai lagi dari bawaan peran baru.
                $this->applyAccess($user, [], []);
            }

            $user->unsetRelation('roles')->unsetRelation('permissions');
            $afterAccess = $user->permissionNames();
            $added = array_values(array_diff($afterAccess, $beforeAccess));
            $removed = array_values(array_diff($beforeAccess, $afterAccess));
            if (! $isNew && ($added !== [] || $removed !== [])) {
                activity('user')->performedOn($user)->causedBy($by)->event('access')
                    ->withProperties(['added' => $added, 'removed' => $removed])
                    ->log("Mengubah modul yang bisa dibuka {$user->name}");
            }

            return $user;
        });
    }

    /**
     * @param  list<string>  $extra
     * @param  list<string>  $denied
     */
    private function applyAccess(User $user, array $extra, array $denied): void
    {
        sort($denied);
        $user->syncPermissions($extra);
        $user->forceFill(['denied_permissions' => $denied === [] ? null : $denied])->save();
    }

    public static function ensureAnotherActiveOwner(User $user): void
    {
        $others = User::role(Role::OWNER)->where('is_active', true)->whereKeyNot($user->id)->count();

        if ($others === 0) {
            throw ValidationException::withMessages([
                'role' => __('Harus ada minimal satu Owner aktif.'),
            ]);
        }
    }
}
