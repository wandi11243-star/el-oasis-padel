<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Demo\LoadDemoData;
use Illuminate\Database\Seeder;

/** Data operasional contoh, opt-in dan tidak pernah untuk production. */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        app(LoadDemoData::class)->handle();
        $this->command?->info('Data contoh 1 Juni–16 Juli 2026 selesai dimuat.');
    }
}
