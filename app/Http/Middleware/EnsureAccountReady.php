<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Akun nonaktif dikeluarkan. Akun baru harus ganti password dulu. */
class EnsureAccountReady
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['email' => 'Akun ini dinonaktifkan. Hubungi admin.']);
        }

        if ($request->user()->must_change_password && ! $request->routeIs('account.*')) {
            return redirect()->route('account.show');
        }

        return $next($request);
    }
}
