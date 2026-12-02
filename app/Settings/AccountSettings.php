<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Password default untuk akun baru dan reset password oleh admin (BR-131).
 * Pemilik akun wajib menggantinya saat login pertama.
 */
class AccountSettings extends Settings
{
    public ?string $default_password;

    public static function group(): string
    {
        return 'accounts';
    }

    /** @return list<string> */
    public static function encrypted(): array
    {
        return ['default_password'];
    }
}
