<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => $this->withoutVite());

function login(string $email, string $password = 'password')
{
    return test()->post('/login', ['email' => $email, 'password' => $password]);
}

test('tamu diarahkan ke login dan tidak ada pendaftaran', function () {
    $this->get('/dashboard')->assertRedirect('/login');
    $this->get('/admin/pengguna')->assertRedirect('/login');
    $this->get('/register')->assertNotFound();
});

test('masuk dan keluar', function () {
    $user = User::factory()->create();
    login($user->email)->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($user);
    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

test('lima kali gagal menahan login selama satu menit', function () {
    $user = User::factory()->create();
    foreach (range(1, 5) as $_) {
        login($user->email, 'salah')->assertSessionHasErrors('email');
    }
    login($user->email)->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->travel(61)->seconds();
    login($user->email)->assertRedirect('/dashboard');
});

test('akun nonaktif tidak bisa masuk dan langsung dikeluarkan', function () {
    $user = User::factory()->create(['is_active' => false]);
    login($user->email)->assertSessionHasErrors('email');
    $this->actingAs($user)->get('/dashboard')->assertRedirect('/login');
    $this->assertGuest();
});

test('akun baru wajib ganti password', function () {
    $user = User::factory()->create(['must_change_password' => true]);
    $this->actingAs($user)->get('/dashboard')->assertRedirect('/akun');
    $this->put('/akun/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');
    $this->put('/akun/password', ['current_password' => 'salah', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345'])->assertSessionHasErrors('current_password');
    $this->put('/akun/password', ['current_password' => 'password', 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345'])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertOk();
    $this->post('/logout');
    login($user->email, 'baru-12345')->assertRedirect('/dashboard');
});

test('peserta tidak bisa membuka menu admin', function () {
    $other = User::factory()->create();
    $this->actingAs(User::factory()->create());
    $this->get('/admin/pengguna')->assertForbidden();
    $this->post('/admin/pengguna', ['name' => 'A', 'email' => 'a@a.id', 'role' => 'admin'])->assertForbidden();
    $this->patch("/admin/pengguna/{$other->id}/status")->assertForbidden();
    $this->post("/admin/pengguna/{$other->id}/reset-password")->assertForbidden();
});

test('admin membuat akun dengan password sementara', function () {
    $this->actingAs(User::factory()->admin()->create());
    $this->post('/admin/pengguna', ['name' => 'Budi', 'email' => 'Budi@Contoh.id', 'role' => 'peserta'])->assertSessionHas('notice');
    $password = session('notice')['password'];
    $user = User::where('email', 'budi@contoh.id')->firstOrFail();
    expect($user->must_change_password)->toBeTrue()->and($user->isAdmin())->toBeFalse();
    $this->post('/admin/pengguna', ['name' => 'Budi', 'email' => 'budi@contoh.id', 'role' => 'bos'])->assertSessionHasErrors(['email', 'role']);
    $this->post('/logout');
    login('budi@contoh.id', $password)->assertRedirect();
    $this->assertAuthenticatedAs($user);
});

test('menonaktifkan dan mereset akun mengakhiri sesinya', function () {
    $this->actingAs(User::factory()->admin()->create());
    $user = User::factory()->create();
    $session = fn () => DB::table('sessions')->insert(['id' => 's'.$user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => 1]);
    $session();
    $this->patch("/admin/pengguna/{$user->id}/status");
    expect($user->refresh()->is_active)->toBeFalse();
    $this->assertDatabaseEmpty('sessions');
    $session();
    $this->post("/admin/pengguna/{$user->id}/reset-password")->assertSessionHas('notice');
    expect($user->refresh()->must_change_password)->toBeTrue();
    $this->assertDatabaseEmpty('sessions');
});

test('admin tidak bisa menonaktifkan akun sendiri', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->patch("/admin/pengguna/{$admin->id}/status")->assertForbidden();
});

test('perintah membuat admin pertama', function () {
    $this->artisan('akun:admin', ['email' => 'Bos@contoh.id'])->assertSuccessful();
    expect(User::where('email', 'bos@contoh.id')->first()->isAdmin())->toBeTrue();
    $this->artisan('akun:admin', ['email' => 'bos@contoh.id'])->assertFailed();
});
