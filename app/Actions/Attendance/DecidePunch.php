<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\AttendancePunch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H5: setujui atau tolak absen yang menunggu (BR-124). Tolak wajib
 * dengan catatan. Hanya absen berstatus menunggu yang bisa diputuskan.
 */
final class DecidePunch
{
    public function handle(AttendancePunch $punch, bool $approve, ?string $note, User $by): AttendancePunch
    {
        $note = trim((string) $note);
        if (! $approve && $note === '') {
            throw ValidationException::withMessages(['note' => __('Tulis alasan penolakan.')]);
        }

        return DB::transaction(function () use ($punch, $approve, $note, $by): AttendancePunch {
            $record = AttendancePunch::query()->with('employee')->lockForUpdate()->findOrFail($punch->id);
            if ($record->status !== AttendancePunch::PENDING) {
                throw ValidationException::withMessages(['note' => __('Absen ini sudah diputuskan.')]);
            }
            $record->forceFill([
                'status' => $approve ? AttendancePunch::VALID : AttendancePunch::REJECTED,
                'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note === '' ? null : mb_substr($note, 0, 500),
            ])->save();

            activity('attendance')->performedOn($record->employee)->causedBy($by)->event($approve ? 'punch_approved' : 'punch_rejected')
                ->withProperties(['punch_id' => $record->id, 'reason_code' => $record->reason_code, 'note' => $record->decision_note])
                ->log(sprintf('%s absen %s %s %s', $approve ? 'Menyetujui' : 'Menolak', $record->direction === 'in' ? 'masuk' : 'pulang',
                    $record->employee->name, $record->punched_at->format('d/m H:i')));

            return $record;
        });
    }
}
