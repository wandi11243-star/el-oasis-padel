<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Default dari prototype (docs/00 §Profil klub).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('club.club_name', 'El Oasis Padel');
        $this->migrator->add('club.open_hour', 6);
        $this->migrator->add('club.close_hour', 23);
        $this->migrator->add('club.racket_price', 35000);
        $this->migrator->add('club.default_member_fee', 1500000);
        $this->migrator->add('club.investment_amount', 3500000000);
        $this->migrator->add('club.operation_start_date', '2026-06-01');
        $this->migrator->add('club.target_monthly_revenue', 450000000);
        $this->migrator->add('club.target_monthly_profit', 200000000);
        $this->migrator->add('club.revenue_recognition', 'full');
    }
};
