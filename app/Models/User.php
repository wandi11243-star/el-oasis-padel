<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $username login utama (BR-131)
 * @property string|null $email opsional sejak BR-131
 * @property bool $must_change_password wajib ganti password sebelum memakai aplikasi
 * @property string|null $phone
 * @property bool $is_active user nonaktif tidak bisa login (EnsureUserIsActive)
 * @property list<string>|null $denied_permissions izin peran yang dicabut khusus akun ini (BR-130)
 * @property Carbon|null $last_login_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Employee|null $employee
 */
#[Fillable(['name', 'username', 'email', 'phone', 'is_active', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, LogsActivity, Notifiable, TwoFactorAuthenticatable;

    use HasRoles {
        hasPermissionTo as private roleHasPermissionTo;
    }

    /**
     * Spatie memeriksa izin lewat Gate sebelum Gate::before aplikasi, jadi izin yang
     * dicabut khusus akun ini (BR-130) ditolak di sini.
     *
     * @param  string|int|\Spatie\Permission\Contracts\Permission|\BackedEnum  $permission
     */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $name = $permission instanceof \Spatie\Permission\Contracts\Permission ? $permission->name
            : ($permission instanceof \BackedEnum ? (string) $permission->value : (string) $permission);
        if (in_array($name, $this->deniedPermissions(), true)) {
            return false;
        }

        return $this->roleHasPermissionTo($permission, $guardName);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'denied_permissions' => 'array',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Data karyawan yang tertaut ke akun ini (BR-112, BR-128).
     *
     * @return HasOne<Employee, $this>
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Data murid Academy yang ditautkan ke akun ini (BR-132).
     *
     * @return HasOne<AcademyStudent, $this>
     */
    public function academyStudent(): HasOne
    {
        return $this->hasOne(AcademyStudent::class);
    }

    /**
     * Peran utama user (satu user = satu peran, lihat docs/02).
     */
    public function primaryRole(): ?Role
    {
        /** @var Role|null $role */
        $role = $this->roles->first();

        return $role;
    }

    public function isOwner(): bool
    {
        return $this->hasRole(Role::OWNER);
    }

    /**
     * Daftar nama permission efektif (owner = semua).
     *
     * @return list<string>
     */
    public function permissionNames(): array
    {
        if ($this->isOwner()) {
            /** @var list<string> $all */
            $all = Permission::query()->orderBy('id')->pluck('name')->all();

            return $all;
        }

        /** @var list<string> $names */
        $names = $this->getAllPermissions()->pluck('name')->diff($this->deniedPermissions())->values()->all();

        return $names;
    }

    protected static function booted(): void
    {
        // Jaring pengaman untuk seeder/skrip lama yang belum mengisi username.
        static::creating(function (User $user): void {
            if (blank($user->username)) {
                $user->username = self::uniqueUsername(self::usernameBase((string) $user->email, (string) $user->name));
            }
        });
    }

    /** Huruf kecil, angka, titik, minus, garis bawah; 3–50 karakter (BR-131). */
    public const string USERNAME_PATTERN = '/^[a-z0-9._-]{3,50}$/';

    public static function usernameBase(string $email, string $name): string
    {
        $raw = $email !== '' ? (string) strstr($email, '@', true) : $name;
        $base = trim((string) preg_replace('/[^a-z0-9._-]+/', '', str_replace(' ', '.', mb_strtolower($raw))), '.-_');

        return str_pad(mb_substr($base, 0, 45), 3, '0');
    }

    /**
     * @param  list<string>  $taken  username yang sudah dipakai tetapi belum tersimpan
     */
    public static function uniqueUsername(string $base, array $taken = []): string
    {
        $candidate = $base;
        for ($i = 2; in_array($candidate, $taken, true) || self::query()->where('username', $candidate)->exists(); $i++) {
            $candidate = $base.$i;
        }

        return $candidate;
    }

    /** Label singkat akun untuk daftar pilihan dan log: @username (email bila ada). */
    public function accountLabel(): string
    {
        return '@'.$this->username.($this->email ? " · {$this->email}" : '');
    }

    /**
     * Izin dari peran yang dicabut khusus akun ini (BR-130). Owner tidak pernah dicabut.
     *
     * @return list<string>
     */
    public function deniedPermissions(): array
    {
        return $this->denied_permissions ?? [];
    }

    /** Akses akun ini berbeda dari bawaan perannya (ada izin tambahan atau dicabut). */
    public function hasCustomAccess(): bool
    {
        return $this->deniedPermissions() !== [] || $this->permissions->isNotEmpty();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('user')
            ->logOnly(['name', 'username', 'email', 'phone', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
