<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Reservations\MarkTrialFollowUp;
use App\Actions\Settings\UpdateClubSettings;
use App\Models\Reservation;
use App\Models\User;
use App\Services\Reservations\TrialFollowUpService;
use App\Settings\ClubSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * F6-39 — Follow-up booking trial lewat WhatsApp (BR-140).
 */
class TrialFollowUpController extends Controller
{
    public function index(Request $request, TrialFollowUpService $trials, ClubSettings $settings): Response
    {
        $filters = $request->validate([
            'tab' => ['nullable', Rule::in(TrialFollowUpService::TABS)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $tab = $filters['tab'] ?? 'pending';
        /** @var User $user */
        $user = $request->user();
        $canUpdate = $user->can('reservation.update');

        return Inertia::render('reservations/Trials', [
            'filters' => ['tab' => $tab, 'q' => $filters['q'] ?? ''],
            'counts' => $trials->counts(),
            'trials' => $trials->page($tab, $filters['q'] ?? null),
            'numbers' => $canUpdate && $tab === 'pending' ? $trials->pendingNumbers() : [],
            'template' => $settings->trial_follow_up_message,
            'defaultTemplate' => ClubSettings::DEFAULT_TRIAL_MESSAGE,
            'clubName' => $settings->club_name,
            'can' => [
                'update' => $canUpdate,
                'template' => $user->can('settings.operational'),
            ],
        ]);
    }

    public function mark(Request $request, Reservation $reservation, MarkTrialFollowUp $action): RedirectResponse
    {
        $data = $request->validate(['done' => ['required', 'boolean']]);
        /** @var User $user */
        $user = $request->user();
        $action->handle($reservation, (bool) $data['done'], $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => $data['done']
            ? __(':name ditandai sudah dihubungi.', ['name' => $reservation->customer_name])
            : __(':name dikembalikan ke daftar perlu dihubungi.', ['name' => $reservation->customer_name])]);

        return back();
    }

    public function updateTemplate(Request $request, UpdateClubSettings $action): RedirectResponse
    {
        $data = $request->validate([
            'trial_follow_up_message' => ['required', 'string', 'max:1500'],
        ], [], ['trial_follow_up_message' => 'template pesan']);
        /** @var User $user */
        $user = $request->user();
        $action->handle(['trial_follow_up_message' => trim($data['trial_follow_up_message'])], $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template pesan trial tersimpan.')]);

        return back();
    }
}
