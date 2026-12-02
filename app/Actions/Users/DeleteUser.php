<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-129: hapus akun login permanen. Tidak untuk akun sendiri, Owner aktif
 * terakhir, atau akun yang masih dipakai Academy (murid/coach kelas). Data
 * yang pernah dibuat akun ini tetap ada; kolom "dibuat oleh" menjadi kosong
 * dan tautan ke karyawan/coach dilepas (nullOnDelete).
 */
final class DeleteUser
{
    public function handle(User $user, User $by): void
    {
        if ($user->is($by)) {
            throw ValidationException::withMessages(['user' => __('Anda tidak bisa menghapus akun sendiri.')]);
        }

        if ($user->isOwner() && $user->is_active) {
            SaveUser::ensureAnotherActiveOwner($user);
        }

        $academy = DB::table('academy_students')->where('user_id', $user->id)->exists()
            || DB::table('academy_classes')->where('coach_user_id', $user->id)->exists()
            || DB::table('academy_assessments')->where('coach_user_id', $user->id)->exists();
        if ($academy) {
            throw ValidationException::withMessages(['user' => __('Akun :name masih dipakai di Academy (murid atau coach kelas). Nonaktifkan saja akunnya.', ['name' => $user->name])]);
        }

        try {
            DB::transaction(function () use ($user, $by): void {
                activity('user')->performedOn($user)->causedBy($by)->event('deleted')
                    ->withProperties(['old' => ['name' => $user->name, 'username' => $user->username, 'email' => $user->email, 'role' => $user->primaryRole()?->name]])
                    ->log("Menghapus akun @{$user->username}");
                $user->syncRoles([]);
                $user->delete();
            });
        } catch (QueryException) {
            throw ValidationException::withMessages(['user' => __('Akun :name masih dipakai data lain sehingga tidak bisa dihapus. Nonaktifkan saja akunnya.', ['name' => $user->name])]);
        }
    }
}
