<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

/**
 * M13 — Log Aktivitas (docs/05). Butuh permission `activity-log.view`.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'log' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $activities = Activity::query()
            ->with('causer')
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('causer_type', (new User)->getMorphClass())->where('causer_id', $id))
            ->when($filters['log'] ?? null, fn ($q, $log) => $q->where('log_name', $log))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Activity $a): array => [
                'id' => $a->id,
                'created_at' => $a->created_at?->toIso8601String(),
                'log_name' => $a->log_name,
                'event' => $a->event,
                'description' => $a->description,
                'causer' => $a->causer instanceof User ? ['id' => $a->causer->id, 'name' => $a->causer->name] : null,
                'subject_type' => $a->subject_type ? class_basename($a->subject_type) : null,
                'subject_id' => $a->subject_id,
                'changes' => $a->changes(),
            ]);

        return Inertia::render('activity-log/Index', [
            'activities' => $activities,
            'filters' => $filters,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'logNames' => Activity::query()->distinct()->orderBy('log_name')->pluck('log_name'),
        ]);
    }
}
