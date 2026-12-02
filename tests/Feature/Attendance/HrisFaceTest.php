<?php

declare(strict_types=1);

use App\Authorization\Permissions;
use App\Models\Employee;
use App\Models\EmployeeFace;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Activitylog\Models\Activity;

// HRIS H3 — host HRIS, login, daftar wajah (docs/25 §4–5.1, BR-122).

beforeEach(function () {
    Storage::fake('local');
    RateLimiter::clear('hris-face:*');
});

/** Vektor satuan 128 dimensi deterministik; $noise kecil = orang yang sama. */
function faceVector(int $person, int $shot = 0, float $noise = 0.0): array
{
    mt_srand($person * 7919);
    $v = array_map(fn () => mt_rand(-1000, 1000) / 1000, range(1, 128));
    if ($noise > 0) {
        mt_srand($person * 7919 + $shot + 1);
        $v = array_map(fn ($x) => $x + $noise * mt_rand(-1000, 1000) / 1000, $v);
    }
    $n = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));

    return array_map(fn ($x) => $x / $n, $v);
}

function staffWithEmployee(array $employee = []): array
{
    $user = User::factory()->withRole(Permissions::STAFF_ROLE)->create();
    $emp = Employee::factory()->create($employee);
    $emp->forceFill(['user_id' => $user->id])->save();

    return [$user, $emp];
}

function enrolPayload(int $person, array $override = []): array
{
    return array_merge([
        'consent' => '1',
        'descriptors' => json_encode([faceVector($person, 1, 0.05), faceVector($person, 2, 0.05), faceVector($person, 3, 0.05)]),
        'poses' => ['lurus', 'kiri', 'kanan'],
        'photo' => UploadedFile::fake()->image('wajah.jpg', 720, 960),
    ], $override);
}

it('route HRIS hanya di host HRIS atau loopback, termasuk untuk owner', function () {
    $owner = User::factory()->withRole('owner')->create();
    $this->actingAs($owner)->get('http://team.eloasispadel.com/hris')->assertNotFound();
    $this->actingAs($owner)->get('http://hris.eloasispadel.com/hris')->assertOk();
    $this->actingAs($owner)->get('http://localhost/hris')->assertOk();
});

it('host HRIS mengarahkan tamu ke login portal HRIS dan karyawan ke beranda', function () {
    $this->get('http://hris.eloasispadel.com/')->assertRedirect(route('login', ['portal' => 'hris']));
    [$user] = staffWithEmployee();
    $this->actingAs($user)->get('http://hris.eloasispadel.com/')->assertRedirect(route('hris.home'));
});

it('menawarkan mode layar utama hanya di halaman HRIS', function () {
    $this->get('https://hris.eloasispadel.com/login')->assertOk()
        ->assertSee('href="/hris.webmanifest"', false)
        ->assertSee('name="apple-mobile-web-app-capable"', false);
    $this->get('https://team.eloasispadel.com/login')->assertOk()
        ->assertDontSee('href="/hris.webmanifest"', false);
});

it('karyawan yang masuk lewat Team tetap di Team dengan tombol ke HRIS, pengelola tetap ke dashboard', function () {
    [$user] = staffWithEmployee();
    $this->actingAs($user)->get('http://team.eloasispadel.com/')->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('auth/HrisOnly')->where('hrisUrl', 'https://hris.eloasispadel.com/hris'));
    $this->actingAs($user)->get('http://localhost/')->assertRedirect('http://localhost/hris');
    $this->actingAs(User::factory()->withRole('manager')->create())->get('http://team.eloasispadel.com/')->assertRedirect(route('dashboard'));
});

it('beranda tanpa izin absen ditolak, akun belum tertaut diberi pesan', function () {
    $this->actingAs(User::factory()->withRole('investor')->create())->get('http://hris.eloasispadel.com/hris')->assertForbidden();
    $this->actingAs(User::factory()->withRole(Permissions::STAFF_ROLE)->create())->get('http://hris.eloasispadel.com/hris')
        ->assertInertia(fn (Assert $page) => $page->component('hris/Home')->where('employee', null)->where('face', null));
});

