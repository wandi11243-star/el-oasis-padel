<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Academy\AcademyCompetition;
use App\Actions\Academy\AcademyOperations;
use App\Actions\Academy\SaveAcademyCatalog;
use App\Models\AcademyClass;
use App\Models\User;
use App\Services\Academy\AcademyCalendar;
use App\Services\Academy\AcademyRequestInbox;
use App\Services\Academy\AcademyWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AcademyController extends Controller
{
    public function index(Request $request, AcademyWorkspace $workspace, AcademyCalendar $calendar): Response
    {
        Gate::authorize('viewAny', AcademyClass::class);
        /** @var User $by */
        $by = $request->user();

        $filters = $request->validate(['section' => ['nullable', 'string'], 'page' => ['nullable', 'integer', 'min:1'], 'request_q' => ['nullable', 'string', 'max:150'], 'request_status' => ['nullable', Rule::in(['all', 'pending', 'approved', 'rejected'])], 'date' => ['nullable', 'date_format:Y-m-d'], 'period' => ['nullable', Rule::in(['daily', 'weekly', 'monthly'])], 'q' => ['nullable', 'string', 'max:100'], 'profile' => ['nullable', 'integer', 'min:1']]);
        $section = $filters['section'] ?? 'overview';
        $agenda = $section === 'schedule' || $request->hasAny(['date', 'period']) ? $calendar->for($by, $filters['date'] ?? today()->toDateString(), $filters['period'] ?? 'weekly') : null;
        // Jadwal hanya butuh rincian sesi yang tampil di kalender (BR-138).
        $sessionIds = [];
        foreach (is_array($agenda['days'] ?? null) ? $agenda['days'] : [] as $day) {
            foreach ($day['entries'] as $entry) {
                if (isset($entry['session_id'])) {
                    $sessionIds[$entry['session_id']] = (int) $entry['session_id'];
                }
            }
        }
        $options = [
            'session_ids' => array_values($sessionIds),
            'q' => $request->string('q')->trim()->value(),
            'profile' => $request->filled('profile') ? $request->integer('profile') : null,
        ];

        return Inertia::render('academy/Index', $workspace->for($by, $section, $options) + [
            'requestsPage' => $section === 'requests' ? app(AcademyRequestInbox::class)->page($by, $filters) : null,
            'requestFilters' => ['request_q' => $filters['request_q'] ?? '', 'request_status' => $filters['request_status'] ?? 'all'],
            'calendar' => $agenda,
        ]);
    }

    public function store(Request $request, string $resource, SaveAcademyCatalog $save): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $save->handle($resource, $request->all(), $by);

        return $this->saved();
    }

    public function update(Request $request, string $resource, int $record, SaveAcademyCatalog $save): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $save->handle($resource, $request->all(), $by, $record);

        return $this->saved();
    }

    public function action(Request $request, string $operation, AcademyOperations $operations, AcademyCompetition $competition): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        if (in_array($operation, ['join-tournament', 'start-tournament', 'next-round', 'finish-tournament', 'match'], true)) {
            $competition->handle($operation, $request->all(), $by);
        } else {
            $operations->handle($operation, $request->all(), $by);
        }

        return $this->saved();
    }

    private function saved(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data Academy tersimpan.']);

        return back();
    }
}
