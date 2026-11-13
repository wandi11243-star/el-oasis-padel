<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const array KEYS = ['kontrol' => 'control', 'servis' => 'serve', 'kaca' => 'glass', 'posisi' => 'positioning', 'keputusan' => 'decisions', 'pasangan' => 'teamwork'];

    public function up(): void
    {
        $this->convert(self::KEYS);
    }

    public function down(): void
    {
        $this->convert(array_flip(self::KEYS));
    }

    /** @param array<string, string> $keys */
    private function convert(array $keys): void
    {
        DB::transaction(function () use ($keys): void {
            foreach (['academy_settings' => 'rubric', 'academy_assessments' => 'scores'] as $table => $column) {
                DB::table($table)->orderBy('id')->chunkById(100, function ($rows) use ($table, $column, $keys): void {
                    foreach ($rows as $row) {
                        $data = json_decode((string) $row->{$column}, true, 512, JSON_THROW_ON_ERROR);
                        if (! is_array($data)) {
                            throw new UnexpectedValueException('Format evaluasi Academy tidak valid.');
                        }
                        foreach ($keys as $old => $new) {
                            if (array_key_exists($old, $data)) {
                                if (! array_key_exists($new, $data)) {
                                    $data[$new] = $data[$old];
                                }
                                unset($data[$old]);
                            }
                        }
                        DB::table($table)->where('id', $row->id)->update([$column => json_encode($data, JSON_THROW_ON_ERROR)]);
                    }
                });
            }
        });
    }
};