it('mendaftarkan wajah: sidik terenkripsi, foto privat, tanpa sidik di log atau payload', function () {
    [$user, $employee] = staffWithEmployee(['name' => 'Rani']);
    $this->actingAs($user)->get('http://hris.eloasispadel.com/hris/face')->assertInertia(fn (Assert $page) => $page->component('hris/FaceEnrol')->where('employeeName', 'Rani'));

    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasNoErrors()->assertRedirect(route('hris.home'));

    $face = EmployeeFace::query()->sole();
    expect($face->employee_id)->toBe($employee->id)->and($face->status)->toBe('active')->and($face->model)->toBe('sface-2021dec-int8')
        ->and($face->descriptors)->toHaveCount(3)->and($face->created_by)->toBe($user->id);
    Storage::disk('local')->assertExists($face->photo_path);
    $raw = DB::table('employee_faces')->value('descriptors');
    expect($raw)->not->toContain('0.')->and(json_encode($face->toArray()))->not->toContain('descriptors');
    expect(json_encode(Activity::query()->get()->toArray()))->not->toContain((string) round(faceVector(1, 1, 0.05)[0], 6));

    $this->actingAs($user)->get('http://hris.eloasispadel.com/hris')->assertInertia(fn (Assert $page) => $page->has('face.enrolled_at')->missing('face.descriptors'));
    $this->actingAs($user)->get('http://hris.eloasispadel.com/hris/face')->assertRedirect(route('hris.home'));
});

it('menolak data pendaftaran yang tidak valid', function (Closure $payload, string $field) {
    [$user] = staffWithEmployee();
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', $payload())->assertSessionHasErrors($field);
    expect(EmployeeFace::query()->count())->toBe(0);
})->with([
    'tanpa persetujuan' => [fn () => enrolPayload(1, ['consent' => '0']), 'consent'],
    'urutan pose salah' => [fn () => enrolPayload(1, ['poses' => ['kiri', 'lurus', 'kanan']]), 'descriptors'],
    'dua foto saja' => [fn () => enrolPayload(1, ['descriptors' => json_encode([faceVector(1), faceVector(1)])]), 'descriptors'],
    'dimensi salah' => [fn () => enrolPayload(1, ['descriptors' => json_encode([array_fill(0, 64, 0.125), faceVector(1), faceVector(1)])]), 'descriptors.0'],
    'bukan vektor satuan' => [fn () => enrolPayload(1, ['descriptors' => json_encode([array_fill(0, 128, 1), faceVector(1), faceVector(1)])]), 'descriptors.0'],
    'berisi teks' => [fn () => enrolPayload(1, ['descriptors' => json_encode([array_fill(0, 128, 'a'), faceVector(1), faceVector(1)])]), 'descriptors.0'],
    'tiga orang berbeda' => [fn () => enrolPayload(1, ['descriptors' => json_encode([faceVector(1), faceVector(2), faceVector(3)])]), 'descriptors'],
    'bukan gambar' => [fn () => enrolPayload(1, ['photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]), 'photo'],
    'foto > 2 MB' => [fn () => enrolPayload(1, ['photo' => UploadedFile::fake()->image('besar.jpg')->size(2049)]), 'photo'],
]);

it('menolak wajah yang mirip karyawan lain dan mencatatnya untuk admin', function () {
    [$first] = staffWithEmployee();
    $this->actingAs($first)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(5))->assertSessionHasNoErrors();
    [$second, $employee] = staffWithEmployee(['name' => 'Penyusup']);

    $this->actingAs($second)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(5))->assertSessionHasErrors('descriptors');
    expect(EmployeeFace::query()->count())->toBe(1)->and(Storage::disk('local')->allFiles())->toHaveCount(1);
    $log = Activity::query()->where('event', 'face_conflict')->sole();
    expect($log->subject_id)->toBe($employee->id)->and($log->properties->keys()->sort()->values()->all())->toBe(['distance', 'other_employee_id']);

    // Orang lain yang memang berbeda tetap boleh.
    $this->actingAs($second)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(9))->assertSessionHasNoErrors();
    expect(EmployeeFace::query()->count())->toBe(2);
});

