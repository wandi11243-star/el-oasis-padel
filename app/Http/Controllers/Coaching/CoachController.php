<?php

declare(strict_types=1);

namespace App\Http\Controllers\Coaching;

use App\Enums\CoachLevel;
use App\Enums\CoachSessionStatus;
use App\Http\Controllers\Controller;
use App\Models\Coach;
use App\Models\CoachSession;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M4 — Profil coach (F2-01). BR-45 (peringatan fee > tarif di UI), BR-46, BR-47.
 */
class CoachController extends Controller
{
    public function index(Request $request): Response
    {
        $monthStart = today()->startOfMonth()->toDateString();
        $monthEnd = today()->endOfMonth()->toDateString();
        $active = fn ($q) => $q->whereBetween('date', [$monthStart, $monthEnd])
            ->where('status', '!=', CoachSessionStatus::Cancelled);

        $user = $request->user();
        $canViewAllSessions = (bool) $user?->can('coach-session.view-all');
        $canViewOwnSessions = (bool) $user?->can('coach-session.view-own');
        $sessionDetails = fn (CoachSession $session): array => [
            'id' => $session->id,
            'date' => $session->date->toDateString(),
            'start_hour' => $session->start_hour,
            'status' => $session->status->value,
        ];

        $coaches = Coach::query()
            ->with('user:id,name,email')
            ->when($canViewAllSessions || $canViewOwnSessions, function ($query) use ($canViewAllSessions, $user) {
                $scope = fn ($relation) => $relation
                    ->select('id', 'coach_id', 'date', 'start_hour', 'status')
                    ->when(! $canViewAllSessions, fn ($sessions) => $sessions->whereHas('coach', fn ($coach) => $coach->where('user_id', $user?->id)));

                $query->with(['upcomingSessions' => $scope, 'recentSessions' => $scope]);
            })
            ->withCount(['sessions as month_sessions' => $active])
            ->withSum(['sessions as month_minutes' => $active], 'duration_minutes')
            ->orderByDesc('is_active')->orderBy('name')
            ->get()
            ->map(fn (Coach $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'specialization' => $c->specialization,
                'level' => $c->level->value,
                'phone' => $c->phone,
                'rate_per_hour' => $c->rate_per_hour,
                'rate_per_participant_session' => $c->rate_per_participant_session,
                'fee_per_hour' => $c->fee_per_hour,
                'margin_per_hour' => $c->marginPerHour(),
                'available_days' => $c->available_days,
                'available_hours' => $c->available_hours,
                'bio' => $c->bio,
                'photo_url' => $c->photoUrl(),
                'is_active' => $c->is_active,
                'user_id' => $c->user_id,
                'user_name' => $c->user?->name,
                'session_details' => $canViewAllSessions || ($canViewOwnSessions && $c->user_id === $user->id)
                    ? [
                        'upcoming' => $c->upcomingSessions->map($sessionDetails),
                        'recent' => $c->recentSessions->map($sessionDetails),
                    ]
                    : null,
                'month_sessions' => (int) $c->getAttribute('month_sessions'),
                'month_hours' => round((int) $c->getAttribute('month_minutes') / 60, 1),
            ]);

        $canManage = (bool) $request->user()?->can('coach.manage');

        return Inertia::render('coaches/Index', [
            'coaches' => $coaches,
            'canManage' => $canManage,
            // Akun yang bisa dihubungkan sebagai login coach (belum terhubung ke coach lain).
            'users' => $canManage
                ? User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'email'])
                    ->map(fn (User $u) => ['id' => $u->id, 'label' => "{$u->name} ({$u->email})"])
                : [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $coach = Coach::query()->create($data);
        $this->storePhoto($request, $coach);

        return $this->toast(__('Coach :name ditambahkan.', ['name' => $coach->name]));
    }

    public function update(Request $request, Coach $coach): RedirectResponse
    {
        $coach->update($this->validated($request, $coach));
        $this->storePhoto($request, $coach);

        return $this->toast(__('Profil coach diperbarui.'));
    }

    public function destroy(Coach $coach): RedirectResponse
    {
        if ($coach->sessions()->exists()) {
            throw ValidationException::withMessages([
                'coach' => __('Coach punya riwayat sesi — nonaktifkan saja statusnya.'), // BR-46
            ]);
        }

        if ($coach->photo_path) {
            Storage::disk('public_uploads')->delete($coach->photo_path);
        }

        $coach->delete();

        return $this->toast(__('Coach dihapus.'), 'info');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Coach $coach = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'specialization' => ['nullable', 'string', 'max:100'],
            'level' => ['required', Rule::enum(CoachLevel::class)],
            'phone' => ['nullable', 'string', 'max:20'],
            'rate_per_hour' => ['required', 'integer', 'min:0'],
            'rate_per_participant_session' => ['nullable', 'integer', 'min:0'],
            'fee_per_hour' => ['required', 'integer', 'min:0'],
            'available_days' => ['nullable', 'string', 'max:100'],
            'available_hours' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean'],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('coaches', 'user_id')->ignore($coach?->id)],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'user_id.unique' => __('Akun ini sudah terhubung ke coach lain.'),
        ], [
            'name' => 'nama', 'rate_per_hour' => 'tarif', 'fee_per_hour' => 'fee', 'photo' => 'foto',
        ]);

        unset($data['photo']);

        return $data;
    }

    private function storePhoto(Request $request, Coach $coach): void
    {
        $file = $request->file('photo');

        if (! $file) {
            return;
        }

        if ($coach->photo_path) {
            Storage::disk('public_uploads')->delete($coach->photo_path);
        }

        $coach->update(['photo_path' => $file->store('coaches', 'public_uploads')]);
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
