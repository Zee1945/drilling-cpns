<?php

use App\Models\Lesson;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Practice\SessionStarter;
use App\Practice\Simulation;
use App\Reports\Progress;
use Database\Seeders\KisiKisiSeeder;
use Database\Seeders\LessonSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite()->seed([KisiKisiSeeder::class, LessonSeeder::class]);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    Carbon::setTestNow('2026-12-03 10:00:00');
});

/** @return Collection<int, int> id soal */
function bank(string $slug, int $count): Collection
{
    $topic = Topic::with('subject')->where('slug', $slug)->firstOrFail();

    return collect(range(1, $count))->map(function () use ($topic) {
        $q = Question::create(['code' => uniqid('P', true), 'topic_id' => $topic->id, 'difficulty' => 'mudah', 'body' => 'Soal', 'explanation' => 'RAHASIA', 'is_active' => true]);
        foreach (Question::LABELS as $n => $l) {
            $q->options()->create(['label' => $l, 'body' => $l, 'score' => $topic->subject->code === 'TKP' ? $n + 1 : ($l === 'b' ? 5 : 0)]);
        }

        return $q->id;
    });
}

/** Kerjakan soal. $answers sejajar dengan $ids. */
function drill(Collection $ids, array $answers, array $opt = []): PracticeSession
{
    $s = SessionStarter::start($opt['user'] ?? test()->user, $ids, ['title' => 'Uji', 'feedback' => 'akhir'], null, $opt['kind'] ?? 'latihan');
    foreach ($s->items()->get() as $i => $item) {
        $item->forceFill(['answer' => $answers[$i % count($answers)], 'milliseconds' => 30000])->save();
    }
    match ($opt['end'] ?? 'done') {
        'done' => $s->whileActive(fn ($x) => $x->finish()),
        'cancelled' => $s->whileActive(fn ($x) => $x->update(['status' => 'cancelled'])),
        default => null,
    };

    return $s->fresh();
}
function now5(string $slug): array
{
    return Progress::current(test()->user)[Topic::where('slug', $slug)->value('id')] ?? Progress::figure(0, 0);
}
function dash(string $query = ''): array
{
    return test()->get('/dashboard'.$query)->assertOk()->inertiaProps('progress');
}
function part(array $dash, string $code): array
{
    return collect($dash['subjects'])->firstWhere('code', $code);
}

test('mengulang soal tidak mengubah pemahaman saat ini, jawaban soal baru mengubahnya', function () {
    $ids = bank('berhitung', 4);
    drill($ids->take(2), ['a', 'b']);
    expect(now5('berhitung'))->toMatchArray(['count' => 2, 'percent' => 50.0]);
    $this->travel(1)->hours();
    drill($ids->take(2), ['b', 'b']);
    expect(now5('berhitung')['percent'])->toBe(50.0);
    $this->travel(1)->hours();
    drill($ids->slice(2)->values(), ['a', 'a']);
    expect(now5('berhitung'))->toMatchArray(['count' => 4, 'percent' => 25.0]);
    expect(part(dash(), 'TIU')['average'])->toMatchArray(['count' => 6, 'percent' => 50.0]);
});

test('hanya 20 soal berbeda terbaru yang dipakai', function () {
    $ids = bank('berhitung', 25);
    drill($ids->take(5), ['b']);
    $this->travel(1)->hours();
    drill($ids->slice(5)->values(), ['a']);
    expect(now5('berhitung'))->toMatchArray(['count' => 20, 'percent' => 0.0]);
    $this->travel(1)->hours();
    drill($ids->take(5), ['b']); // pengulangan tidak menjadi "terbaru"
    expect(now5('berhitung')['percent'])->toBe(0.0);
});

test('rata-rata sama dengan gabungan latihan yang dikumpulkan; batal dan belum selesai tidak dihitung', function () {
    $ids = bank('pelayanan-publik', 3);
    drill($ids, ['e', 'd', null]);
    drill($ids, ['e', 'e', 'e'], ['end' => 'cancelled']);
    drill($ids, ['e', 'e', 'e'], ['end' => 'active']);
    drill($ids, ['e'], ['user' => User::factory()->create()]);
    $d = dash();
    expect(part($d, 'TKP')['topics'][0]['average'])->toMatchArray(['count' => 3, 'score' => 9, 'percent' => 60]);
    expect(part($d, 'TKP')['average'])->toMatchArray(['count' => 3, 'score' => 9, 'percent' => 60])
        ->and($d['summary'])->toMatchArray(['sessions' => 1, 'questions' => 3, 'seconds' => 90, 'streak' => 1]);
});

test('menghapus riwayat memperbarui kedua angka', function () {
    $ids = bank('berhitung', 1);
    $first = drill($ids, ['a']);
    $this->travel(1)->hours();
    drill($ids, ['b']);
    expect(now5('berhitung')['percent'])->toBe(0.0);
    $this->delete("/latihan/{$first->id}");
    expect(now5('berhitung')['percent'])->toBe(100.0)->and(part(dash(), 'TIU')['average']['percent'])->toEqual(100);
});

