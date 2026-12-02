<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\AcademyStudent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-132: tautkan akun login ke data murid Academy dari Kelola User (Team).
 * Satu akun satu murid, satu murid satu akun. `null` melepas tautan.
 */
final class LinkAcademyStudentAccount
{
    public function handle(User $account, ?int $studentId, User $by): void
    {
        DB::transaction(function () use ($account, $studentId, $by): void {
            $current = AcademyStudent::query()->where('user_id', $account->id)->lockForUpdate()->first();

            if ($studentId === null) {
                if ($current) {
                    $current->forceFill(['user_id' => null])->save();
                    $this->log($account, $by, "Melepas akun @{$account->username} dari murid {$current->name}");
                }

                return;
            }
            if ($current?->id === $studentId) {
                return;
            }

            if (! in_array('academy.portal', $account->permissionNames(), true)) {
                throw ValidationException::withMessages(['academy_student_id' => __('Centang izin "Portal murid" untuk akun ini sebelum menautkannya ke murid.')]);
            }
            $student = AcademyStudent::query()->lockForUpdate()->findOrFail($studentId);
            if ($student->user_id !== null && $student->user_id !== $account->id) {
                throw ValidationException::withMessages(['academy_student_id' => __('Murid ini sudah punya akun login lain. Lepas dulu di akun tersebut.')]);
            }

            $current?->forceFill(['user_id' => null])->save();
            $student->forceFill(['user_id' => $account->id])->save();
            $this->log($account, $by, "Menautkan akun @{$account->username} ke murid {$student->name}");
        });
    }

    private function log(User $account, User $by, string $message): void
    {
        activity('user')->performedOn($account)->causedBy($by)->event('academy-link')->log($message);
    }
}
