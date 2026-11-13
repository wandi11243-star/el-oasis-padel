<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Actions\CourtBlocks\DeleteCourtBlock;
use App\Models\AcademyAssessment;
use App\Models\AcademyAttendance;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademyRequest;
use App\Models\AcademySession;
use App\Models\AcademySetting;
use App\Models\AcademyStudent;
use App\Models\CourtBlock;
use App\Models\User;
use App\Services\Academy\AcademyRules;
use App\Services\Finance\FinancePostingService;
use App\Services\Finance\PostingEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AcademyOperations
{
    public function __construct(private readonly AcademyRules $rules, private readonly FinancePostingService $finance) {}

    /** @param array<string, mixed> $data */
    public function handle(string $operation, array $data, User $by): void
    {
        abort_unless($by->can('academy.access'), 403);
        DB::transaction(function () use ($operation, $data, $by): void {
            match ($operation) {
                'enroll' => app(EnrollAcademyStudent::class)->handle($data, $by),
                'enrollment' => $this->enrollment($data, $by),
                'lesson' => $this->lesson($data, $by),
                'makeup' => $this->makeup($data, $by),
                'assessment' => $this->assessment($data, $by),
                'payment' => $this->payment($data, $by),
                'request' => $this->request($data, $by),
                'resolve-request' => $this->resolveRequest($data, $by),
                'preferences' => $this->preferences($data, $by),
                'promote' => $this->promote($data, $by),
                'cancel-class' => $this->cancelClass($data, $by),
                default => abort(404),
            };
        });
    }

    /** @param array<string, mixed> $data */
    private function enrollment(array $data, User $by): void
    {
        abort_unless($by->can('academy.manage'), 403);
        $d = Validator::make($data, ['id' => ['required', 'integer'], 'status' => ['required', Rule::in(['active', 'completed'])], 'class_id' => ['nullable', 'integer', 'exists:academy_classes,id'], 'targets' => ['present', 'array', 'max:10'], 'targets.*' => ['string', 'max:500']])->validate();
        $enrollment = AcademyEnrollment::query()->lockForUpdate()->findOrFail((int) $d['id']);
        $classId = isset($d['class_id']) ? (int) $d['class_id'] : null;
        if ($enrollment->class_id !== null && $enrollment->class_id !== $classId) {
            throw ValidationException::withMessages(['class_id' => 'Paket yang sudah memiliki kelas tidak dapat dipindah. Selesaikan paket dan buat pendaftaran baru.']);
        }
        if ($d['status'] === 'active' && $enrollment->status === 'completed') {
            throw ValidationException::withMessages(['status' => 'Paket selesai tidak diaktifkan ulang. Buat pendaftaran baru.']);
        }
        if ($classId && $enrollment->class_id === null && $d['status'] === 'active') {
            $class = AcademyClass::query()->lockForUpdate()->findOrFail($classId);
            app(EnrollAcademyStudent::class)->assertCapacity($class, AcademyPackage::query()->findOrFail($enrollment->package_id), AcademyStudent::query()->findOrFail($enrollment->student_id));
        }
        $enrollment->update(['class_id' => $classId, 'status' => $d['status'] === 'active' && ! $classId ? 'waiting' : $d['status'], 'targets' => $d['targets']]);
    }

    /** @param array<string, mixed> $data */
    private function lesson(array $data, User $by): void
    {
        $d = Validator::make($data, [
            'id' => ['required', 'integer'], 'summary' => ['nullable', 'string', 'max:4000'],
            'blocks' => ['required', 'array', 'size:5'], 'blocks.*.minutes' => ['required', 'integer', 'between:1,240'], 'blocks.*.label' => ['required', 'string', 'max:150'], 'blocks.*.text' => ['required', 'string', 'max:2000'],
            'attendance' => ['present', 'array', 'max:60'], 'attendance.*.enrollment_id' => ['required', 'integer', 'distinct'], 'attendance.*.status' => ['nullable', Rule::in(['present', 'leave', 'absent'])], 'attendance.*.notes' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['scheduled', 'completed'])],
        ])->validate();
        $session = AcademySession::query()->lockForUpdate()->findOrFail((int) $d['id']);
        $class = AcademyClass::query()->findOrFail($session->class_id);
        Gate::forUser($by)->authorize('teach', $class);
        if ($session->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'Sesi sudah dibatalkan.']);
        }
        if ($d['status'] === 'completed' && $session->date->isFuture()) {
            throw ValidationException::withMessages(['status' => 'Sesi mendatang belum dapat diselesaikan.']);
        }
        /** @var list<array{minutes: int, label: string, text: string}> $blocks */
        $blocks = $d['blocks'];
        if (array_sum(array_column($blocks, 'minutes')) !== $class->duration_minutes) {
            throw ValidationException::withMessages(['blocks' => 'Total menit rencana harus sama dengan durasi sesi.']);
        }
        /** @var list<array{enrollment_id: int, status: string|null, notes?: string|null}> $rows */
        $rows = $d['attendance'];
        foreach ($rows as $row) {
            $enrollment = AcademyEnrollment::query()->lockForUpdate()->findOrFail((int) $row['enrollment_id']);
            $attendance = AcademyAttendance::query()->where('session_id', $session->id)->where('enrollment_id', $enrollment->id)->first();
            if ($enrollment->status !== 'active' && ! $attendance) {
                throw ValidationException::withMessages(['attendance' => 'Tidak dapat menambah absensi baru ke paket yang sudah selesai.']);
            }
            $guest = $attendance->is_makeup ?? false;
            if ((! $guest && ($enrollment->class_id !== $class->id || $enrollment->start_date->gt($session->date))) || ($guest && $row['status'] === 'leave')) {
                throw ValidationException::withMessages(['attendance' => 'Peserta atau status pengganti tidak sesuai dengan sesi ini.']);
            }
            $before = $this->rules->usage($enrollment);
            $attendance = AcademyAttendance::query()->updateOrCreate(['session_id' => $session->id, 'enrollment_id' => $enrollment->id], ['status' => $row['status'], 'notes' => $row['notes'] ?? null, 'is_makeup' => $guest]);
            $after = $this->rules->usage($enrollment);
            $guestCount = AcademyAttendance::query()->where('enrollment_id', $enrollment->id)->where('is_makeup', true)->count();
            if ($after['used'] > $enrollment->session_quota || $guestCount > min($after['leave'], $enrollment->makeup_quota)) {
                throw ValidationException::withMessages(['attendance' => 'Perubahan melewati kuota paket atau membatalkan jatah pengganti yang sudah dipakai/dipesan.']);
            }
            if ($before['left'] === 0 && $enrollment->status !== 'active' && ! $attendance->wasRecentlyCreated && $after['used'] > $before['used']) {
                throw ValidationException::withMessages(['attendance' => 'Paket telah selesai.']);
            }
        }
        if ($d['status'] === 'completed') {
            $roster = AcademyEnrollment::query()->where('class_id', $class->id)->where('status', 'active')->whereDate('start_date', '<=', $session->date)->pluck('id');
            $guests = AcademyAttendance::query()->where('session_id', $session->id)->where('is_makeup', true)->pluck('enrollment_id');
            $expected = $roster->merge($guests)->unique();
            if (AcademyAttendance::query()->where('session_id', $session->id)->whereIn('enrollment_id', $expected)->whereNotNull('status')->count() !== $expected->count()) {
                throw ValidationException::withMessages(['attendance' => 'Lengkapi absensi semua peserta sebelum menyelesaikan sesi.']);
            }
        }
        $session->update(['blocks' => $blocks, 'summary' => $d['summary'], 'status' => $d['status']]);
    }

    /** @param array<string, mixed> $data */
    private function makeup(array $data, User $by): void
    {
        $d = Validator::make($data, ['session_id' => ['required', 'integer'], 'enrollment_id' => ['required', 'integer']])->validate();
        $session = AcademySession::query()->lockForUpdate()->findOrFail((int) $d['session_id']);
        $class = AcademyClass::query()->lockForUpdate()->findOrFail($session->class_id);
        Gate::forUser($by)->authorize('teach', $class);
        $enrollment = AcademyEnrollment::query()->lockForUpdate()->findOrFail((int) $d['enrollment_id']);
        $usage = $this->rules->usage($enrollment);
        $ownClass = $enrollment->class_id ? AcademyClass::query()->findOrFail($enrollment->class_id) : null;
        $last = $ownClass ? AcademySession::query()->where('class_id', $ownClass->id)->max('date') : null;
        if ($session->status !== 'scheduled' || $enrollment->status !== 'active' || ! $ownClass || $ownClass->program_id !== $class->program_id || $ownClass->id === $class->id || $usage['makeup_left'] < 1 || $usage['left'] < 1 || $session->date->lt($enrollment->start_date) || ! $last || $session->date->gt((string) $last)) {
            throw ValidationException::withMessages(['enrollment_id' => 'Sesi pengganti harus sesuai level, kuota, dan rentang siklus aktif.']);
        }
        $rosterIds = AcademyEnrollment::query()->where('class_id', $class->id)->where('status', 'active')->whereDate('start_date', '<=', $session->date)->pluck('id');
        $leaveCount = AcademyAttendance::query()->where('session_id', $session->id)->whereIn('enrollment_id', $rosterIds)->where('status', 'leave')->count();
        $roster = $rosterIds->count() - $leaveCount;
        $guests = AcademyAttendance::query()->where('session_id', $session->id)->where('is_makeup', true)->count();
        if ($roster + $guests >= $class->capacity) {
            throw ValidationException::withMessages(['session_id' => 'Kapasitas sesi sudah penuh.']);
        }
        if (AcademyAttendance::query()->where('session_id', $session->id)->where('enrollment_id', $enrollment->id)->exists()) {
            throw ValidationException::withMessages(['enrollment_id' => 'Murid sudah terdaftar di sesi ini.']);
        }
        AcademyAttendance::query()->create(['session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'is_makeup' => true]);
    }

    /** @param array<string, mixed> $data */
    private function assessment(array $data, User $by): void
    {
        $rules = ['student_id' => ['required', 'integer'], 'class_id' => ['required', 'integer'], 'stage' => ['required', Rule::in(['initial', 'middle', 'final'])], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'scores' => ['required', 'array:'.implode(',', array_keys(AcademyRules::ASPECTS))], 'tests' => ['required', 'array:'.implode(',', array_keys(AcademyRules::TESTS))], 'notes' => ['nullable', 'string', 'max:3000'], 'report' => ['nullable', 'string', 'max:4000'], 'video_url' => ['nullable', 'url:http,https', 'max:1000']];
        foreach (array_keys(AcademyRules::ASPECTS) as $key) {
            $rules['scores.'.$key] = ['required', 'numeric', 'between:1,5', 'multiple_of:0.5'];
        }
        foreach (array_keys(AcademyRules::TESTS) as $key) {
            $rules['tests.'.$key] = ['required', 'integer', 'between:0,10'];
        }
        $d = Validator::make($data, $rules)->validate();
        $class = AcademyClass::query()->lockForUpdate()->findOrFail((int) $d['class_id']);
        Gate::forUser($by)->authorize('teach', $class);
        $student = AcademyStudent::query()->lockForUpdate()->findOrFail((int) $d['student_id']);
        if (! AcademyEnrollment::query()->where('class_id', $class->id)->where('student_id', $student->id)->exists()) {
            throw ValidationException::withMessages(['student_id' => 'Murid tidak terdaftar di kelas ini.']);
        }
        if (! $student->video_consent && ! empty($d['video_url'])) {
            throw ValidationException::withMessages(['video_url' => 'Murid belum menyetujui perekaman video.']);
        }
        $previous = AcademyAssessment::query()->where('student_id', $student->id)->where('class_id', $class->id)->where('stage', '!=', $d['stage'])->whereDate('date', '<=', $d['date'])->latest('date')->first();
        /** @var array<string, int|float> $scores */
        $scores = array_map(fn (mixed $v): float => (float) $v, (array) $d['scores']);
        /** @var array<string, int> $tests */
        $tests = array_map(fn (mixed $v): int => (int) $v, (array) $d['tests']);
        AcademyAssessment::query()->updateOrCreate(['student_id' => $student->id, 'class_id' => $class->id, 'stage' => $d['stage']], [
            'date' => $d['date'], 'coach_user_id' => $by->id, 'scores' => $scores, 'tests' => $tests,
            'report' => ($d['report'] ?? '') ?: $this->rules->report($scores, $tests, $previous), 'notes' => $d['notes'] ?? null, 'video_url' => $d['video_url'] ?? null,
        ]);
    }

    /** @param array<string, mixed> $data */
    private function payment(array $data, User $by): void
    {
        abort_unless($by->can('academy.finance'), 403);
        $d = Validator::make($data, ['id' => ['required', 'integer'], 'amount' => ['required', 'integer', 'between:0,1000000000000'], 'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'], 'method' => ['required', Rule::in(['cash', 'transfer', 'qris', 'card', 'other'])]])->validate();
        $enrollment = AcademyEnrollment::query()->lockForUpdate()->findOrFail((int) $d['id']);
        if ($enrollment->paid_on !== null) {
            throw ValidationException::withMessages(['amount' => 'Pembayaran paket sudah dicatat.']);
        }
        if ($enrollment->price_snapshot !== null && (int) $d['amount'] !== $enrollment->price_snapshot) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus sesuai harga paket saat pendaftaran.']);
        }
        $enrollment->update(['price_snapshot' => $enrollment->price_snapshot ?? (int) $d['amount'], 'paid_amount' => (int) $d['amount'], 'paid_on' => $d['date'], 'payment_method' => $d['method']]);
        $this->finance->sync($enrollment, [PostingEntry::income('academy_fees', CarbonImmutable::parse((string) $d['date']), 'Pembayaran paket Academy #'.$enrollment->id, (int) $d['amount'])]);
    }

    /** @param array<string, mixed> $data */
    private function request(array $data, User $by): void
    {
        $d = Validator::make($data, ['type' => ['required', Rule::in(['prospect', 'package', 'leave', 'partner'])], 'session_id' => ['nullable', 'integer', 'exists:academy_sessions,id'], 'package_id' => ['nullable', 'integer', 'exists:academy_packages,id'], 'name' => ['required_if:type,prospect', 'nullable', 'string', 'max:150'], 'phone' => ['required_if:type,prospect', 'nullable', 'string', 'max:40'], 'experience' => ['nullable', 'string', 'max:255'], 'reason' => ['required_if:type,leave,partner', 'nullable', 'string', 'max:2000']])->validate();
        $student = AcademyStudent::query()->where('user_id', $by->id)->where('is_active', true)->first();
        if ($d['type'] !== 'prospect' && ! $student) {
            throw ValidationException::withMessages(['type' => 'Akun belum terhubung dengan profil murid aktif.']);
        }
        if ($d['type'] === 'leave') {
            $session = AcademySession::query()->findOrFail((int) ($d['session_id'] ?? 0));
            if ($session->status !== 'scheduled' || ! AcademyEnrollment::query()->where('student_id', $student->id)->where('class_id', $session->class_id)->where('status', 'active')->whereDate('start_date', '<=', $session->date)->exists()) {
                throw ValidationException::withMessages(['session_id' => 'Sesi tidak termasuk jadwal aktif Anda.']);
            }
            if (CarbonImmutable::parse($session->date->toDateString().' '.$session->start_time)->isPast()) {
                throw ValidationException::withMessages(['session_id' => 'Sesi sudah dimulai. Hubungi admin untuk koreksi.']);
            }
        }
        if ($d['type'] === 'package' && (! isset($d['package_id']) || ! AcademyPackage::query()->whereKey((int) $d['package_id'])->where('is_active', true)->exists())) {
            throw ValidationException::withMessages(['package_id' => 'Pilih paket aktif.']);
        }
        // User lock serializes duplicate submissions from the same account.
        User::query()->whereKey($by->id)->lockForUpdate()->firstOrFail();
        if (AcademyRequest::query()->where('created_by', $by->id)->where('type', $d['type'])->where('status', 'pending')->where('session_id', $d['session_id'] ?? null)->where('package_id', $d['package_id'] ?? null)->exists()) {
            throw ValidationException::withMessages(['type' => 'Permintaan yang sama masih menunggu tanggapan.']);
        }
        AcademyRequest::query()->create($d + ['student_id' => $student?->id, 'created_by' => $by->id, 'status' => 'pending']);
    }

    /** @param array<string, mixed> $data */
    private function resolveRequest(array $data, User $by): void
    {
        abort_unless($by->can('academy.manage'), 403);
        $d = Validator::make($data, ['id' => ['required', 'integer'], 'status' => ['required', Rule::in(['approved', 'rejected'])], 'response' => ['required', 'string', 'max:2000'], 'allow_late' => ['nullable', 'boolean'], 'class_id' => ['nullable', 'integer', 'exists:academy_classes,id']])->validate();
        $request = AcademyRequest::query()->lockForUpdate()->findOrFail((int) $d['id']);
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Permintaan sudah ditanggapi.']);
        }
        if ($d['status'] === 'approved' && $request->type === 'leave') {
            $session = AcademySession::query()->findOrFail($request->session_id);
            $enrollment = AcademyEnrollment::query()->where('student_id', $request->student_id)->where('class_id', $session->class_id)->where('status', 'active')->lockForUpdate()->firstOrFail();
            $cutoff = AcademySetting::query()->findOrFail(1)->leave_cutoff_hours;
            $start = CarbonImmutable::parse($session->date->toDateString().' '.$session->start_time);
            if (($request->created_at === null || $start->subHours($cutoff)->lt($request->created_at)) && ! ($d['allow_late'] ?? false)) {
                throw ValidationException::withMessages(['status' => 'Pengajuan melewati batas izin. Centang persetujuan khusus untuk memberikan jatah pengganti, atau tolak permintaan.']);
            }
            $attendance = AcademyAttendance::query()->firstOrNew(['session_id' => $session->id, 'enrollment_id' => $enrollment->id]);
            if ($attendance->exists && $attendance->status === 'present') {
                throw ValidationException::withMessages(['status' => 'Murid sudah dicatat hadir. Koreksi melalui sesi terlebih dahulu.']);
            }
            $attendance->fill(['status' => 'leave', 'notes' => $request->reason, 'is_makeup' => false])->save();
        }
        if ($d['status'] === 'approved' && $request->type === 'package') {
            app(EnrollAcademyStudent::class)->handle(['student_id' => $request->student_id, 'package_id' => $request->package_id, 'class_id' => $d['class_id'] ?? null, 'start_date' => today()->toDateString(), 'targets' => []], $by);
        }
        if ($d['status'] === 'approved' && $request->type === 'prospect') {
            app(ProcessAcademyProspect::class)->handle($request, $data, $by);
        }
        $request->update(['status' => $d['status'], 'response' => $d['response']]);
    }

    /** @param array<string, mixed> $data */
    private function preferences(array $data, User $by): void
    {
        $d = Validator::make($data, ['partner_opt_in' => ['required', 'boolean'], 'video_consent' => ['required', 'boolean']])->validate();
        $student = AcademyStudent::query()->where('user_id', $by->id)->where('is_active', true)->lockForUpdate()->firstOrFail();
        $student->update($d);
    }

    /** @param array<string, mixed> $data */
    private function promote(array $data, User $by): void
    {
        abort_unless($by->can('academy.manage'), 403);
        $id = Validator::make($data, ['assessment_id' => ['required', 'integer']])->validate();
        $assessment = AcademyAssessment::query()->findOrFail((int) $id['assessment_id']);
        $student = AcademyStudent::query()->lockForUpdate()->findOrFail($assessment->student_id);
        $class = AcademyClass::query()->findOrFail($assessment->class_id);
        $promotion = $this->rules->promotion($assessment);
        $next = $promotion['next'] ? AcademyProgram::query()->where('slug', $promotion['next'])->where('is_active', true)->first() : null;
        if ($assessment->stage !== 'final' || ! $promotion['ready'] || ! $next || $class->program_id !== $student->program_id) {
            throw ValidationException::withMessages(['assessment_id' => 'Evaluasi akhir belum memenuhi syarat kenaikan program.']);
        }
        $student->update(['program_id' => $next->id]);
    }

    /** @param array<string, mixed> $data */
    private function cancelClass(array $data, User $by): void
    {
        abort_unless($by->can('academy.manage'), 403);
        $d = Validator::make($data, ['id' => ['required', 'integer']])->validate();
        $class = AcademyClass::query()->lockForUpdate()->findOrFail((int) $d['id']);
        foreach (AcademySession::query()->where('class_id', $class->id)->where('status', 'scheduled')->lockForUpdate()->get() as $session) {
            $block = $session->court_block_id ? CourtBlock::query()->find($session->court_block_id) : null;
            AcademyAttendance::query()->where('session_id', $session->id)->where('is_makeup', true)->whereNull('status')->get()->each->delete();
            foreach (AcademyRequest::query()->where('session_id', $session->id)->where('status', 'pending')->get() as $request) {
                $request->update(['status' => 'rejected', 'response' => 'Sesi dibatalkan oleh pengelola Academy.']);
            }
            $session->update(['status' => 'cancelled', 'court_block_id' => null]);
            if ($block) {
                app(DeleteCourtBlock::class)->handle($block, $by);
            }
        }
        $class->update(['status' => 'cancelled']);
    }
}
