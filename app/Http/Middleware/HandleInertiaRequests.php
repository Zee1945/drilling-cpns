<?php

namespace App\Http\Middleware;

use App\Models\QuestionReport;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'user' => $user ? [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                'is_admin' => $user->isAdmin(), 'must_change_password' => $user->must_change_password,
            ] : null,
            'open_reports' => fn () => $user?->isAdmin() ? QuestionReport::whereNull('handled_at')->count() : 0,
            'notice' => fn () => $request->session()->get('notice'),
        ];
    }
}
