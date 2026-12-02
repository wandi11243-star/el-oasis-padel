<?php

declare(strict_types=1);

use App\Models\User;
use App\Settings\AccountSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

// BR-131: login dengan username, email opsional, password default wajib diganti.

function setDefaultPassword(string $value = 'ElOasis2026!'): void
{
    $settings = app(AccountSettings::class);
    $settings->default_password = $value;
    $settings->save();
}

it('login dengan username atau email, huruf besar kecil tidak masalah', function (): void {
    $user = User::factory()->create(['username' => 'rizki', 'email' => 'rizki@eloasis.test']);

    $this->post(route('login.store'), ['login' => 'Rizki', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
    auth()->logout();

    $this->post(route('login.store'), ['login' => 'rizki@eloasis.test', 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

it('akun baru tanpa email dan tanpa password memakai password default lalu wajib ganti', function (): void {
    setDefaultPassword();
    $owner = User::factory()->withRole('owner')->create();

    $this->actingAs($owner)->post(route('users.store'), [
        'name' => 'Regga Shania', 'username' => 'Regga', 'role' => 'staff',
    ])->assertSessionHasNoErrors();

    $regga = User::query()->where('username', 'regga')->sole();
    expect($regga->email)->toBeNull()
        ->and($regga->must_change_password)->toBeTrue()
        ->and(Hash::check('ElOasis2026!', $regga->password))->toBeTrue();

    auth()->logout();
    $this->post(route('login.store'), ['login' => 'regga', 'password' => 'ElOasis2026!']);
    $this->get('/')->assertRedirect(route('password.force'));
    $this->get(route('profile.edit'))->assertRedirect(route('password.force'));
    $this->get(route('password.force'))->assertOk();

    $this->put(route('password.force.update'), ['password' => 'ElOasis2026!', 'password_confirmation' => 'ElOasis2026!'])
        ->assertSessionHasErrors('password');
    $this->put(route('password.force.update'), ['password' => 'PasswordBaru123', 'password_confirmation' => 'PasswordBaru123'])
        ->assertSessionHasNoErrors()->assertRedirect('/');

    $regga = $regga->fresh();
    expect($regga->must_change_password)->toBeFalse()
        ->and(Hash::check('PasswordBaru123', $regga->password))->toBeTrue();
    $this->get(route('profile.edit'))->assertOk();
});

it('tanpa password default, akun baru wajib diberi password', function (): void {
    $owner = User::factory()->withRole('owner')->create();

    $this->actingAs($owner)->post(route('users.store'), ['name' => 'Budi', 'username' => 'budi', 'role' => 'staff'])
        ->assertSessionHasErrors('password');
    $this->actingAs($owner)->post(route('users.store'), ['name' => 'Budi', 'username' => 'budi', 'role' => 'staff', 'password' => 'rahasia123'])
        ->assertSessionHasNoErrors();
    expect(User::query()->where('username', 'budi')->sole()->must_change_password)->toBeTrue();
});

it('menolak username tidak valid atau sudah dipakai', function (): void {
    setDefaultPassword();
    $owner = User::factory()->withRole('owner')->create();
    User::factory()->create(['username' => 'adit']);

    $this->actingAs($owner)->post(route('users.store'), ['name' => 'X', 'username' => 'adit', 'role' => 'staff'])->assertSessionHasErrors('username');
    $this->actingAs($owner)->post(route('users.store'), ['name' => 'X', 'username' => 'a b', 'role' => 'staff'])->assertSessionHasErrors('username');
    $this->actingAs($owner)->post(route('users.store'), ['name' => 'X', 'username' => 'ab', 'role' => 'staff'])->assertSessionHasErrors('username');
});

it('reset password ke default dan simpan password default terenkripsi', function (): void {
    $owner = User::factory()->withRole('owner')->create();
    $staff = User::factory()->withRole('staff')->create();

    $this->actingAs($owner)->post(route('users.reset-password', $staff))->assertSessionHasErrors('user');

    $this->actingAs($owner)->put(route('users.default-password'), ['default_password' => '123'])->assertSessionHasErrors('default_password');
    $this->actingAs($owner)->put(route('users.default-password'), ['default_password' => 'ElOasis2026!'])->assertSessionHasNoErrors();
    expect(DB::table('settings')->where('group', 'accounts')->where('name', 'default_password')->value('payload'))->not->toContain('ElOasis2026!');

    $this->actingAs($owner)->post(route('users.reset-password', $staff))->assertSessionHasNoErrors();
    $staff = $staff->fresh();
    expect($staff->must_change_password)->toBeTrue()
        ->and(Hash::check('ElOasis2026!', $staff->password))->toBeTrue()
        ->and(Activity::query()->where('event', 'password')->exists())->toBeTrue();

    $this->actingAs($owner)->post(route('users.reset-password', $owner))->assertSessionHasErrors('user');

    $manager = User::factory()->withRole('manager')->create();
    $this->actingAs($manager)->put(route('users.default-password'), ['default_password' => 'ElOasis2026!'])->assertForbidden();
});

it('membuat username unik dari email atau nama', function (): void {
    User::factory()->create(['username' => 'rizki.af']);

    expect(User::usernameBase('Rizki.AF@gmail.com', 'x'))->toBe('rizki.af')
        ->and(User::uniqueUsername('rizki.af'))->toBe('rizki.af2')
        ->and(User::usernameBase('', 'Regga Shania'))->toBe('regga.shania')
        ->and(User::usernameBase('', 'Al'))->toBe('al0');

    $auto = User::factory()->create(['username' => null, 'email' => 'baru@eloasis.test']);
    expect($auto->username)->toBe('baru');
});
