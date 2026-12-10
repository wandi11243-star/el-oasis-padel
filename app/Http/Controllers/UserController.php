<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Users\DeleteUser;
use App\Actions\Users\LinkAcademyStudentAccount;
use App\Actions\Users\SaveUser;
use App\Authorization\Permissions;
use App\Models\AcademyClass;
use App\Models\AcademyStudent;
use App\Models\Role;
use App\Models\User;
use App\Settings\AccountSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * M12 — Kelola User (F1-11). Butuh `user.manage`.
 */
class UserController extends Controller
{
    /**
     * Satu daftar semua akun (karyawan dan bukan) dengan modul yang bisa dibuka (BR-130).
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive,all'],
            'type' => ['nullable', 'in:all,employees,others,academy'],
        ]);
        $status = $filters['status'] ?? 'active';
        $type = $filters['type'] ?? 'all';

        $base = User::query()
            ->when($type === 'others', fn ($q) => $q->whereDoesntHave('employee'))
            ->when($type === 'employees', fn ($q) => $q->whereHas('employee'))
            ->when($type === 'academy', fn ($q) => $q->permission('academy.access'))
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('username', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")));

        $users = (clone $base)
            ->with(['roles.permissions', 'permissions', 'employee', 'academyStudent'])
            ->when($status !== 'all', fn ($q) => $q->where('is_active', $status === 'active'))
            ->orderBy('name')->orderBy('id')
            ->paginate(25)->withQueryString();
        $taught = AcademyClass::query()->whereIn('coach_user_id', $users->getCollection()->pluck('id'))
            ->orderBy('name')->get(['name', 'coach_user_id'])->groupBy('coach_user_id');
        $users = $users->through(fn (User $u): array => [
            'id' => $u->id,
            'name' => $u->name,
            'username' => $u->username,
            'email' => $u->email,
            'phone' => $u->phone,
            'must_change_password' => $u->must_change_password,
            'is_active' => $u->is_active,
            'role' => $u->primaryRole()?->name,
            'role_label' => $u->primaryRole()?->displayName(),
            'is_owner' => $u->isOwner(),
            'permissions' => $permissions = $u->permissionNames(),
            'academy_label' => Permissions::academyLabel($permissions),
            'academy_student' => $u->academyStudent ? ['id' => $u->academyStudent->id, 'name' => $u->academyStudent->name] : null,
            'academy_classes' => ($taught->get($u->id) ?? collect())->pluck('name')->values()->all(),
            'custom' => ! $u->isOwner() && $u->hasCustomAccess(),
            'last_login_at' => $u->last_login_at?->toIso8601String(),
            'is_self' => $u->id === $request->user()?->id,
            'employee' => $u->employee?->name,
        ]);

        return Inertia::render('users/Index', [
            'users' => $users,
            'filters' => ['q' => $filters['q'] ?? null, 'status' => $status, 'type' => $type],
            'counts' => [
                'active' => (clone $base)->where('is_active', true)->count(),
                'inactive' => (clone $base)->where('is_active', false)->count(),
                'all' => (clone $base)->count(),
            ],
            'roles' => Role::query()->with('permissions')->orderByDesc('is_system')->orderBy('id')->get()
                ->map(fn (Role $r) => [
                    'value' => $r->name,
                    'label' => $r->displayName(),
                    'description' => $r->description,
                    'permissions' => $r->name === Role::OWNER ? Permissions::all() : $r->permissions->pluck('name')->values()->all(),
                ]),
            'groups' => Permissions::groupsForUi(),
            'academyPresets' => array_map(fn (string $key): array => ['key' => $key] + Permissions::ACADEMY_PRESETS[$key], array_keys(Permissions::ACADEMY_PRESETS)),
            'academyStudents' => AcademyStudent::query()->orderBy('name')->get(['id', 'name', 'user_id', 'is_active'])
                ->map(fn (AcademyStudent $s): array => ['id' => $s->id, 'name' => $s->name.($s->is_active ? '' : ' (nonaktif)'), 'user_id' => $s->user_id]),
            // Ditampilkan hanya untuk pemegang user.manage agar bisa diberikan ke karyawan baru.
            'defaultPassword' => app(AccountSettings::class)->default_password,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request, SaveUser $action, LinkAcademyStudentAccount $link): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $data = $this->validated($request);
        $user = DB::transaction(function () use ($request, $action, $data, $by, $link): User {
            $user = $action->handle(null, $data, $by);
            $this->linkStudent($request, $link, $user, $by);

            return $user;
        });

        return $this->toast(__('Akun :name dibuat.', ['name' => $user->name]));
    }

    public function update(Request $request, User $user, SaveUser $action, LinkAcademyStudentAccount $link): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();

        if ($user->is($by) && $request->string('role')->toString() !== $user->primaryRole()?->name) {
            throw ValidationException::withMessages(['role' => __('Anda tidak bisa mengubah peran akun sendiri.')]);
        }

        $data = $this->validated($request, $user);
        if ($user->is($by) && $data['permissions'] !== null) {
            $mine = $user->permissionNames();
            if (array_diff($mine, $data['permissions']) !== [] || array_diff($data['permissions'], $mine) !== []) {
                throw ValidationException::withMessages(['permissions' => __('Anda tidak bisa mengubah modul akun sendiri.')]);
            }
        }

        DB::transaction(function () use ($request, $action, $data, $user, $by, $link): void {
            $action->handle($user, $data, $by);
            $this->linkStudent($request, $link, $user, $by);
        });

        return $this->toast(__('Akun :name diperbarui.', ['name' => $user->name]));
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => __('Anda tidak bisa menonaktifkan akun sendiri.')]);
        }

        if ($user->is_active && $user->isOwner()) {
            SaveUser::ensureAnotherActiveOwner($user);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return $this->toast($user->is_active ? __('Akun :name diaktifkan.', ['name' => $user->name]) : __('Akun :name dinonaktifkan.', ['name' => $user->name]), 'info');
    }

    /**
     * BR-131: kembalikan password ke password default; wajib diganti saat login berikutnya.
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['user' => __('Ganti password akun sendiri lewat Pengaturan.')]);
        }
        $default = app(AccountSettings::class)->default_password
            ?? throw ValidationException::withMessages(['user' => __('Atur password default dahulu.')]);

        $user->forceFill(['password' => $default, 'must_change_password' => true])->save();
        activity('user')->performedOn($user)->causedBy($request->user())->event('password')
            ->log("Mereset password @{$user->username} ke password default");

        return $this->toast(__('Password :name direset ke password default. Ia wajib menggantinya saat login.', ['name' => $user->name]));
    }

    public function updateDefaultPassword(Request $request, AccountSettings $settings): RedirectResponse
    {
        $request->validate(['default_password' => ['required', 'string', 'min:8', Password::defaults()]], [], ['default_password' => 'password default']);

        $settings->default_password = $request->string('default_password')->toString();
        $settings->save();
        activity('user')->causedBy($request->user())->event('default-password')->log('Mengubah password default akun baru');

        return $this->toast(__('Password default disimpan.'));
    }

    public function destroy(Request $request, User $user, DeleteUser $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $name = $user->name;
        $action->handle($user, $by);

        return $this->toast(__('Akun :name dihapus.', ['name' => $name]), 'info');
    }

    /**
     * @return array{name: string, username: string, email: string|null, phone: string|null, role: string, password: string|null, permissions: list<string>|null}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $request->merge(['username' => mb_strtolower(trim((string) $request->input('username')))]);
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'regex:'.User::USERNAME_PATTERN, Rule::unique('users', 'username')->ignore($user?->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::exists('roles', 'name')],
            'password' => ['nullable', 'string', Password::defaults()],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(Permissions::all())],
        ], [], ['name' => 'nama', 'role' => 'peran', 'phone' => 'no. HP', 'permissions' => 'modul']);

        return [
            'name' => $request->string('name')->trim()->toString(),
            'username' => $request->string('username')->trim()->lower()->toString(),
            'email' => $request->filled('email') ? $request->string('email')->lower()->toString() : null,
            'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
            'role' => $request->string('role')->toString(),
            'password' => $request->filled('password') ? $request->string('password')->toString() : null,
            'permissions' => $request->input('permissions') !== null ? array_values(array_unique(array_map('strval', (array) $request->input('permissions', [])))) : null,
        ];
    }

    /** BR-132: tautan murid Academy hanya diproses bila dikirim (null = lepas). */
    private function linkStudent(Request $request, LinkAcademyStudentAccount $link, User $user, User $by): void
    {
        if (! $request->has('academy_student_id')) {
            return;
        }
        $request->validate(['academy_student_id' => ['nullable', 'integer', 'exists:academy_students,id']], [], ['academy_student_id' => 'murid']);
        $link->handle($user, $request->filled('academy_student_id') ? $request->integer('academy_student_id') : null, $by);
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
