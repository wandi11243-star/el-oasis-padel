<?php

declare(strict_types=1);

namespace App\Actions\Attendance;

use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\User;
use App\Services\Hris\FaceMatcher;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * HRIS H3: daftar wajah karyawan sendiri (docs/25 §5.1, BR-122).
 * Tiga sidik (lurus, kiri, kanan) harus saling cocok dan tidak boleh
 * cocok dengan wajah karyawan lain. Foto lurus disimpan privat.
 */
final readonly class EnrolFace
{
    public const array POSES = ['lurus', 'kiri', 'kanan'];

    public function __construct(private FaceMatcher $matcher) {}

    private static function conflict(): ValidationException
    {
        return ValidationException::withMessages(['descriptors' => __('Wajah ini mirip dengan karyawan lain yang sudah terdaftar. Hubungi admin.')]);
    }

    /**
     * @param  list<mixed>  $descriptors
     * @param  list<mixed>  $poses
     */
    public function handle(Employee $employee, User $user, array $descriptors, array $poses, UploadedFile $photo): EmployeeFace
    {
        if ($poses !== self::POSES || count($descriptors) !== 3) {
            throw ValidationException::withMessages(['descriptors' => __('Butuh tiga foto: lurus, toleh kiri, toleh kanan.')]);
        }
        $vectors = array_map(fn (mixed $d, int $i): array => $this->matcher->normalize($d, "descriptors.{$i}"), $descriptors, array_keys($descriptors));

        // Ketiga foto harus orang yang sama.
        foreach ([[0, 1], [0, 2], [1, 2]] as [$a, $b]) {
            if ($this->matcher->distance($vectors[$a], $vectors[$b]) > $this->matcher->threshold()) {
                throw ValidationException::withMessages(['descriptors' => __('Ketiga foto tidak terbaca sebagai wajah yang sama. Ulangi di tempat terang.')]);
            }
        }

        // Diperiksa di luar transaksi agar catatan untuk admin tidak ikut dibatalkan.
        $other = $this->matcher->findOtherMatch($vectors, $employee->id);
        if ($other !== null) {
            activity('attendance')->performedOn($employee)->causedBy($user)->event('face_conflict')
                ->withProperties(['other_employee_id' => $other['employee_id'], 'distance' => round($other['distance'], 3)])
                ->log("Pendaftaran wajah {$employee->name} ditolak: mirip karyawan lain");

            throw self::conflict();
        }

        return DB::transaction(function () use ($employee, $user, $vectors, $photo): EmployeeFace {
            $record = Employee::query()->lockForUpdate()->findOrFail($employee->id);
            if (EmployeeFace::query()->where('employee_id', $record->id)->where('status', EmployeeFace::ACTIVE)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['descriptors' => __('Wajah Anda sudah terdaftar. Minta admin mereset bila ingin mendaftar ulang.')]);
            }
            // Diulang di dalam kunci untuk pendaftaran yang terjadi bersamaan.
            if ($this->matcher->findOtherMatch($vectors, $record->id) !== null) {
                throw self::conflict();
            }

            $path = $photo->storeAs('hris/faces/'.$record->id, Str::uuid()->toString().'.jpg', 'local');
            if ($path === false) {
                throw ValidationException::withMessages(['photo' => __('Foto gagal disimpan. Coba lagi.')]);
            }

            try {
                $face = EmployeeFace::query()->create([
                    'employee_id' => $record->id, 'model' => FaceMatcher::MODEL, 'descriptors' => $vectors,
                    'photo_path' => $path, 'consent_at' => now(), 'status' => EmployeeFace::ACTIVE, 'created_by' => $user->id,
                ]);
            } catch (\Throwable $e) {
                Storage::disk('local')->delete($path);

                throw $e;
            }

            activity('attendance')->performedOn($record)->causedBy($user)->event('face_enrolled')
                ->log("Wajah {$record->name} didaftarkan");

            return $face;
        });
    }
}
