<?php

declare(strict_types=1);

use App\Models\AcademyPackage;
use App\Models\AcademyRequest;
use App\Models\User;
use App\Services\Academy\AcademyProspectContact;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => URL::forceRootUrl('https://'.config('academy.host')));

it('membuat draf penawaran personal dengan nomor Indonesia dan nominal penuh', function (string $phone) {
    $owner = User::factory()->withRole('owner')->create();
    $package = AcademyPackage::query()->firstOrFail();
    $package->update(['name' => 'Paket A & B', 'price' => 1250123, 'sessions' => 8]);
    $request = AcademyRequest::query()->create(['type' => 'prospect', 'status' => 'pending', 'name' => 'Dina & Rani', 'phone' => $phone, 'package_id' => $package->id]);
    $contact = app(AcademyProspectContact::class)->for($owner, $request, $package);
    expect($contact['url'])->toStartWith('https://wa.me/6281234567890?text=');
    parse_str(parse_url($contact['url'], PHP_URL_QUERY), $query);
    expect($query['text'])->toContain('Halo Dina & Rani', 'Paket A & B', 'Rp 1.250.123', "\nJumlah sesi: 8", 'jadwal penilaian awal')
        ->not->toContain('\\n');
    expect($request->fresh()->status)->toBe('pending');
})->with(['081234567890', '+62 812-3456-7890', '6281234567890']);

it('tidak menyediakan tautan untuk nomor kosong atau tidak valid', function (?string $phone) {
    $owner = User::factory()->withRole('owner')->create();
    $request = new AcademyRequest(['type' => 'prospect', 'status' => 'pending', 'phone' => $phone]);
    $contact = app(AcademyProspectContact::class)->for($owner, $request, null);
    expect($contact['url'])->toBeNull()->and($contact['hint'])->toBeString();
})->with([null, '', '123', '0211234567']);

it('tautan penawaran hanya untuk pengelola dan calon murid yang menunggu', function () {
    $owner = User::factory()->withRole('owner')->create();
    $reader = User::factory()->withRole('investor')->create();
    $request = new AcademyRequest(['type' => 'prospect', 'status' => 'pending', 'phone' => '081234567890']);
    $service = app(AcademyProspectContact::class);
    expect($service->for($reader, $request, null))->toBeNull();
    $request->status = 'approved';
    expect($service->for($owner, $request, null))->toBeNull();
    $request->status = 'pending';
    $request->type = 'leave';
    expect($service->for($owner, $request, null))->toBeNull();
});

it('tidak menawarkan harga paket yang hilang nonaktif atau belum ditetapkan', function () {
    $owner = User::factory()->withRole('owner')->create();
    $request = new AcademyRequest(['type' => 'prospect', 'status' => 'pending', 'phone' => '081234567890', 'name' => 'Dina']);
    $package = new AcademyPackage(['name' => 'Paket lama', 'price' => 999999, 'is_active' => false]);
    $service = app(AcademyProspectContact::class);
    foreach ([null, $package] as $option) {
        $message = rawurldecode($service->for($owner, $request, $option)['url']);
        expect($message)->not->toContain('999.999', 'Paket lama')->toContain('program dan paket');
    }
    $package->is_active = true;
    $package->price = null;
    expect(rawurldecode($service->for($owner, $request, $package)['url']))->not->toContain('Biaya paket');
    $package->price = 0;
    expect(rawurldecode($service->for($owner, $request, $package)['url']))->toContain('Biaya paket: Rp 0');
});

it('menyertakan tautan di workspace hanya setelah pengecekan permission server', function () {
    $owner = User::factory()->withRole('owner')->create();
    $request = AcademyRequest::query()->create(['type' => 'prospect', 'status' => 'pending', 'phone' => '081234567890', 'name' => 'Dina']);
    $this->actingAs($owner)->get('/academy')->assertInertia(fn (Assert $page) => $page
        ->where('requests.0.id', $request->id)->where('requests.0.whatsapp_contact.url', fn ($url) => str_starts_with($url, 'https://wa.me/6281234567890?text=')));
    $reader = User::factory()->withRole('cashier')->create();
    $this->actingAs($reader)->get('/academy')->assertInertia(fn (Assert $page) => $page->where('requests.0.whatsapp_contact', null));
});
