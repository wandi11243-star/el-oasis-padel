<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\User;
use App\Services\Hris\FaceMatcher;
use App\Services\Hris\PunchRules;
use App\Settings\AttendanceSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H4: catat absen masuk/pulang (docs/25 §5.2, §6–7, BR-123).
 * Pelanggaran lokasi dan jadwal menjadi "menunggu" dan
 * karyawan wajib menulis alasan. Yang ditolak: belum daftar wajah, absen
 * ganda, data tidak valid, atau wajah tidak cocok.
 */
final readonly class RecordPunch
{
    public function __construct(
        private PunchRules $rules,
        private FaceMatcher $matcher,
        private AttendanceSettings $settings,
    ) {}

    /**
     * @param  array{direction: string, lat: float|null, lng: float|null, accuracy: float|null, descriptor: mixed, note: string|null}  $data
     */
    public function handle(Employee $employee, User $user, array $data, UploadedFile $photo): AttendancePunch
    {
        $descriptor = $this->matcher->normalize($data['descriptor'], 'descriptor');
        $direction = $data['direction'];

        return DB::transaction(function () use ($employee, $user, $data, $photo, $descriptor, $direction): AttendancePunch {
            // Kunci per karyawan: ketukan ganda menunggu dan lalu ditolak sebagai absen ganda.
            $record = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (! $record->is_active) {
                throw ValidationException::withMessages(['punch' => __('Data karyawan Anda nonaktif. Hubungi admin.')]);
            }
            $face = EmployeeFace::query()->where('employee_id', $record->id)->where('status', EmployeeFace::ACTIVE)->latest('id')->first();
            if ($face === null) {
                throw ValidationException::withMessages(['punch' => __('Daftarkan wajah dulu sebelum absen.')]);
            }

            $now = CarbonImmutable::now(config('app.timezone'))->startOfSecond();
            $faceDistance = $this->matcher->best($descriptor, $face->descriptors);
            if ($faceDistance > $this->matcher->threshold()) {
                throw ValidationException::withMessages(['punch' => __('Absen ditolak karena wajah tidak cocok. Arahkan wajah ke kamera lalu coba lagi.')]);
            }
            [$distance, $outside] = $this->area($data);

            $values = ['employee_id' => $record->id, 'direction' => $direction, 'punched_at' => $now, 'source' => 'self', 'created_by' => $user->id];
            if ($direction === AttendancePunch::IN) {
                $r = $this->rules->clockIn($record->id, $now);
                if ($this->exists($record->id, $r['work_date'], AttendancePunch::IN)) {
                    throw ValidationException::withMessages(['punch' => __('Anda sudah absen masuk untuk hari kerja ini.')]);
                }
                $values += [
                    'work_date' => $r['work_date'], 'shift_id' => $r['shift']?->id, 'shift_name' => $r['shift']?->name,
                    'shift_start' => $r['start'], 'shift_end' => $r['end'], 'late_minutes' => $r['late_minutes'],
                ];
                $scheduleReason = $r['reason'];
            } else {
                $r = $this->rules->clockOut($record->id, $now);
                if ($this->exists($record->id, $r['work_date'], AttendancePunch::OUT)) {
                    throw ValidationException::withMessages(['punch' => __('Anda sudah absen pulang untuk hari kerja ini.')]);
                }
                $in = $r['clock_in'];
                $values += [
                    'work_date' => $r['work_date'], 'shift_id' => $in?->shift_id, 'shift_name' => $in?->shift_name,
                    'shift_start' => $in?->shift_start, 'shift_end' => $in?->shift_end, 'early_leave_minutes' => $r['early_leave_minutes'],
                ];
                $scheduleReason = $r['reason'];
            }

            $reason = PunchRules::firstReason(...array_filter([
                $outside ? 'outside_area' : null, $scheduleReason,
            ]));
            $note = trim((string) ($data['note'] ?? ''));
            if ($reason !== null && $note === '') {
                throw ValidationException::withMessages(['note' => __('Absen ini perlu persetujuan admin (:reason). Tulis alasannya.', ['reason' => mb_strtolower((string) AttendancePunch::reasonLabel($reason))])]);
            }

            $path = $photo->storeAs('hris/punches/'.$record->id.'/'.$now->format('Y-m'), Str::uuid()->toString().'.jpg', 'local');
            if ($path === false) {
                throw ValidationException::withMessages(['punch' => __('Foto gagal disimpan. Coba lagi.')]);
            }

            try {
                $punch = AttendancePunch::query()->create($values + [
                    'status' => $reason === null ? AttendancePunch::VALID : AttendancePunch::PENDING,
                    'reason_code' => $reason, 'employee_note' => $reason === null ? null : mb_substr($note, 0, 500),
                    'lat' => $data['lat'], 'lng' => $data['lng'],
                    'accuracy_m' => $data['accuracy'] === null ? null : (int) round($data['accuracy']),
                    'distance_m' => $distance === null ? null : (int) round($distance),
                    'photo_path' => $path, 'face_distance' => round($faceDistance, 4), 'face_matched' => true, 'face_source' => 'client',
                    'flags' => $this->flags($record->id, $data, $now) ?: null,
                ]);
            } catch (UniqueConstraintViolationException) {
                Storage::disk('local')->delete($path);

                throw ValidationException::withMessages(['punch' => __('Absen ini sudah tercatat.')]);
            } catch (\Throwable $e) {
                Storage::disk('local')->delete($path);

                throw $e;
            }

            return $punch;
        });
    }

    /**
     * Jarak ke klub dan apakah di luar area. Lokasi klub belum diatur = tidak diperiksa.
     *
     * @param  array{lat: float|null, lng: float|null, accuracy: float|null}  $data
     * @return array{0: float|null, 1: bool}
     */
    private function area(array $data): array
    {
        if ($data['lat'] === null || $data['lng'] === null) {
            return [null, $this->settings->hasVenue()];
        }
        if (! $this->settings->hasVenue()) {
            return [null, false];
        }
        $distance = PunchRules::distanceMeters((float) $this->settings->venue_lat, (float) $this->settings->venue_lng, $data['lat'], $data['lng']);
        $badAccuracy = $data['accuracy'] === null || $data['accuracy'] > $this->settings->max_accuracy_m;

        return [$distance, $distance > $this->settings->radius_m || $badAccuracy];
    }

    private function exists(int $employeeId, CarbonImmutable $workDate, string $direction): bool
    {
        return AttendancePunch::query()->where('employee_id', $employeeId)->whereDate('work_date', $workDate->toDateString())
            ->where('direction', $direction)->exists();
    }

    /**
     * Penanda curiga, hanya untuk admin; tidak mengubah status (docs/25 §7).
     *
     * @param  array{lat: float|null, lng: float|null, accuracy: float|null}  $data
     * @return list<string>
     */
    private function flags(int $employeeId, array $data, CarbonImmutable $now): array
    {
        if ($data['lat'] === null || $data['lng'] === null) {
            return [];
        }
        $flags = [];
        $lat = round($data['lat'], 7);
        $lng = round($data['lng'], 7);
        $previous = AttendancePunch::query()->where('employee_id', $employeeId)->whereNotNull('lat')->latest('punched_at')->first();
        if ($previous && (float) $previous->lat === $lat && (float) $previous->lng === $lng) {
            $flags[] = 'same_as_previous';
        }
        if ($this->settings->hasVenue() && $lat === round((float) $this->settings->venue_lat, 7) && $lng === round((float) $this->settings->venue_lng, 7)) {
            $flags[] = 'exact_venue';
        }
        $acc = $data['accuracy'];
        if ($acc !== null && ($acc <= 1 || fmod($acc, 100.0) === 0.0)) {
            $flags[] = 'odd_accuracy';
        }
        $twin = AttendancePunch::query()->where('employee_id', '!=', $employeeId)->where('lat', $lat)->where('lng', $lng)
            ->whereBetween('punched_at', [$now->subMinutes(5), $now->addMinutes(5)])->exists();
        if ($twin) {
            $flags[] = 'twin_coordinates';
        }

        return $flags;
    }
}
