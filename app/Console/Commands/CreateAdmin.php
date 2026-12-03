<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('akun:admin {email} {--nama=Admin}')]
#[Description('Buat akun admin dengan password sementara')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $check = Validator::make(['email' => $email], ['email' => 'required|email|max:255|unique:users']);

        if ($check->fails()) {
            $this->error($check->errors()->first());

            return self::FAILURE;
        }

        [, $password] = User::createWithTemporaryPassword($this->option('nama'), $email, 'admin');
        $this->info("Akun admin dibuat: {$email}");
        $this->line("Password sementara (wajib diganti saat masuk): {$password}");

        return self::SUCCESS;
    }
}
