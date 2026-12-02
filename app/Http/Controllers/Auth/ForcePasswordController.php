<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-131: ganti password wajib setelah akun dibuat atau direset admin.
 */
class ForcePasswordController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->must_change_password) {
            return redirect('/');
        }

        return Inertia::render('auth/ForcePasswordChange', [
            'name' => $user->name,
            'username' => $user->username,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate([
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [], ['password' => 'password baru']);

        if (Hash::check($request->string('password')->toString(), $user->password)) {
            throw ValidationException::withMessages(['password' => __('Pakai password yang berbeda dari password sementara.')]);
        }

        $user->forceFill([
            'password' => $request->string('password')->toString(),
            'must_change_password' => false,
        ])->save();
        $request->session()->regenerate();

        activity('user')->performedOn($user)->causedBy($user)->event('password')
            ->log("Mengganti password sementara @{$user->username}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Password baru tersimpan.')]);

        return redirect('/');
    }
}
