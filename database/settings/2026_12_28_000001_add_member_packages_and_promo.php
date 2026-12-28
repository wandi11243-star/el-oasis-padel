<?php

declare(strict_types=1);

use App\Settings\ClubSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Paket member jam dibayar di muka (BR-141) dan promo otomatis (BR-142)
 * menggantikan iuran bulanan dan jatah main gratis (BR-125).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('club.member_packages', ClubSettings::DEFAULT_MEMBER_PACKAGES);
        $this->migrator->add('club.promo_enabled', false);
        $this->migrator->add('club.promo_percent', 20);
        $this->migrator->add('club.promo_label', 'Promo pre-opening');
        $this->migrator->delete('club.default_member_fee');
        $this->migrator->delete('club.member_free_plays');
    }

    public function down(): void
    {
        $this->migrator->add('club.default_member_fee', 1500000);
        $this->migrator->add('club.member_free_plays', 4);
        $this->migrator->delete('club.member_packages');
        $this->migrator->delete('club.promo_enabled');
        $this->migrator->delete('club.promo_percent');
        $this->migrator->delete('club.promo_label');
    }
};