it('karyawan terdaftar tidak bisa menimpa wajahnya sendiri', function () {
    [$user] = staffWithEmployee();
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasNoErrors();
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(2))->assertSessionHasErrors('descriptors');
    expect(EmployeeFace::query()->count())->toBe(1);
});

it('akun belum tertaut atau karyawan nonaktif tidak bisa mendaftar', function () {
    $this->actingAs(User::factory()->withRole(Permissions::STAFF_ROLE)->create())->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasErrors('descriptors');
    [$user] = staffWithEmployee(['is_active' => false]);
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasErrors('descriptors');
    expect(EmployeeFace::query()->count())->toBe(0);
});

it('percobaan dibatasi 10 per 5 menit per akun', function () {
    [$user] = staffWithEmployee();
    $bad = fn () => enrolPayload(1, ['descriptors' => json_encode([faceVector(1), faceVector(2), faceVector(3)])]);
    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', $bad());
    }
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasErrors('descriptors');
    expect(session('errors')->first('descriptors'))->toContain('Terlalu banyak percobaan')
        ->and(EmployeeFace::query()->count())->toBe(0);
    $this->travel(301)->seconds();
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasNoErrors();
});

it('admin melihat status dan foto wajah lalu mereset; karyawan bisa mendaftar ulang', function () {
    [$user, $employee] = staffWithEmployee();
    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasNoErrors();
    $path = EmployeeFace::query()->sole()->photo_path;
    $manager = User::factory()->withRole('manager')->create();

    $this->actingAs($manager)->get(route('attendance.index'))->assertInertia(fn (Assert $page) => $page
        ->where('employees.0.face.has_photo', true)->has('employees.0.face.enrolled_at')->missing('employees.0.face.descriptors'));
    $this->actingAs($manager)->get(route('attendance.faces.photo', $employee))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($user)->get(route('attendance.faces.photo', $employee))->assertForbidden();

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('attendance.view');
    $this->actingAs($viewer)->delete(route('attendance.faces.reset', $employee))->assertForbidden();

    $this->actingAs($manager)->delete(route('attendance.faces.reset', $employee))->assertSessionHasNoErrors();
    $face = EmployeeFace::query()->sole();
    expect($face->status)->toBe('reset')->and($face->descriptors)->toBe([])->and($face->photo_path)->toBeNull()->and($face->reset_by)->toBe($manager->id);
    Storage::disk('local')->assertMissing($path);
    $this->actingAs($manager)->get(route('attendance.faces.photo', $employee))->assertNotFound();
    $this->actingAs($manager)->delete(route('attendance.faces.reset', $employee))->assertSessionHasErrors('face');

    $this->actingAs($user)->post('http://hris.eloasispadel.com/hris/face', enrolPayload(1))->assertSessionHasNoErrors();
    expect(EmployeeFace::query()->where('status', 'active')->count())->toBe(1);
});

it('pengguna login yang membuka halaman login diarahkan sesuai izin, bukan ke dashboard', function () {
    [$user] = staffWithEmployee();
    $this->actingAs($user)->get('/login')->assertRedirect('/');
    $this->actingAs(User::factory()->withRole('coach')->create())->get('/login')->assertRedirect('/');
});

it('tamu yang membuka /hris di host Team mendapat 404, bukan diarahkan ke login', function () {
    $this->get('http://team.eloasispadel.com/hris')->assertNotFound();
    $this->get('http://hris.eloasispadel.com/hris')->assertRedirect(route('login'));
});
