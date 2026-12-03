<?php

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\Topic;
use App\Models\User;
use App\Practice\Review;
use App\Practice\SessionStarter;
use App\Reports\CombinedReport;
use App\Reports\Progress;
use Database\Seeders\KisiKisiSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite()->seed(KisiKisiSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Carbon::setTestNow('2026-12-03 03:00:00'); // 10.00 WIB
});

/** @return Collection<int, int> */
function pile(int $count, string $slug = 'berhitung'): Collection
{
    $topic = Topic::with('subject')->where('slug', $slug)->firstOrFail();

    return collect(range(1, $count))->map(function () use ($topic) {
        $q = Question::create(['code' => uniqid('X', true), 'topic_id' => $topic->id, 'difficulty' => 'mudah', 'body' => 'Isi soal', 'explanation' => 'Alasan', 'is_active' => true]);
        foreach (Question::LABELS as $n => $l) {
            $q->options()->create(['label' => $l, 'body' => $l, 'score' => $topic->subject->code === 'TKP' ? $n + 1 : ($l === 'b' ? 5 : 0)]);
        }

        return $q->id;
    });
}
function work(Collection $ids, array $answers, ?User $user = null, bool $finish = true): PracticeSession
{
    $s = SessionStarter::start($user ?? test()->user, $ids, ['title' => 'Uji', 'feedback' => 'akhir'], null);
    foreach ($s->items()->get() as $i => $item) {
        $item->forceFill(['answer' => $answers[$i % count($answers)], 'milliseconds' => 1000])->save();
    }
    if ($finish) {
        $s->whileActive(fn ($x) => $x->finish());
    }

    return $s->fresh();
}
function dueDate(int $id): ?string
{
    return Review::schedule(test()->user)[$id] ?? null;
}

test('jadwal ulang 1, 3, 7, 14 hari lalu selesai', function () {
    $id = pile(1);
    work($id, ['a']);
    foreach (['2026-12-04', '2026-12-07', '2026-12-14', '2026-12-28'] as $date) {
        expect(dueDate($id[0]))->toBe($date);
        Carbon::setTestNow("$date 03:00:00");
        work($id, ['b']);
    }
    expect(dueDate($id[0]))->toBeNull();
    work($id, ['a']);
    expect(dueDate($id[0]))->toBe('2026-12-29');
});

test('benar sebelum jadwal tidak mengubah jadwal, salah mengulang dari 1 hari, hari memakai WIB', function () {
    $id = pile(1);
    Carbon::setTestNow('2026-12-03 18:00:00'); // 4 Des 01.00 WIB
    work($id, ['a']);
    work($id, ['b']);
    expect(dueDate($id[0]))->toBe('2026-12-05');
    Carbon::setTestNow('2026-12-04 16:59:00');
    expect(Review::due($this->user))->toHaveCount(0);
    Carbon::setTestNow('2026-12-04 17:01:00');
    expect(Review::due($this->user))->toHaveCount(1);
    work($id, ['b']);
    expect(dueDate($id[0]))->toBe('2026-12-08');
    work($id, ['a']);
    expect(dueDate($id[0]))->toBe('2026-12-06');
});

test('jadwal: TKP di bawah 5 ikut, soal benar, nonaktif, dan milik orang lain tidak', function () {
    $tkp = pile(2, 'pelayanan-publik');
    $mine = pile(2);
    work($tkp, ['d', 'e']);
    work($mine, ['a']);
    work(pile(1), ['a'], User::factory()->create());
    work(pile(1), ['a'], null, false);
    Question::whereKey($mine[0])->update(['is_active' => false]);
    expect(Review::schedule($this->user)->keys()->sort()->values()->all())->toBe(collect([$tkp[0], $mine[1]])->sort()->values()->all());
});

test('memulai ulang berkala paling banyak 20 soal dan tidak menggandakan latihan', function () {
    $s = work(pile(23), ['a']);
    $this->post('/ulang-berkala')->assertRedirect();
    expect(PracticeSession::where('status', 'active')->count())->toBe(0);
    $this->travel(1)->days();
    $this->post('/ulang-berkala');
    $new = PracticeSession::where('status', 'active')->firstOrFail();
    expect($new->items()->count())->toBe(20)->and($new->deadline_at)->toBeNull();
    $this->post('/ulang-berkala')->assertRedirect("/latihan/{$new->id}");
    $this->get("/latihan/{$new->id}")->assertOk();
    $this->get('/latihan')->assertInertia(fn (AssertableInertia $p) => $p->where('review.due', 23)->where('review.active', true));
    $this->get("/latihan/{$s->id}/hasil")->assertOk();
});

