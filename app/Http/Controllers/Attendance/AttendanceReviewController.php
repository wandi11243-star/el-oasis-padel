<?php

declare(strict_types=1);

namespace App\Http\Controllers\Attendance;

use App\Actions\Attendance\DecidePunch;
use App\Actions\Attendance\PurgePunchPhotos;
use App\Actions\Attendance\RecordManualPunch;
use App\Http\Controllers\Controller;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** HRIS H5 — persetujuan, koreksi, foto, dan hapus foto lama (docs/25 §9, BR-124). */
class AttendanceReviewController extends Controller
{
    public function decide(Request $request, AttendancePunch $punch, DecidePunch $action): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], ['note' => 'catatan']);
        $action->handle($punch, $data['decision'] === 'approve', $data['note'] ?? null, $this->user($request));

        return $this->toast($data['decision'] === 'approve' ? __('Absen disetujui.') : __('Absen ditolak.'), $data['decision'] === 'approve' ? 'success' : 'info');
    }

    public function manual(Request $request, RecordManualPunch $action): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'work_date' => ['required', 'date_format:Y-m-d'],
            'direction' => ['required', Rule::in([AttendancePunch::IN, AttendancePunch::OUT])],
            'time' => ['required', 'date_format:Y-m-d\TH:i'],
            'reason' => ['required', 'string', 'max:500'],
        ], [], ['employee_id' => 'karyawan', 'work_date' => 'tanggal kerja', 'direction' => 'jenis', 'time' => 'jam', 'reason' => 'alasan']);

        $action->handle(
            Employee::query()->findOrFail((int) $data['employee_id']),
            CarbonImmutable::parse($data['work_date'])->startOfDay(),
            (string) $data['direction'],
            CarbonImmutable::createFromFormat('Y-m-d\TH:i', (string) $data['time']) ?: throw new \InvalidArgumentException,
            (string) $data['reason'],
            $this->user($request),
        );

        return $this->toast(__('Absen manual tersimpan.'));
    }

    /** Foto absen: attendance.view / attendance.manage, tanpa cache. */
    public function photo(Request $request, AttendancePunch $punch): StreamedResponse
    {
        abort_unless($request->user()?->canAny(['attendance.view', 'attendance.manage']), 403);
        abort_unless($punch->photo_path && Storage::disk('local')->exists($punch->photo_path), 404);

        return Storage::disk('local')->response($punch->photo_path, null, ['Cache-Control' => 'private, no-store']);
    }

    public function purge(Request $request, PurgePunchPhotos $action): RedirectResponse
    {
        $data = $request->validate(['months' => ['required', 'integer', Rule::in(PurgePunchPhotos::MONTHS)]]);
        $count = $action->handle((int) $data['months'], $this->user($request));

        return $this->toast(__(':count foto absen dihapus. Catatan jam dan lokasi tetap disimpan.', ['count' => $count]), 'info');
    }

    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
