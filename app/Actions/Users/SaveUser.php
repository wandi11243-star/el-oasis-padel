<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * M12 — buat/ubah akun user + tetapkan SATU peran (docs/02).
 * Menjaga invarian: selalu ada minimal satu Owner aktif.
 */
final class SaveUser
{
    /**
     * @param  array{name: string, email: string, phone: string|null, role: string, password: string|null}  $data
     */
    public function handle(?User $user, array $data, User $by): User
    {
        return DB::transaction(function () use ($user, $data, $by): User {
            $isNew = $user === null;
            $user ??= new User;

            if (! $isNew && $user->isOwner() && $data['role'] !== Role::OWNER) {
                self::ensureAnotherActiveOwner($user);
            }

            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);

            if ($data['password']) {
                $user->password = Hash::make($data['password']);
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

            return $user;
        });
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
