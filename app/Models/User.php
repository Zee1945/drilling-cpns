<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// role, is_active, dan must_change_password sengaja tidak bisa diisi langsung dari form.
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['peserta', 'admin'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'must_change_password' => 'boolean', 'exam_date' => 'date:Y-m-d', 'daily_target' => 'integer'];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Buat akun dengan password sementara. Mengembalikan [akun, password]. */
    public static function createWithTemporaryPassword(string $name, string $email, string $role): array
    {
        $password = self::temporaryPassword();
        $user = new self(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->forceFill(['role' => $role, 'is_active' => true, 'must_change_password' => true])->save();

        return [$user, $password];
    }

    public function resetToTemporaryPassword(): string
    {
        $password = self::temporaryPassword();
        $this->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $this->endSessions();

        return $password;
    }

    /** Keluarkan akun dari semua perangkat, kecuali sesi yang disebut. */
    public function endSessions(?string $except = null): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->save();
        DB::table(config('session.table'))->where('user_id', $this->id)
            ->when($except, fn ($query) => $query->where('id', '!=', $except))->delete();
    }

    private static function temporaryPassword(): string
    {
        return Str::password(12, symbols: false);
    }
}
