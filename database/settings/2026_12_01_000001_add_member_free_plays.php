<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Jatah main gratis member per bulan membership (BR-125). 0 = tidak ada jatah.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('club.member_free_plays', 4);
    }

    public function down(): void
    {
        $this->migrator->delete('club.member_free_plays');
    }
};
