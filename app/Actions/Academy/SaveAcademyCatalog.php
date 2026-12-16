<?php

declare(strict_types=1);

namespace App\Actions\Academy;

use App\Enums\EventVisibility;
use App\Models\AcademyClass;
use App\Models\AcademyEnrollment;
use App\Models\AcademyPackage;
use App\Models\AcademyProgram;
use App\Models\AcademySetting;
use App\Models\AcademyStudent;
use App\Models\AcademyTournament;
use App\Models\ClubEvent;
use App\Models\User;
use App\Services\Academy\AcademyRules;
use App\Services\Events\SharedEventService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class SaveAcademyCatalog
{
    public const array MODELS = ['programs' => AcademyProgram::class, 'packages' => AcademyPackage::class, 'students' => AcademyStudent::class, 'classes' => AcademyClass::class, 'tournaments' => AcademyTournament::class, 'settings' => AcademySetting::class];

    /** @param array<string, mixed> $data */
    public function handle(string $resource, array $data, User $by, ?int $id = null): Model
    {
        abort_unless($by->can('academy.manage'), 403);
        abort_unless(isset(self::MODELS[$resource]), 404);
        $model = self::MODELS[$resource];
        $name = ['required', 'string', 'max:150'];
        $boolean = ['required', 'boolean'];
        $nullableText = ['nullable', 'string', 'max:3000'];
        $program = ['required', 'integer', 'exists:academy_programs,id'];
        $rules = match ($resource) {
            'programs' => [
                'slug' => ['required', 'alpha_dash:ascii', 'max:30', Rule::unique('academy_programs')->ignore($id)],
                'name' => $name, 'audience' => ['required', 'string', 'max:255'], 'focus' => ['required', 'string', 'max:3000'], 'is_active' => $boolean,
                'curriculum' => ['present', 'array', 'max:12'], 'curriculum.*.theme' => $name, 'curriculum.*.tech' => $name, 'curriculum.*.drill' => $name, 'curriculum.*.game' => $name,
                'promotion' => ['required', 'array:minAvg,minEach,nextId'], 'promotion.minAvg' => ['required', 'numeric', 'between:1,5'], 'promotion.minEach' => ['required', 'numeric', 'between:1,5'],
                'promotion.nextId' => ['nullable', 'string', 'exists:academy_programs,slug'],
            ],
            'packages' => ['name' => $name, 'program_id' => ['nullable', 'integer', 'exists:academy_programs,id'], 'kind' => ['required', 'string', 'max:50'], 'sessions' => ['required', 'integer', 'between:1,100'], 'makeup_quota' => ['required', 'integer', 'min:0', 'lte:sessions'], 'price' => ['nullable', 'integer', 'between:0,1000000000000'], 'description' => $nullableText, 'is_active' => $boolean],
            'students' => ['name' => $name, 'phone' => ['required', 'string', 'max:40'], 'user_id' => ['nullable', 'integer', 'exists:users,id', Rule::unique('academy_students')->ignore($id)], 'program_id' => $program, 'side' => ['required', Rule::in(['left', 'right', 'both'])], 'joined_on' => ['required', 'date_format:Y-m-d'], 'is_active' => $boolean, 'video_consent' => $boolean, 'partner_opt_in' => $boolean, 'team_candidate' => $boolean, 'notes' => $nullableText],
            'classes' => ['name' => $name, 'cycle' => ['required', 'string', 'max:100'], 'program_id' => $program, 'coach_user_id' => ['required', 'integer', 'exists:users,id'], 'court_id' => ['required', 'integer', 'exists:courts,id'], 'start_date' => ['required', 'date_format:Y-m-d'], 'days' => ['required', 'array', 'min:1', 'max:7'], 'days.*' => ['required', 'integer', 'between:0,6', 'distinct'], 'start_time' => ['required', 'date_format:H:i'], 'duration_minutes' => ['required', 'integer', 'between:90,240'], 'weeks' => ['required', 'integer', 'between:1,12'], 'capacity' => ['required', 'integer', 'between:1,30']],
            'tournaments' => ['club_event_id' => ['nullable', 'integer', 'exists:club_events,id'], 'name' => $name, 'format' => ['required', Rule::in(['americano', 'mexicano', 'teams'])], 'date' => ['required', 'date_format:Y-m-d'], 'start_time' => ['required', 'date_format:H:i'], 'courts' => ['required', 'integer', 'between:1,10'], 'points' => ['required', 'integer', 'between:1,100'], 'rounds' => ['required', 'integer', 'between:1,20'], 'program_id' => ['nullable', 'integer', 'exists:academy_programs,id'], 'fee' => ['nullable', 'integer', 'between:0,1000000000000'], 'description' => ['nullable', 'string', 'max:2000']],
            'settings' => ['tagline' => ['required', 'string', 'max:255'], 'address' => ['nullable', 'string', 'max:255'], 'instagram' => ['nullable', 'string', 'max:255'], 'whatsapp' => ['nullable', 'string', 'max:40'], 'leave_cutoff_hours' => ['required', 'integer', 'between:0,168'], 'policies' => ['required', 'array', 'max:20'], 'policies.*' => ['required', 'string', 'max:1000'], 'rubric' => ['required', 'array'], 'rubric.*.a1' => $name, 'rubric.*.a3' => $name, 'rubric.*.a5' => $name],
        };
        if ($resource === 'settings') {
            foreach (array_keys(AcademyRules::ASPECTS) as $aspect) {
                foreach (['a1', 'a3', 'a5'] as $anchor) {
                    $rules['rubric.'.$aspect.'.'.$anchor] = $name;
                }
            }
        }
        if ($resource === 'tournaments') {
            $rules += ['court_ids' => ['required', 'array', 'min:1', 'max:10'], 'court_ids.*' => ['integer', 'distinct', 'exists:courts,id'], 'start_hour' => ['required', 'integer', 'between:0,23'], 'end_hour' => ['required', 'integer', 'between:1,24']];
        }
        $validated = Validator::make($data, $rules)->validate();
        $allocation = $this->allocation($resource, $validated);
        $validated = array_diff_key($validated, $allocation);
        if ($resource === 'programs' && (bool) $validated['is_active'] && $validated['curriculum'] === []) {
            throw ValidationException::withMessages(['curriculum' => 'Program aktif harus memiliki kurikulum.']);
        }

        return DB::transaction(function () use ($resource, $model, $validated, $by, $id, $allocation): Model {
            $shared = app(SharedEventService::class);
            $record = $resource === 'tournaments' && $id
                ? $shared->lockTournament($id)
                : ($id ? $model::query()->lockForUpdate()->findOrFail($id) : new $model);
            if ($record instanceof AcademySetting && (($id !== null && $id !== 1) || ($id === null && AcademySetting::query()->exists()))) {
                throw ValidationException::withMessages(['settings' => 'Gunakan pengaturan Academy yang sudah ada.']);
            }
            if ($resource === 'classes') {
                if ($id) {
                    // Existing sessions retain schedule, court, coach and curriculum snapshots.
                    foreach (['program_id', 'coach_user_id', 'court_id', 'start_date', 'start_time', 'duration_minutes', 'weeks', 'capacity', 'days'] as $field) {
                        $current = $record->getAttribute($field);
                        $current = $current instanceof CarbonInterface ? $current->toDateString() : $current;
                        if ($current != $validated[$field]) {
                            throw ValidationException::withMessages([$field => 'Jadwal kelas yang sudah dibuat tidak dapat diubah. Buat siklus baru agar riwayat tetap utuh.']);
                        }
                    }
                } else {
                    return app(CreateAcademyClass::class)->handle($validated, $by);
                }
            }
            if ($record instanceof AcademyTournament && $record->exists && ! in_array($record->status, ['draft', 'registration'], true)) {
                throw ValidationException::withMessages(['name' => 'Turnamen yang sudah dimulai tidak bisa diubah.']);
            }
            if ($record instanceof AcademyPackage && $record->exists && $record->program_id !== (isset($validated['program_id']) ? (int) $validated['program_id'] : null)
                && AcademyEnrollment::query()->where('package_id', $record->id)->exists()) {
                throw ValidationException::withMessages(['program_id' => 'Program paket yang sudah digunakan tidak dapat diubah. Buat paket baru.']);
            }
            if ($resource === 'students' && ! $by->can('user.manage') && (int) ($validated['user_id'] ?? 0) !== (int) $record->getAttribute('user_id')) {
                abort(403, 'Menghubungkan akun memerlukan izin kelola user.');
            }
            if ($record instanceof AcademyProgram && $record->exists && $record->slug !== $validated['slug']) {
                throw ValidationException::withMessages(['slug' => 'Kode program yang sudah dibuat tidak dapat diubah.']);
            }
            if ($record instanceof AcademyStudent && ! $record->exists) {
                $validated['starting_level'] = AcademyProgram::query()->findOrFail((int) $validated['program_id'])->slug;
            }
            if ($record instanceof AcademyTournament && ! $record->exists) {
                $validated += ['registrations' => [], 'teams' => [], 'status' => 'registration'];
                if (isset($validated['club_event_id'])) {
                    abort_unless($by->can('event.manage'), 403);
                    $event = ClubEvent::query()->lockForUpdate()->findOrFail((int) $validated['club_event_id']);
                    if ($event->visibility !== EventVisibility::Public) {
                        throw ValidationException::withMessages(['club_event_id' => 'Event internal atau private tidak bisa dijadikan kompetisi Academy.']);
                    }
                    if (AcademyTournament::query()->where('club_event_id', $event->id)->exists() || ! in_array($event->type->value, ['tournament', 'competition'], true)
                        || ! in_array($event->status->value, ['planned', 'registration_open'], true)) {
                        throw ValidationException::withMessages(['club_event_id' => 'Pilih event turnamen/kompetisi yang belum dimulai dan belum terhubung.']);
                    }
                    $validated = array_replace($validated, ['name' => $event->name, 'date' => $event->start_date->toDateString(), 'fee' => $event->registration_fee, 'description' => $event->description, 'status' => $shared->toAcademyStatus($event->status)]);
                } else {
                    $validated['club_event_id'] = $shared->createForAcademy($validated, $by)->id;
                }
            } elseif ($record instanceof AcademyTournament && array_key_exists('club_event_id', $validated) && (isset($validated['club_event_id']) ? (int) $validated['club_event_id'] : null) !== $record->club_event_id) {
                throw ValidationException::withMessages(['club_event_id' => 'Hubungan event tidak dapat dipindahkan.']);
            }
            $record->fill($validated)->save();
            if ($record instanceof AcademyTournament) {
                if ($allocation !== []) {
                    ClubEvent::query()->findOrFail($record->club_event_id)->update($allocation);
                }
                $shared->fromAcademy($record, $by);
            }

            return $record;
        });
    }

    /** @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function allocation(string $resource, array $data): array
    {
        return $resource === 'tournaments' ? array_intersect_key($data, array_flip(['court_ids', 'start_hour', 'end_hour'])) : [];
    }
}
