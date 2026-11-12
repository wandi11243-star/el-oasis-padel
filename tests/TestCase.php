<?php

namespace Tests;

use Database\Seeders\EssentialDataSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * Setiap test dengan RefreshDatabase otomatis punya peran & permission sistem.
     */
    protected bool $seed = true;

    protected string $seeder = EssentialDataSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();

        // Test PHP tidak bergantung pada hasil `npm run build`.
        $this->withoutVite();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
