<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\TransactionType;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademySetting;
use App\Models\TransactionCategory;
use Illuminate\Database\Seeder;

class AcademyDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        /** @var list<array{coll: string, data: array<string, mixed>}> $defaults */
        $defaults = json_decode((string) file_get_contents(database_path('data/academy-defaults.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($defaults as $row) {
            $d = $row['data'];
            if ($row['coll'] === 'config') {
                AcademySetting::query()->firstOrCreate(['id' => 1], [
                    'tagline' => $d['tagline'], 'address' => $d['address'], 'instagram' => $d['instagram'], 'whatsapp' => $d['whatsapp'],
                    'leave_cutoff_hours' => $d['izinCutoffHours'], 'policies' => $d['policy'], 'rubric' => $d['rubric'],
                ]);
            }
            if ($row['coll'] === 'programs') {
                AcademyProgram::query()->firstOrCreate(['slug' => $d['id']], [
                    'name' => $d['name'], 'audience' => $d['audience'], 'focus' => $d['focus'], 'is_active' => $d['status'] === 'aktif',
                    'curriculum' => $d['curriculum'], 'promotion' => $d['promotion'],
                ]);
            }
        }
        foreach ($defaults as $row) {
            if ($row['coll'] !== 'packages') {
                continue;
            }
            $d = $row['data'];
            $existing = AcademyPackage::query()->where('seed_key', $d['id'])->first();
            if ($existing) {
                continue;
            }
            // Adopt the first preview's defaults once, without changing its custom values.
            $existing = AcademyPackage::query()->where('name', $d['name'])->whereNull('seed_key')->first();
            if ($existing) {
                $existing->update(['seed_key' => $d['id']]);

                continue;
            }
            AcademyPackage::query()->create(['seed_key' => $d['id'], 'name' => $d['name'],
                'program_id' => $d['programId'] ? AcademyProgram::query()->where('slug', $d['programId'])->value('id') : null,
                'kind' => $d['kind'], 'sessions' => $d['sessions'], 'makeup_quota' => $d['makeupQuota'],
                'price' => $d['price'], 'is_active' => $d['active'], 'description' => $d['desc'],
            ]);
        }
        TransactionCategory::query()->firstOrCreate(['slug' => 'academy_fees'], ['name' => 'Paket Academy', 'type' => TransactionType::Income, 'is_system' => true, 'sort_order' => 11]);
    }
}