test('penyebab salah hanya untuk jawaban sendiri yang belum tepat', function () {
    $s = work(pile(2), ['a', 'b']);
    $url = "/latihan/{$s->id}/soal";
    $this->postJson("$url/1/penyebab", ['cause' => 'teliti'])->assertOk();
    $this->postJson("$url/2/penyebab", ['cause' => 'teliti'])->assertNotFound();
    $this->postJson("$url/1/penyebab", ['cause' => 'lupa'])->assertUnprocessable();
    $active = work(pile(1), ['a'], null, false);
    $this->postJson("/latihan/{$active->id}/soal/1/penyebab", ['cause' => 'teliti'])->assertNotFound();
    $this->get("/latihan/{$s->id}/hasil")->assertInertia(fn (AssertableInertia $p) => $p->where('items.0.cause', 'teliti')->where('items.1.cause', null));
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $p) => $p->where('progress.causes.total', 1)->where('progress.causes.rows.0', ['label' => 'Kurang teliti', 'count' => 1]));
    $this->postJson("$url/1/penyebab", ['cause' => null])->assertOk();
    expect($s->items()->first()->cause)->toBeNull();
    $this->actingAs(User::factory()->create())->postJson("$url/1/penyebab", ['cause' => 'teliti'])->assertNotFound();
});

test('lapor soal: hanya soal yang pernah dikerjakan, tidak ganda, admin menanganinya', function () {
    $ids = pile(2);
    work($ids->take(1), ['a']);
    $this->postJson("/soal/{$ids[1]}/lapor", ['reason' => 'kunci'])->assertNotFound();
    $this->postJson("/soal/{$ids[0]}/lapor", ['reason' => 'lain'])->assertUnprocessable();
    $this->postJson("/soal/{$ids[0]}/lapor", ['reason' => 'kunci'])->assertOk();
    $this->postJson("/soal/{$ids[0]}/lapor", ['reason' => 'lain', 'note' => 'Aneh'])->assertOk();
    $report = QuestionReport::sole();
    expect($report->only(['reason', 'note']))->toBe(['reason' => 'lain', 'note' => 'Aneh']);
    $this->get('/soal-salah?tes=TIU')->assertInertia(fn (AssertableInertia $p) => $p->where('mistakes.data.0.reported', true)->where('open_reports', 0));
    $this->get('/admin/laporan')->assertForbidden();
    $this->patch("/admin/laporan/{$report->id}", ['done' => true])->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());
    $this->get('/admin/laporan')->assertInertia(fn (AssertableInertia $p) => $p->where('open_reports', 1)->where('reports.data.0.note', 'Aneh'));
    $this->patch("/admin/laporan/{$report->id}", ['done' => true]);
    $this->get('/admin/laporan')->assertInertia(fn (AssertableInertia $p) => $p->where('open_reports', 0)->has('reports.data', 0));
    $this->get('/admin/laporan?status=selesai')->assertInertia(fn (AssertableInertia $p) => $p->has('reports.data', 1));
    $this->actingAs($this->user)->postJson("/soal/{$ids[0]}/lapor", ['reason' => 'soal'])->assertOk();
    expect(QuestionReport::count())->toBe(2);
});

test('target harian dan hitung mundur memakai hari Jakarta', function () {
    $this->put('/akun/target', ['exam_date' => '2026-12-02', 'daily_target' => 0])->assertSessionHasErrors(['exam_date', 'daily_target']);
    $this->put('/akun/target', ['exam_date' => '2026-12-13', 'daily_target' => 20])->assertSessionHasNoErrors();
    Carbon::setTestNow('2026-12-02 16:59:00'); // 2 Des WIB
    work(pile(3), ['b']);
    Carbon::setTestNow('2026-12-02 17:01:00'); // 3 Des WIB
    work(pile(3), ['b', null]);
    expect(Progress::target($this->user->fresh()))->toMatchArray(['goal' => 20, 'done' => 2, 'days_left' => 10, 'exam_date' => '13 Desember 2026']);
    Carbon::setTestNow('2026-12-14 03:00:00');
    expect(Progress::target($this->user->fresh())['days_left'])->toBe(-1);
    $this->put('/akun/target', ['exam_date' => '', 'daily_target' => ''])->assertSessionHasNoErrors();
    expect(Progress::target($this->user->fresh()))->toMatchArray(['goal' => null, 'days_left' => null]);
});

