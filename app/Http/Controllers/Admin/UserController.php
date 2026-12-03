<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Users', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email', 'role', 'is_active', 'must_change_password']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'role' => ['required', Rule::in(User::ROLES)],
        ]);

        [$user, $password] = User::createWithTemporaryPassword(...$data);

        return back()->with('notice', ['text' => "Akun {$user->email} dibuat.", 'password' => $password]);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        $this->preventSelf($request, $user);
        $user->forceFill(['is_active' => ! $user->is_active])->save();

        if (! $user->is_active) {
            $user->endSessions();
        }

        return back()->with('notice', ['text' => $user->name.($user->is_active ? ' diaktifkan.' : ' dinonaktifkan.')]);
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->preventSelf($request, $user);

        return back()->with('notice', ['text' => "Password {$user->email} direset.", 'password' => $user->resetToTemporaryPassword()]);
    }

    private function preventSelf(Request $request, User $user): void
    {
        abort_if($user->is($request->user()), 403, 'Akun sendiri tidak bisa diubah dari sini.');
    }
}