test('filter periode memakai hari Jakarta dan tidak mengubah pemahaman saat ini', function () {
    $ids = bank('berhitung', 2);
    Carbon::setTestNow('2026-11-26 16:59:00'); // 26 Nov 23.59 WIB, di luar 7 hari
    drill($ids->take(1), ['a']);
    Carbon::setTestNow('2026-11-26 17:01:00'); // 27 Nov 00.01 WIB, hari pertama dari 7 hari
    drill($ids->slice(1)->values(), ['b']);
    Carbon::setTestNow('2026-12-03 10:00:00');
    expect(part(dash('?hari=7'), 'TIU')['average'])->toMatchArray(['count' => 1, 'percent' => 100])
        ->and(part(dash('?hari=30'), 'TIU')['average']['count'])->toBe(2)
        ->and(part(dash('?hari=7'), 'TIU')['current']['count'])->toBe(2)
        ->and(array_column(dash('?hari=30')['trend']['points'], 'label'))->toBe(['26 Nov', '27 Nov'])
        ->and(dash('?tes=TWK')['summary']['questions'])->toBe(0);
    $this->get('/dashboard?hari=5')->assertSessionHasErrors('hari');
});

test('hari beruntun dan tren mingguan', function () {
    $ids = bank('berhitung', 1);
    foreach (['2026-09-01', '2026-11-30', '2026-12-01', '2026-12-02'] as $day) {
        Carbon::setTestNow("$day 03:00:00");
        drill($ids, ['b']);
    }
    Carbon::setTestNow('2026-12-03 03:00:00');
    expect(Progress::streak($this->user))->toBe(3)->and(dash('?hari=0')['trend'])->toMatchArray(['weekly' => true])
        ->and(dash('?hari=0')['trend']['points'])->toHaveCount(2);
    Carbon::setTestNow('2026-12-04 03:00:00');
    expect(Progress::streak($this->user))->toBe(0);
});

test('kelemahan mendahulukan data yang cukup', function () {
    drill(bank('berhitung', 5), ['b', 'b', 'b', 'a', 'a']); // 60%, cukup
    drill(bank('serial', 1), ['a']); // 0%, sedikit
    drill(bank('analogi', 5), ['b']); // 100%, tidak lemah
    drill(bank('silogisme', 5), ['a']); // 0%, cukup
    expect(array_column(dash()['weak'], 'slug'))->toBe(['silogisme', 'berhitung', 'serial']);
});

test('dashboard kosong menawarkan latihan pertama', function () {
    expect(dash()['has_data'])->toBeFalse();
});

test('bank soal salah dan latihan ulangnya', function () {
    $ids = bank('berhitung', 3);
    drill($ids, ['a', null, 'b']);
    $this->travel(1)->hours();
    drill($ids->take(1), ['b']);
    $get = fn (string $q) => collect($this->get('/soal-salah?tes=TIU'.$q)->assertOk()->inertiaProps('mistakes.data'));
    expect($get('')->pluck('question_id')->all())->toBe([$ids[1]])
        ->and($get('&status=semua')->pluck('wrong_count', 'question_id')->all())->toBe([$ids[0] => 1, $ids[1] => 1])
        ->and($get('&topik=serial'))->toHaveCount(0);
    $this->post('/latihan', ['subject' => 'TIU', 'topics' => ['berhitung'], 'count' => 1, 'source' => 'masih', 'difficulty' => 'campur', 'timer' => 'tanpa', 'basis' => 'resmi', 'feedback' => 'akhir'])->assertSessionHasNoErrors();
    expect(PracticeSession::latest('id')->first()->items[0]->question_id)->toBe($ids[1]);
    $this->actingAs(User::factory()->create());
    expect($get('&status=semua'))->toHaveCount(0);
});

test('materi: contoh tanpa kunci, dan jawabannya tidak masuk riwayat', function () {
    $id = bank('berhitung', 1)[0];
    $this->get('/materi')->assertInertia(fn (AssertableInertia $p) => $p->has('subjects', 3)->has('subjects.1.topics', 10));
    $page = $this->get('/materi/berhitung')->assertOk();
    expect($page->getContent())->not->toContain('RAHASIA')->not->toContain('score&quot;:5');
    $page->assertInertia(fn (AssertableInertia $p) => $p->where('example.id', $id)->missing('example.result')->where('previous', fn ($v) => $v !== null)->where('number', 4));
    $this->postJson('/materi/berhitung/contoh', ['answer' => 'a', 'id' => $id])->assertOk()->assertJsonPath('scores.b', 5)->assertJsonPath('explanation', 'RAHASIA');
    $this->postJson('/materi/berhitung/contoh', ['answer' => 'a', 'id' => 999])->assertStatus(409);
    $this->postJson('/materi/berhitung/contoh', ['answer' => 'z', 'id' => $id])->assertUnprocessable();
    expect(PracticeSession::count())->toBe(0)->and(dash()['has_data'])->toBeFalse();
    $this->get('/materi/tidak-ada')->assertNotFound();
});

