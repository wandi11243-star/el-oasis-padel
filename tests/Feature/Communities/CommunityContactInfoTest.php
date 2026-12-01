<?php

declare(strict_types=1);

use App\Models\Community;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

// Nomor telepon, Instagram, dan TikTok komunitas.

it('menyimpan nomor telepon, Instagram, dan TikTok saat menambah komunitas', function (): void {
    $cashier = User::factory()->create()->assignRole('cashier');

    $this->actingAs($cashier)->post(route('communities.store'), [
        'name' => 'Padel Pagi', 'city' => 'Jakarta', 'status' => 'prospek',
        'phone' => '0812-3456-7890', 'instagram' => '@padel.pagi', 'tiktok' => 'https://www.tiktok.com/@padelpagi',
    ])->assertSessionHasNoErrors()->assertRedirect();

    $this->assertDatabaseHas('communities', [
        'name' => 'Padel Pagi', 'phone' => '0812-3456-7890', 'instagram' => '@padel.pagi', 'tiktok' => 'https://www.tiktok.com/@padelpagi',
    ]);
});

it('menolak nomor dan akun yang tidak bisa dijadikan tautan', function (): void {
    $cashier = User::factory()->create()->assignRole('cashier');

    $this->actingAs($cashier)->post(route('communities.store'), [
        'name' => 'Padel Sore', 'city' => 'Jakarta', 'status' => 'prospek',
        'phone' => 'telp kantor', 'instagram' => 'padel sore', 'tiktok' => 'http://tiktok.com/x',
    ])->assertSessionHasErrors(['phone', 'instagram', 'tiktok']);

    expect(Community::query()->count())->toBe(0);
});

it('isian lama yang tidak diubah tetap bisa disimpan', function (): void {
    $community = Community::query()->create(['name' => 'Lama', 'city' => 'Bogor', 'status' => 'aktif', 'instagram' => 'akun lama']);
    $manager = User::factory()->create()->assignRole('manager');

    $this->actingAs($manager)->put(route('communities.update', $community), [
        'name' => 'Lama', 'city' => 'Bogor', 'status' => 'aktif', 'instagram' => 'akun lama', 'phone' => '081200000001',
    ])->assertSessionHasNoErrors();

    expect($community->fresh()?->phone)->toBe('081200000001');
});

it('nomor telepon komunitas hanya dikirim untuk yang boleh menghubungi', function (): void {
    $community = Community::query()->create(['name' => 'Rahasia', 'city' => 'Depok', 'status' => 'aktif', 'phone' => '081299990000']);

    $this->actingAs(User::factory()->create()->assignRole('cashier'))
        ->get(route('communities.show', $community))
        ->assertInertia(fn (Assert $page) => $page->where('community.phone', '081299990000'));

    $viewer = User::factory()->create()->givePermissionTo('community.view');
    $this->actingAs($viewer)
        ->get(route('communities.show', $community))
        ->assertInertia(fn (Assert $page) => $page->missing('community.phone')->where('community.name', 'Rahasia'));

    // Tanpa nomor di permintaan, nomor yang tersimpan tidak terhapus.
    $manager = User::factory()->create()->assignRole('manager');
    $this->actingAs($manager)->put(route('communities.update', $community), [
        'name' => 'Rahasia', 'city' => 'Depok', 'status' => 'aktif',
    ])->assertSessionHasNoErrors();
    expect(DB::table('communities')->where('id', $community->id)->value('phone'))->toBe('081299990000');
});
