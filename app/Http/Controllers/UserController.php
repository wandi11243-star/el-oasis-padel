<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Users\DeleteUser;
use App\Actions\Users\SaveUser;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function index(Request $request): Response
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'show' => ['nullable', 'in:others,employees,all']]);
        $show = $filters['show'] ?? 'others';

        $users = User::query()
            ->with(['roles', 'employee'])
            // BR-128: akun karyawan dikelola di halaman Karyawan; bawaan di sini akun lainnya.
            ->when($show === 'others', fn ($q) => $q->whereDoesntHave('employee'))
            ->when($show === 'employees', fn ($q) => $q->whereHas('employee'))
            ->when($filters['q'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->orderByDesc('is_active')->orderBy('name')
            ->paginate(25)->withQueryString()
            ->through(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'phone' => $u->phone,
                'is_active' => $u->is_active,
                'role' => $u->primaryRole()?->name,
                'role_label' => $u->primaryRole()?->displayName(),
                'last_login_at' => $u->last_login_at?->toIso8601String(),
                'is_self' => $u->id === $request->user()?->id,
                'employee' => $u->employee?->name,
            ]);

        return Inertia::render('users/Index', [
            'users' => $users,
            'filters' => $filters + ['show' => $show],
            'roles' => Role::query()->orderByDesc('is_system')->orderBy('id')->get(['name', 'label'])
                ->map(fn (Role $r) => ['value' => $r->name, 'label' => $r->displayName()]),
        ]);
    }

    public function store(Request $request, SaveUser $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $user = $action->handle(null, $this->validated($request), $by);

        return $this->toast(__('Akun :name dibuat.', ['name' => $user->name]));
    }

    public function update(Request $request, User $user, SaveUser $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();

        if ($user->is($by) && $request->string('role')->toString() !== $user->primaryRole()?->name) {
            throw ValidationException::withMessages(['role' => __('Anda tidak bisa mengubah peran akun sendiri.')]);
        }

        $action->handle($user, $this->validated($request, $user), $by);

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

    public function destroy(Request $request, User $user, DeleteUser $action): RedirectResponse
    {
        /** @var User $by */
        $by = $request->user();
        $name = $user->name;
        $action->handle($user, $by);

        return $this->toast(__('Akun :name dihapus.', ['name' => $name]), 'info');
    }

    /**
     * @return array{name: string, email: string, phone: string|null, role: string, password: string|null}
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::exists('roles', 'name')],
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
        ], [], ['name' => 'nama', 'role' => 'peran', 'phone' => 'no. HP']);

        return [
            'name' => $request->string('name')->trim()->toString(),
            'email' => $request->string('email')->lower()->toString(),
            'phone' => $request->filled('phone') ? $request->string('phone')->toString() : null,
            'role' => $request->string('role')->toString(),
            'password' => $request->filled('password') ? $request->string('password')->toString() : null,
        ];
    }

    private function toast(string $message, string $type = 'success'): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }
}
