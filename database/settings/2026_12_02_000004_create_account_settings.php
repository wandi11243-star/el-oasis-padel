<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * BR-131: password default akun baru, diatur Owner di Kelola User. Disimpan terenkripsi.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('accounts.default_password', null);
    }
};
