<?php

declare(strict_types=1);

namespace App\Services\Legacy;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;

final class LegacyBackupReader
{
    public const SECTIONS = ['tarif', 'employees', 'resv', 'income', 'expense', 'coaches', 'coachBookings', 'events', 'promos', 'members'];

    /** @return array<string,mixed> */
    public function read(string $path): array
    {
        if (! is_file($path) || ! is_readable($path) || filesize($path) > 20 * 1024 * 1024) {
            $this->fail('file', 'File JSON harus bisa dibaca dan maksimal 20 MB.');
        }
        $json = file_get_contents($path);
        if ($json === false || strlen($json) > 20 * 1024 * 1024) {
            $this->fail('file', 'File tidak dapat dibaca.');
        }
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            $this->fail('file', 'JSON tidak valid.');
        }
        if (! is_array($data) || array_is_list($data)) {
            $this->fail('file', 'Root backup harus berupa objek JSON prototype.');
        }
        Validator::make($data, ['settings' => ['required', 'array'], 'settings.courts' => ['required', $this->integer(1, 50)], 'settings.open' => ['required', $this->integer(0, 23)], 'settings.close' => ['required', $this->integer(1, 24), 'gt:settings.open'], 'settings.startOp' => ['required', 'date_format:Y-m-d']] + array_fill_keys(array_map(fn ($key) => 'settings.'.$key, ['racket', 'member', 'invest', 'targetOm', 'targetPr']), ['required', $this->integer()]))->validate();
        foreach (self::SECTIONS as $section) {
            $this->rows($data, $section);
        }
        $rules = [
            'tarif' => ['name' => ['required', 'string', 'max:100'], 'from' => ['required', $this->integer(0, 23)], 'to' => ['required', $this->integer(1, 24), 'gt:from'], 'wd' => ['required', $this->integer()], 'we' => ['required', $this->integer()]],
            'resv' => ['date' => ['required', 'date_format:Y-m-d'], 'court' => ['required', $this->integer(1, 50)], 'start' => ['required', $this->integer(0, 23)], 'dur' => ['required', $this->integer(1, 4)], 'racket' => ['required', $this->integer(0, 12)], 'nama' => ['required', 'string', 'max:100'], 'src' => ['required', Rule::in(['Ayo App', 'WhatsApp', 'Walk-in', 'Instagram', 'Lainnya'])], 'status' => ['required', Rule::in(['Lunas', 'DP', 'Batal'])], 'lap' => ['required', $this->integer()], 'rk' => ['required', $this->integer()], 'total' => ['required', $this->integer()]],
            'coaches' => ['nama' => ['required', 'string', 'max:100'], 'tarif' => ['required', $this->integer()], 'fee' => ['required', $this->integer()], 'level' => ['required', Rule::in(['Beginner', 'Intermediate', 'Advanced', 'Semua Level'])], 'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])]],
            'coachBookings' => ['date' => ['required', 'date_format:Y-m-d'], 'coachId' => ['required'], 'start' => ['required', $this->integer(0, 23)], 'dur' => ['required', Rule::in([1, 1.5, 2, 3])], 'court' => ['required', $this->integer(0, 50)], 'cust' => ['required', 'string', 'max:100'], 'status' => ['required', Rule::in(['Terjadwal', 'Selesai', 'Batal'])], 'tarif' => ['required', $this->integer()], 'fee' => ['required', $this->integer()]],
            'events' => ['nama' => ['required', 'string', 'max:150'], 'jenis' => ['required', 'string'], 'start' => ['required', 'date_format:Y-m-d'], 'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'], 'status' => ['required', 'string']] + array_fill_keys(['target', 'harga', 'reg', 'budget', 'real'], ['required', $this->integer()]),
            'promos' => ['nama' => ['required', 'string', 'max:150'], 'tipe' => ['required', 'string'], 'start' => ['required', 'date_format:Y-m-d'], 'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'], 'nilai' => ['required', $this->integer()], 'biaya' => ['required', $this->integer()], 'status' => ['required', 'string']],
            'members' => ['nama' => ['required', 'string', 'max:100'], 'phone' => ['nullable', 'string', 'max:20'], 'fee' => ['required', $this->integer()], 'mulai' => ['required', 'date_format:Y-m-d'], 'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai']],
            'employees' => ['nama' => ['required', 'string', 'max:150'], 'pos' => ['nullable', 'string', 'max:150'], 'gaji' => ['required', $this->integer()], 'mulai' => ['required', 'date_format:Y-m-d'], 'status' => ['required', Rule::in(['Aktif', 'Nonaktif'])]],
        ];
        $rules['income'] = $rules['expense'] = ['date' => ['required', 'date_format:Y-m-d'], 'kat' => ['required', 'string', 'max:100'], 'desc' => ['present', 'string', 'max:255'], 'amt' => ['required', $this->integer()], 'link' => ['nullable', 'string', 'max:100', 'regex:/^(?:cb|ev|pr).+$/']];
        $rules['coaches'] += array_fill_keys(['spec', 'phone', 'days', 'hours'], ['nullable', 'string', 'max:100']);
        $rules['coaches']['bio'] = ['nullable', 'string', 'max:2000'];
        $rules['events'] += ['sponsor' => ['nullable', 'string', 'max:150'], 'desc' => ['nullable', 'string', 'max:2000']];
        $rules['promos'] += ['partner' => ['nullable', 'string', 'max:150'], 'desc' => ['nullable', 'string', 'max:2000']];
        $rules['coachBookings']['coachId'][] = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) && ! is_int($value)) {
                $fail('ID coach tidak valid.');
            }
        };
        $rules['coachBookings']['dur'][] = static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_int($value) && ! is_float($value)) {
                $fail('Durasi harus berupa angka.');
            }
        };
        foreach ($rules as $section => $rowRules) {
            $ids = [];
            foreach ($this->rows($data, $section) as $i => $row) {
                try {
                    Validator::make($row, $rowRules)->validate();
                } catch (ValidationException $e) {
                    $this->fail($section.'.'.$i, implode(' ', $e->validator->errors()->all()));
                }
                if (in_array($section, ['income', 'expense'], true) && empty($row['link']) && $row['amt'] === 0) {
                    $this->fail($section.'.'.$i.'.amt', 'Transaksi manual harus memiliki nominal positif.');
                }
                if ($section !== 'tarif') {
                    $id = $row['id'] ?? null;
                    if ((! is_string($id) && ! is_int($id)) || (string) $id === '' || strlen((string) $id) > 80 || isset($ids[(string) $id])) {
                        $this->fail($section.'.'.$i.'.id', 'ID wajib unik dalam setiap modul.');
                    }
                    $ids[(string) $id] = true;
                }
            }
        }

        $data['_import_sha256'] = hash('sha256', $json);

        return $data;
    }

    /** @param array<string,mixed> $data
     * @return list<array<string,mixed>> */
    public function rows(array $data, string $section): array
    {
        $rows = $data[$section] ?? null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            $this->fail($section, 'Modul wajib berupa array JSON, termasuk bila kosong.');
        }
        foreach ($rows as $row) {
            if (! is_array($row) || array_is_list($row)) {
                $this->fail($section, 'Setiap baris harus berupa objek JSON.');
            }
        }

        /** @var list<array<string,mixed>> $rows */
        return $rows;
    }

    private function integer(int $min = 0, int $max = PHP_INT_MAX): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($min, $max): void {
            if (! is_int($value) || $value < $min || $value > $max) {
                $fail('Nilai harus integer dalam batas yang diizinkan.');
            }
        };
    }

    public function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
