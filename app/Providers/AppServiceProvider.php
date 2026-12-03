<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Alamat memakai APP_URL, bukan alamat dari browser, supaya tautan tidak bisa dibelokkan.
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)->subject('Ganti password Drilling CPNS')->text('mail.reset', [
            'name' => $user->name, 'minutes' => config('auth.passwords.users.expire'),
            'url' => rtrim(config('app.url'), '/').'/ganti-password/'.$token.'?email='.urlencode($user->email),
        ]));
    }
}