test('JSON satu latihan lengkap tanpa nama dan email', function () {
    $s = work(pile(2), ['a', 'b']);
    $res = $this->get("/latihan/{$s->id}/json")->assertOk()->assertJsonCount(2, 'soal')->assertJsonPath('soal.0.hasil', 'Salah')->assertJsonPath('laporan.total.score', 5);
    expect($res->headers->get('Content-Disposition'))->toContain('.json')->and($res->getContent())->not->toContain($this->user->email)->not->toContain($this->user->name);
    $this->actingAs(User::factory()->create())->get("/latihan/{$s->id}/json")->assertNotFound();
});

test('laporan gabungan: pilihan, saringan, batas, dan hanya milik sendiri', function () {
    $ids = pile(2);
    $first = work($ids, ['a', 'b']);
    $this->travel(1)->hours();
    $second = work($ids, ['a', 'a']);
    $other = work($ids, ['a'], User::factory()->create());
    $json = fn (string $q) => $this->get('/riwayat/gabungan/json?'.$q)->assertOk();
    $json('')->assertJsonCount(2, 'latihan')->assertJsonPath('ringkasan.count', 4)->assertJsonPath('ringkasan.score', 5)->assertJsonPath('penyebab_salah.total', 3);
    $json("id[]={$first->id}&id[]={$other->id}")->assertJsonCount(1, 'latihan');
    $json('tes=TIU')->assertJsonCount(2, 'latihan');
    $this->get('/riwayat/gabungan/json?tes=TWK')->assertRedirect('/riwayat');
    $this->get('/riwayat/gabungan/xls')->assertNotFound();
    $pdf = $this->get('/riwayat/gabungan/pdf')->assertOk();
    expect(substr($pdf->getContent(), 0, 5))->toBe('%PDF-');

    $report = CombinedReport::make(PracticeSession::with('items')->findMany([$first->id, $second->id]));
    expect($report['mistake_count'])->toBe(2)->and(collect($report['mistakes'])->pluck('wrong')->sort()->values()->all())->toBe([1, 2])
        ->and(array_column($report['sessions'], 'percent'))->toEqual([50, 0]);
    foreach (range(1, 30) as $_) {
        work($ids->take(1), ['b']);
    }
    $json('')->assertJsonCount(30, 'latihan')->assertJsonPath('latihan_lama_tidak_dimasukkan', 2);
});

test('lupa password: tautan mengganti password dan mengakhiri sesi', function () {
    Notification::fake();
    auth()->logout();
    config(['app.url' => 'https://asli.test']);
    $this->get('/lupa-password')->assertOk();
    $this->post('/lupa-password', ['email' => $this->user->email])->assertSessionHas('notice');
    $token = null;
    Notification::assertSentTo($this->user, ResetPassword::class, function ($n) use (&$token) {
        $token = $n->token;
        $mail = $n->toMail($this->user);
        $text = view($mail->view['text'], $mail->viewData)->render();
        expect($text)->toContain("https://asli.test/ganti-password/{$token}?email=")->toContain('60 menit');

        return true;
    });
    DB::table('sessions')->insert(['id' => 'x', 'user_id' => $this->user->id, 'payload' => '', 'last_activity' => 1]);
    $data = ['email' => $this->user->email, 'password' => 'baru-12345', 'password_confirmation' => 'baru-12345'];
    $this->post('/ganti-password', ['token' => 'salah'] + $data)->assertSessionHasErrors('email');
    $this->post('/ganti-password', ['token' => $token] + $data)->assertRedirect('/login');
    expect(DB::table('sessions')->where('id', 'x')->exists())->toBeFalse();
    $this->post('/ganti-password', ['token' => $token] + $data)->assertSessionHasErrors('email');
    $this->post('/login', ['email' => $this->user->email, 'password' => 'baru-12345'])->assertRedirect('/dashboard');
});

test('lupa password: email asing dan akun nonaktif dijawab sama tanpa email; dibatasi; mati tanpa server email', function () {
    Notification::fake();
    auth()->logout();
    $off = User::factory()->create(['is_active' => false]);
    $this->post('/lupa-password', ['email' => 'asing@contoh.id'])->assertSessionHas('notice');
    $first = session('notice');
    $this->post('/lupa-password', ['email' => $off->email])->assertSessionHas('notice', $first);
    Notification::assertNothingSent();
    foreach (range(1, 3) as $_) {
        $this->post('/lupa-password', ['email' => 'asing@contoh.id']);
    }
    $this->post('/lupa-password', ['email' => 'asing@contoh.id'])->assertSessionHasErrors('email');
    config(['mail.default' => 'log']);
    $this->get('/lupa-password')->assertNotFound();
    $this->get('/login')->assertInertia(fn (AssertableInertia $p) => $p->where('canReset', false));
});
