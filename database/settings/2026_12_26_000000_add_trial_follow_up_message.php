<?php

declare(strict_types=1);

use App\Settings\ClubSettings;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Template pesan WhatsApp follow-up booking trial (BR-140).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('club.trial_follow_up_message', ClubSettings::DEFAULT_TRIAL_MESSAGE);
    }

    public function down(): void
    {
        $this->migrator->delete('club.trial_follow_up_message');
    }
};
