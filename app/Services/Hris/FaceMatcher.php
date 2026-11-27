<?php

declare(strict_types=1);

namespace App\Services\Hris;

use App\Models\EmployeeFace;
use App\Settings\AttendanceSettings;
use Illuminate\Validation\ValidationException;

/**
 * Pencocokan sidik wajah di server (docs/25 §2–3, BR-122): jarak kosinus,
 * ambang dari AttendanceSettings (bawaan 0,637). Sidik dibuat di HP.
 */
final readonly class FaceMatcher
{
    public const string MODEL = 'sface-2021dec-int8';

    public const int DIM = 128;

    public function __construct(private AttendanceSettings $settings) {}

    public function threshold(): float
    {
        return $this->settings->face_threshold;
    }

    /**
     * Sidik harus 128 angka berhingga dengan norma ≈ 1 (keluaran SFace yang dinormalisasi).
     *
     * @return list<float>
     */
    public function normalize(mixed $descriptor, string $field): array
    {
        $fail = fn () => ValidationException::withMessages([$field => __('Data wajah tidak valid. Ulangi pengambilan foto.')]);
        if (! is_array($descriptor) || count($descriptor) !== self::DIM || ! array_is_list($descriptor)) {
            throw $fail();
        }
        $out = [];
        $norm = 0.0;
        foreach ($descriptor as $value) {
            if (! is_int($value) && ! is_float($value)) {
                throw $fail();
            }
            if (! is_finite((float) $value)) {
                throw $fail();
            }
            $out[] = (float) $value;
            $norm += (float) $value * (float) $value;
        }
        if (abs(sqrt($norm) - 1.0) > 0.05) {
            throw $fail();
        }

        return $out;
    }

    /**
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public function distance(array $a, array $b): float
    {
        $dot = 0.0;
        $na = 0.0;
        $nb = 0.0;
        foreach ($a as $i => $x) {
            $y = $b[$i] ?? 0.0;
            $dot += $x * $y;
            $na += $x * $x;
            $nb += $y * $y;
        }

        return $na > 0 && $nb > 0 ? 1 - $dot / (sqrt($na) * sqrt($nb)) : 1.0;
    }

    /**
     * Jarak terkecil antara satu sidik dan sidik-sidik terdaftar.
     *
     * @param  list<float>  $probe
     * @param  list<list<float>>  $enrolled
     */
    public function best(array $probe, array $enrolled): float
    {
        $best = 1.0;
        foreach ($enrolled as $descriptor) {
            $best = min($best, $this->distance($probe, $descriptor));
        }

        return $best;
    }

    /**
     * Karyawan lain yang wajahnya cocok dengan salah satu sidik, atau null.
     *
     * @param  list<list<float>>  $descriptors
     * @return array{employee_id: int, distance: float}|null
     */
    public function findOtherMatch(array $descriptors, int $exceptEmployeeId): ?array
    {
        $hit = null;
        $faces = EmployeeFace::query()->where('status', EmployeeFace::ACTIVE)->where('employee_id', '!=', $exceptEmployeeId)->get();
        foreach ($faces as $face) {
            foreach ($descriptors as $probe) {
                $d = $this->best($probe, $face->descriptors);
                if ($d <= $this->threshold() && ($hit === null || $d < $hit['distance'])) {
                    $hit = ['employee_id' => $face->employee_id, 'distance' => $d];
                }
            }
        }

        return $hit;
    }
}
