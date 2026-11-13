<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Academy\AcademyCompetition;
use App\Actions\Academy\AcademyOperations;
use App\Actions\Academy\EnrollAcademyStudent;
use App\Actions\Academy\SaveAcademyCatalog;
use App\Actions\Inventory\RecordInventoryMovement;
use App\Actions\Inventory\SaveInventoryItem;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyMatch;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademySession;
use App\Models\AcademyStudent;
use App\Models\AcademyTournament;
use App\Models\Court;
use App\Models\InventoryItem;
use App\Models\User;
use App\Services\Academy\AcademyRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Explicit local preview only. Never called by EssentialDataSeeder or deployment. */
class AcademyDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('demo') || DB::connection()->getDatabaseName() !== 'el_oasis_demo') {
            throw new RuntimeException('Data contoh Academy hanya untuk --env=demo / el_oasis_demo.');
        }
        $owner = User::query()->where('email', 'owner@eloasis.test')->firstOrFail();
        Auth::login($owner);
        DB::transaction(function () use ($owner): void {
            $teacher = User::query()->firstOrCreate(['email' => 'academy-coach@eloasis.test'], ['name' => 'Coach Academy (Contoh)', 'password' => Hash::make('password'), 'is_active' => true]);
            $teacher->assignRole('coach');
            $program = AcademyProgram::query()->where('slug', 'play')->firstOrFail();
            $package = AcademyPackage::query()->where('program_id', $program->id)->firstOrFail();
            $catalog = app(SaveAcademyCatalog::class);
            $classes = [];
            foreach (['08:00', '10:00'] as $i => $time) {
                $name = 'Contoh Academy '.($i + 1).' · Play Better';
                $class = AcademyClass::query()->where('name', $name)->first();
                if (! $class) {
                    foreach (Court::query()->where('is_active', true)->get() as $candidateCourt) {
                        foreach (['06:00', '08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00'] as $candidateTime) {
                            try {
                                $class = $catalog->handle('classes', ['name' => $name, 'cycle' => 'Siklus contoh November 2026', 'program_id' => $program->id, 'coach_user_id' => $teacher->id, 'court_id' => $candidateCourt->id, 'start_date' => '2026-11-02', 'days' => [2, 4], 'start_time' => $candidateTime, 'duration_minutes' => 90, 'weeks' => 8, 'capacity' => 4], $owner);
                                break 2;
                            } catch (ValidationException) {
                                // Try a free slot without changing any existing booking.
                            }
                        }
                    }
                    if (! $class) {
                        throw new RuntimeException('Tidak ada jadwal kosong untuk kelas contoh.');
                    }
                }
                $classes[] = $class;
            }
            $names = ['Rani Wijaya', 'Bimo Saputra', 'Cindy Laras', 'Fadli Akbar', 'Kevin Pratama', 'Lina Putri', 'Gita Anggraini', 'Joko Santoso'];
            $students = [];
            foreach ($names as $i => $name) {
                $studentName = $name.' (Contoh Academy)';
                $account = $i === 0 ? User::query()->firstOrCreate(['email' => 'student@eloasis.test'], ['name' => $name.' (Contoh Academy)', 'password' => Hash::make('password'), 'is_active' => true]) : null;
                $account?->assignRole('student');
                $student = AcademyStudent::query()->where('name', $studentName)->first() ?? $catalog->handle('students', ['name' => $studentName, 'phone' => '08120000100'.($i + 1), 'user_id' => $account?->id, 'program_id' => $program->id, 'side' => $i % 2 === 0 ? 'right' : 'left', 'joined_on' => '2026-11-01', 'is_active' => true, 'video_consent' => false, 'partner_opt_in' => true, 'team_candidate' => false, 'notes' => 'Data contoh lokal Academy, bukan data pelanggan riil.'], $owner);
                $students[] = $student;
                $class = $classes[intdiv($i, 4)];
                $enrollment = AcademyEnrollment::query()->where('student_id', $student->getKey())->first() ?? app(EnrollAcademyStudent::class)->handle(['student_id' => $student->getKey(), 'package_id' => $package->id, 'class_id' => $class->getKey(), 'start_date' => '2026-11-01', 'targets' => ['Lob sudut lalu maju bersama pasangan', 'Back-glass masuk 7 dari 10']], $owner);
                foreach (['initial' => '2026-11-03', 'middle' => '2026-11-12'] as $stage => $date) {
                    app(AcademyOperations::class)->handle('assessment', ['student_id' => $student->getKey(), 'class_id' => $class->getKey(), 'stage' => $stage, 'date' => $date, 'scores' => array_fill_keys(array_keys(AcademyRules::ASPECTS), $stage === 'initial' ? 2 : 3), 'tests' => array_fill_keys(array_keys(AcademyRules::TESTS), $stage === 'initial' ? 4 : 7), 'notes' => 'Contoh perkembangan murid.', 'report' => '', 'video_url' => ''], $owner);
                }
            }
            foreach ($classes as $class) {
                foreach (AcademySession::query()->where('class_id', $class->getKey())->whereDate('date', '<=', '2026-11-12')->get() as $session) {
                    $attendance = AcademyEnrollment::query()->where('class_id', $class->getKey())->get()->map(fn (AcademyEnrollment $e): array => ['enrollment_id' => $e->id, 'status' => 'present', 'notes' => 'Contoh latihan selesai'])->all();
                    app(AcademyOperations::class)->handle('lesson', ['id' => $session->id, 'summary' => 'Materi dan drill selesai sesuai rencana.', 'blocks' => $session->blocks, 'status' => 'completed', 'attendance' => $attendance], $owner);
                }
            }
            $name = 'Contoh Americano Academy';
            if (! AcademyTournament::query()->where('name', $name)->exists()) {
                $t = $catalog->handle('tournaments', ['name' => $name, 'format' => 'americano', 'date' => '2026-11-12', 'start_time' => '15:00', 'courts' => 2, 'points' => 21, 'rounds' => 3, 'program_id' => null, 'fee' => null, 'description' => 'Turnamen contoh untuk mencoba klasemen dan rating.'], $owner);
                foreach ($students as $student) {
                    app(AcademyCompetition::class)->handle('join-tournament', ['id' => $t->getKey(), 'student_id' => $student->getKey(), 'join' => true], $owner);
                }
                app(AcademyCompetition::class)->handle('start-tournament', ['id' => $t->getKey()], $owner);
                foreach (AcademyMatch::query()->where('tournament_id', $t->getKey())->get() as $match) {
                    app(AcademyCompetition::class)->handle('match', ['id' => $match->id, 'date' => '2026-11-12', 'team_a' => $match->team_a, 'team_b' => $match->team_b, 'score_a' => 12, 'score_b' => 9, 'stats' => []], $owner);
                }
                app(AcademyCompetition::class)->handle('finish-tournament', ['id' => $t->getKey()], $owner);
            }
            foreach ([['Bola latihan (Contoh)', 'Peralatan olahraga', 'buah', 48, 12], ['Raket sewa (Contoh)', 'Peralatan olahraga', 'buah', 12, 4], ['Cone latihan (Contoh)', 'Alat latihan', 'buah', 20, 6], ['Cairan pembersih (Contoh)', 'Kebersihan', 'botol', 8, 3]] as [$name, $category, $unit, $quantity, $minimum]) {
                if (InventoryItem::query()->where('name', $name)->exists()) {
                    continue;
                }
                $item = app(SaveInventoryItem::class)->handle(['name' => $name, 'category' => $category, 'unit' => $unit, 'location' => 'Gudang klub', 'minimum_quantity' => $minimum, 'notes' => 'Contoh lokal', 'is_active' => true], $owner);
                app(RecordInventoryMovement::class)->handle($item, 'received', $quantity, today()->toDateString(), 'Stok awal contoh', $owner);
            }
        });
        Auth::logout();
    }
}
