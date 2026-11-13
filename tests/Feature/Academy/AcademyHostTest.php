<?php

declare(strict_types=1);

use App\Models\AcademyRequest;
use App\Models\AcademyStudent;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('menolak portal pada host Team termasuk owner dan URL bersarang', function () {
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner);
    foreach (['academy', 'academy/', 'academy?section=students', 'academy?section=settings'] as $path) {
        $this->get('https://team.eloasispadel.com/'.$path)->assertNotFound();
    }
    $this->post('https://team.eloasispadel.com/academy/actions/resolve-request', ['id' => 1])->assertNotFound();
    $this->post('https://team.eloasispadel.com/academy/students', ['name' => 'Dilarang'])->assertNotFound();
    $this->put('https://team.eloasispadel.com/academy/students/1', ['name' => 'Dilarang'])->assertNotFound();
    expect(AcademyStudent::query()->count())->toBe(0)->and(AcademyRequest::query()->count())->toBe(0);
});

it('host yang salah ditolak sebelum login atau pengecekan permission', function () {
    $this->get('https://team.eloasispadel.com/academy')->assertNotFound();
    $this->get('https://team.eloasispadel.com/academy/start')->assertNotFound();
    $this->post('https://team.eloasispadel.com/academy/apply')->assertNotFound();
    $this->get('https://eloasispadel.com/academy')->assertNotFound();
    $this->get('https://academy.eloasispadel.com.evil.test/academy')->assertNotFound();
    $this->get('https://lain.test/academy')->assertNotFound();
});

it('host Academy tetap membutuhkan login serta permission', function () {
    $this->get('https://academy.eloasispadel.com/academy')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('https://academy.eloasispadel.com/academy')->assertForbidden();
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->get('https://academy.eloasispadel.com/academy')->assertInertia(fn (Assert $page) => $page->component('academy/Index'));
});

it('preview localhost hanya tersedia di environment lokal dan testing', function () {
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->get('http://localhost/academy')->assertOk();
    $this->get('http://127.0.0.1:8001/academy')->assertOk();
    $this->app->instance('env', 'production');
    $this->get('http://localhost/academy')->assertNotFound();
    $this->get('http://127.0.0.1:8001/academy')->assertNotFound();
    $this->get('https://team.eloasispadel.com/academy')->assertNotFound();
});

it('tautan dari Team dan tujuan login portal mengarah ke domain Academy', function () {
    config(['academy.url' => 'https://academy.eloasispadel.com/academy']);
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->get('https://team.eloasispadel.com/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('portals.academy', 'https://academy.eloasispadel.com/academy'));
    $this->app['auth']->forgetGuards();
    $this->get('https://team.eloasispadel.com/login?portal=academy')->assertSessionHas('url.intended', 'https://academy.eloasispadel.com/academy');
});

it('user portal yang login lewat Team diarahkan ke Academy dengan akun yang sama', function () {
    $user = User::factory()->withRole('student')->create();
    $this->actingAs($user)->get('https://team.eloasispadel.com/')->assertRedirect('https://academy.eloasispadel.com/academy');
});
