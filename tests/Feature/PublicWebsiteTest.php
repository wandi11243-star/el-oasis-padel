<?php

declare(strict_types=1);

use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('menyediakan preview website dengan katalog publik tanpa data murid atau pengaturan privat', function () {
    $this->get('/website-preview')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('website/Home')->where('preview', true)->has('programs')->has('packages')
        ->missing('students')->missing('settings.whatsapp')->missing('settings.rubric')->missing('transactions'));
});

it('mengaktifkan halaman utama hanya untuk host website dan tetap mempertahankan portal', function () {
    config(['website.enabled' => true]);
    foreach (['eloasispadel.com', 'www.eloasispadel.com'] as $host) {
        $this->get('https://'.$host.'/')->assertInertia(fn (Assert $page) => $page->component('website/Home')->where('preview', false));
    }
    $this->get('https://team.eloasispadel.com/')->assertRedirect('/login');
    $this->get('https://academy.eloasispadel.com/')->assertRedirect('/login?portal=academy');
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->get('https://academy.eloasispadel.com/')->assertRedirect('/academy');
    $this->get('https://eloasispadel.com/')->assertInertia(fn (Assert $page) => $page->component('website/Home'));
});

it('tidak mengganti halaman produksi sampai penggantian diaktifkan', function () {
    config(['website.enabled' => false]);
    $this->get('https://eloasispadel.com/')->assertRedirect('/login');
    $this->get('https://academy.eloasispadel.com/academy/start')->assertInertia(fn (Assert $page) => $page->component('academy/Public'));
});

it('mengalihkan halaman promosi Academy ke website utama sementara portal tetap memerlukan izin', function () {
    config(['website.enabled' => true, 'website.url' => 'https://eloasispadel.com']);
    $this->get('https://academy.eloasispadel.com/academy/start')->assertRedirect('https://eloasispadel.com/#academy');
    $this->get('https://eloasispadel.com/academy/start')->assertRedirect('https://eloasispadel.com/#academy');
    $this->get('https://academy.eloasispadel.com/academy')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('https://academy.eloasispadel.com/academy')->assertForbidden();
});

it('menampilkan paket aktif dari program aktif serta paket umum tanpa program', function () {
    $program = AcademyProgram::query()->firstOrFail();
    $program->update(['is_active' => false]);
    $hiddenIds = AcademyPackage::query()->where('program_id', $program->id)->pluck('id');
    $inactive = AcademyPackage::query()->whereNotIn('id', $hiddenIds)->firstOrFail();
    $inactive->update(['is_active' => false]);
    $this->get('/website-preview')->assertInertia(fn (Assert $page) => $page
        ->where('programs', fn ($programs) => collect($programs)->every(fn ($p) => $p['id'] !== $program->id))
        ->where('packages', fn ($packages) => collect($packages)->every(fn ($p) => ! $hiddenIds->contains($p['id']) && $p['id'] !== $inactive->id)));
});

it('pengajuan dari website utama masuk ke Academy tanpa akun pendaftaran atau uang baru', function () {
    $users = User::query()->count();
    $money = Transaction::query()->count();
    $package = AcademyPackage::query()->where('is_active', true)->firstOrFail();
    $this->from('https://eloasispadel.com/#daftar')->post('https://eloasispadel.com/academy-enquiries', [
        'name' => 'Calon dari Website', 'phone' => '081234567890',
        'experience' => 'Belum pernah bermain', 'package_id' => $package->id,
    ])->assertRedirect('https://eloasispadel.com/#daftar');
    expect(AcademyRequest::query()->where('name', 'Calon dari Website')->where('type', 'prospect')->where('status', 'pending')->count())->toBe(1)
        ->and(User::query()->count())->toBe($users)->and(Transaction::query()->count())->toBe($money);
});

it('pengajuan menolak paket dari program nonaktif termasuk payload yang dimanipulasi', function () {
    $program = AcademyProgram::query()->firstOrFail();
    $package = AcademyPackage::query()->where('program_id', $program->id)->where('is_active', true)->firstOrFail();
    $program->update(['is_active' => false]);
    $this->post('/academy-enquiries', ['name' => 'Ditolak', 'phone' => '081234567890', 'experience' => 'Pemula', 'package_id' => $package->id])
        ->assertSessionHasErrors('package_id');
    expect(AcademyRequest::query()->count())->toBe(0);
});
