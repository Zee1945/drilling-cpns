<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Lupa password lewat email. Mati selama server email belum diatur (MAIL_MAILER=log). */
class PasswordResetController extends Controller
{
    public static function enabled(): bool
    {
        return config('mail.default') !== 'log';
    }

    public function request(): Response
    {
        abort_unless(self::enabled(), 404);

        return Inertia::render('ForgotPassword');
    }

    public function send(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);
        $email = $request->validate(['email' => 'required|string|email'])['email'];
        $this->limit('lupa:'.$request->ip());
        // Jawaban selalu sama supaya orang lain tidak tahu email mana yang punya akun.
        rescue(fn () => Password::sendResetLink(['email' => $email, 'is_active' => true]));

        return back()->with('notice', ['text' => 'Jika email itu terdaftar, tautan ganti password sudah dikirim. Periksa juga folder spam.']);
    }

    public function edit(Request $request, string $token): Response
    {
        abort_unless(self::enabled(), 404);

        return Inertia::render('ResetPassword', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(self::enabled(), 404);
        $data = $request->validate(['token' => 'required|string', 'email' => 'required|string|email', 'password' => 'required|string|min:8|max:72|confirmed']);
        $this->limit('reset:'.$request->ip());

        $result = Password::reset([...$data, 'is_active' => true], function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'must_change_password' => false])->save();
            $user->endSessions();
        });
        if ($result !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan tidak berlaku atau sudah lewat 60 menit. Minta tautan baru.']);
        }

        return redirect()->route('login')->with('notice', ['text' => 'Password sudah diganti. Silakan masuk.']);
    }

    private function limit(string $key): void
    {
        if (! RateLimiter::attempt($key, 5, fn () => true, 60)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.']);
        }
    }
}