test('semua 21 materi terisi dan seeder tidak menimpa perubahan admin', function () {
    expect(Lesson::count())->toBe(21);
    Lesson::query()->update(['summary' => 'Diubah admin']);
    $this->seed(LessonSeeder::class);
    expect(Lesson::where('summary', 'Diubah admin')->count())->toBe(21);
});

test('admin mengubah materi, peserta tidak bisa', function () {
    $id = bank('berhitung', 2)[1];
    $other = bank('serial', 1)[0];
    $data = ['summary' => 'Baru', 'points' => ['P1'], 'steps' => ['S1'], 'keywords' => ['K'], 'trap' => null, 'trick' => 'T', 'example_question_id' => $id];
    foreach (['/admin/materi', '/admin/materi/berhitung', '/admin/simulasi'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->put('/admin/materi/berhitung', $data)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create());
    $this->get('/admin/materi')->assertOk();
    $this->get('/admin/materi/berhitung')->assertOk();
    $this->put('/admin/materi/berhitung', ['example_question_id' => $other] + $data)->assertSessionHasErrors('example_question_id');
    $this->put('/admin/materi/berhitung', ['points' => []] + $data)->assertSessionHasErrors('points');
    $this->put('/admin/materi/berhitung', $data)->assertSessionHasNoErrors();
    $this->get('/materi/berhitung')->assertInertia(fn (AssertableInertia $p) => $p->where('lesson.summary', 'Baru')->where('lesson.trap', null)->where('example.id', $id));
    Question::whereKey($id)->update(['is_active' => false]);
    $this->get('/materi/berhitung')->assertInertia(fn (AssertableInertia $p) => $p->where('example.id', fn ($v) => $v !== $id));
});

test('simulasi 110 soal, 6000 detik, pembagian serata mungkin', function () {
    $this->from('/latihan')->post('/simulasi')->assertRedirect('/latihan')->assertSessionHas('notice');
    Topic::pluck('slug')->each(fn ($slug) => bank($slug, 9));
    expect(Simulation::status())->toMatchArray(['ready' => true, 'short' => []]);
    $this->post('/simulasi')->assertRedirect();
    $s = PracticeSession::sole();
    expect($s->kind)->toBe('simulasi')->and($s->settings['limit_seconds'])->toBe(6000)->and($s->max_score)->toBe(550)
        ->and($s->items->countBy('snapshot.subject')->all())->toBe(['TWK' => 30, 'TIU' => 35, 'TKP' => 45])
        ->and($s->items->pluck('question_id')->unique())->toHaveCount(110)
        ->and($s->items->countBy('topic_id')->values()->sort()->values()->all())->toBe([...array_fill(0, 5, 3), ...array_fill(0, 5, 4), ...array_fill(0, 5, 6), ...array_fill(0, 3, 7), ...array_fill(0, 3, 8)]);
});

test('sub-materi yang kurang diganti dari tes yang sama', function () {
    Topic::pluck('slug')->each(fn ($slug) => bank($slug, $slug === 'serial' ? 1 : 9));
    expect(Simulation::status()['short'])->toBe(['Serial']);
    $this->post('/simulasi');
    expect(PracticeSession::sole()->items->countBy('snapshot.subject')->all())->toBe(['TWK' => 30, 'TIU' => 35, 'TKP' => 45]);
});

test('admin mengatur pembagian simulasi; jumlah harus pas', function () {
    $this->actingAs(User::factory()->admin()->create());
    $counts = collect(Subject::with('topics')->get())->flatMap(fn ($s) => collect(Simulation::plan($s))->map(fn ($n, $id) => [$id, $n])->values())->pluck(1, 0);
    [$a, $b] = Topic::whereIn('slug', ['nasionalisme', 'integritas'])->pluck('id')->all();
    $this->put('/admin/simulasi', ['counts' => $counts->put($a, 10)->all()])->assertSessionHasErrors('TWK');
    $this->put('/admin/simulasi', ['counts' => $counts->put($b, 2)->all()])->assertSessionHasNoErrors();
    expect(Simulation::plan(Subject::with('topics')->where('code', 'TWK')->first())[$a])->toBe(10);
    $this->delete('/admin/simulasi');
    expect(Simulation::plan(Subject::with('topics')->where('code', 'TWK')->first())[$a])->toBe(6);
});

test('dashboard menampilkan simulasi dengan batas minimal', function () {
    Topic::pluck('slug')->each(fn ($slug) => bank($slug, 9));
    drill(Simulation::pick(), ['b'], ['kind' => 'simulasi']);
    $sim = dash()['simulations'][0];
    expect($sim['passed'])->toBeFalse()->and(array_column($sim['subjects'], 'score', 'code'))->toBe(['TWK' => 150, 'TIU' => 175, 'TKP' => 90])
        ->and(array_column($sim['subjects'], 'passed', 'code'))->toBe(['TWK' => true, 'TIU' => true, 'TKP' => false]);
});
