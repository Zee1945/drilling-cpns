<?php

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Practice\TimeLimit;
use Database\Seeders\KisiKisiSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite()->seed(KisiKisiSeeder::class);
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->freezeTime();
});

/** Buat soal. Kunci TWK/TIU = B. Skor TKP: a=1 … e=5. */
function makeQuestions(string $topic, int $count, string $difficulty = 'mudah'): void
{
    $topic = Topic::with('subject')->where('slug', $topic)->firstOrFail();
    for ($i = 0; $i < $count; $i++) {
        $q = Question::create(['code' => uniqid('Q', true), 'topic_id' => $topic->id, 'difficulty' => $difficulty, 'body' => 'Soal', 'explanation' => 'RAHASIA', 'is_active' => true]);
        foreach (Question::LABELS as $n => $label) {
            $q->options()->create(['label' => $label, 'body' => $label, 'score' => $topic->subject->code === 'TKP' ? $n + 1 : ($label === 'b' ? 5 : 0)]);
        }
    }
}

function choice(array $change = []): array
{
    return array_replace(['subject' => 'TIU', 'topics' => ['berhitung'], 'count' => 3, 'source' => 'acak', 'difficulty' => 'campur', 'timer' => 'mundur', 'basis' => 'resmi', 'minutes' => null, 'feedback' => 'akhir'], $change);
}

function begin(array $change = []): PracticeSession
{
    test()->post('/latihan', choice($change))->assertSessionHasNoErrors();

    return PracticeSession::latest('id')->first();
}

function item(int $position, ?string $answer, array $change = []): array
{
    return array_replace(['position' => $position, 'answer' => $answer, 'flagged' => false, 'ms' => 0, 'at' => (int) now()->getTimestampMs()], $change);
}

function send(PracticeSession $s, string $path, array $items = [])
{
    return test()->postJson("/latihan/{$s->id}/{$path}", ['items' => $items]);
}

test('batas waktu sesuai PRD', function () {
    expect(TimeLimit::official(10))->toBe(546)->and(TimeLimit::official(110))->toBe(6000)
        ->and(Subject::all()->sum(fn ($s) => TimeLimit::strategy($s, $s->question_count)))->toBe(99 * 60 + 35);
});

test('tanpa login ditolak dan milik orang lain tidak terlihat', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    $this->actingAs(User::factory()->admin()->create());
    $this->get("/latihan/{$s->id}")->assertNotFound();
    $this->get("/latihan/{$s->id}/hasil")->assertNotFound();
    foreach (['simpan', 'kumpul', 'batal', 'soal/1/periksa', 'soal/1/tandai'] as $path) {
        send($s, $path, [item(1, 'b')])->assertNotFound();
    }
    expect($s->fresh()->status)->toBe('active');
    auth()->logout();
    $this->get('/latihan')->assertRedirect('/login');
    send($s, 'simpan')->assertUnauthorized();
});

test('soal dipilih sesuai sub-materi dan kesulitan, tanpa kembar', function () {
    makeQuestions('berhitung', 4);
    makeQuestions('berhitung', 4, 'sulit');
    makeQuestions('serial', 4);
    Question::where('difficulty', 'sulit')->first()->update(['is_active' => false]);
    $s = begin(['difficulty' => 'sulit']);
    expect($s->items->pluck('question_id')->unique())->toHaveCount(3)
        ->and($s->items->pluck('topic_id')->unique()->all())->toBe([Topic::where('slug', 'berhitung')->value('id')])
        ->and($s->items->pluck('snapshot.difficulty')->unique()->all())->toBe(['sulit']);
});

test('soal kurang: diberi tahu dan tidak mulai', function () {
    makeQuestions('berhitung', 2);
    $this->post('/latihan', choice())->assertSessionHasErrors(['count' => 'Hanya tersedia 2 soal. Kamu bisa lanjut dengan 2 soal.']);
    $this->post('/latihan', choice(['topics' => ['nasionalisme']]))->assertSessionHasErrors('topics');
    $this->post('/latihan', choice(['count' => 111]))->assertSessionHasErrors('count');
    expect(PracticeSession::count())->toBe(0);
});

test('batas waktu dihitung server', function (array $change, ?int $seconds) {
    makeQuestions('berhitung', 10);
    $s = begin(['count' => 10] + $change);
    expect($s->settings['limit_seconds'])->toBe($seconds)
        ->and($s->deadline_at ? (int) $s->started_at->diffInSeconds($s->deadline_at) : null)->toBe($seconds);
})->with([[[], 546], [['basis' => 'strategi'], 850], [['minutes' => 3], 180], [['timer' => 'tanpa'], null]]);

test('kunci tidak dikirim sebelum waktunya', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    $html = $this->get("/latihan/{$s->id}")->assertOk()->getContent();
    expect($html)->not->toContain('RAHASIA')->not->toContain('scores')->not->toContain('score&quot;')->not->toContain('"score"');
    send($s, 'soal/1/periksa', [item(1, 'b')])->assertForbidden();
});

test('muat ulang tidak menghapus jawaban atau mengulang timer', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    $deadline = $s->deadline_at->getTimestampMs();
    $this->travel(20)->seconds();
    send($s, 'simpan', [item(2, 'c', ['flagged' => true, 'ms' => 12000])])->assertOk();
    $this->get("/latihan/{$s->id}")->assertInertia(fn (AssertableInertia $p) => $p->component('Practice/Work')
        ->where('deadline', $deadline)->where('items.1.answer', 'c')->where('items.1.flagged', true)->where('items.1.ms', 12000)->where('items.1.result', null));
    $this->get('/latihan')->assertInertia(fn (AssertableInertia $p) => $p->where('unfinished.0.answered', 1));
});

test('kiriman terlambat tidak menimpa jawaban baru dan waktu tidak berlebihan', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    $old = item(1, 'a', ['ms' => 1000]);
    $this->travel(10)->seconds();
    send($s, 'simpan', [item(1, 'b', ['ms' => 8000])])->assertOk();
    send($s, 'simpan', [$old, item(2, 'c', ['ms' => 999999])])->assertOk();
    [$a, $b] = $s->items()->get()->all();
    expect($a->answer)->toBe('b')->and($a->milliseconds)->toBe(8000)->and($b->milliseconds)->toBe(2000);
    // Jam perangkat terlalu maju tidak mengunci perubahan berikutnya.
    send($s, 'simpan', [item(3, 'a', ['at' => 9999999999999])]);
    $this->travel(1)->seconds();
    send($s, 'simpan', [item(3, 'd')]);
    expect($s->items()->where('position', 3)->value('answer'))->toBe('d');
});

test('waktu habis: jawaban ditolak dan latihan dikumpulkan', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    send($s, 'simpan', [item(1, 'b')]);
    $this->travel(400)->seconds();
    send($s, 'simpan', [item(2, 'b')])->assertStatus(409)->assertJson(['status' => 'done']);
    $s->refresh();
    expect($s->score)->toBe(5)->and($s->finished_at->equalTo($s->deadline_at))->toBeTrue();
    $this->get("/latihan/{$s->id}")->assertRedirect("/latihan/{$s->id}/hasil");
});

test('latihan habis waktu tertutup walau browser ditutup', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    $this->travel(400)->seconds();
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $p) => $p->where('unfinished', []));
    expect($s->fresh()->status)->toBe('done')->and($s->fresh()->score)->toBe(0);
});

test('skor TWK/TIU: benar 5, salah dan kosong 0, dihitung satu kali', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    send($s, 'kumpul', [item(1, 'b'), item(2, 'a')])->assertOk();
    expect($s->fresh()->score)->toBe(5)->and($s->fresh()->max_score)->toBe(15)
        ->and($s->items()->pluck('score')->all())->toBe([5, 0, 0]);
    send($s, 'kumpul', [item(2, 'b', ['at' => (int) now()->addSecond()->getTimestampMs()])]);
    expect($s->fresh()->score)->toBe(5);
    $this->get("/latihan/{$s->id}/hasil")->assertInertia(fn (AssertableInertia $p) => $p->where('items.0.result.scores.b', 5)->where('items.0.result.explanation', 'RAHASIA'));
});

test('skor TKP memakai 1–5 dan kosong bernilai 0', function () {
    makeQuestions('pelayanan-publik', 4);
    $s = begin(['subject' => 'TKP', 'topics' => ['pelayanan-publik'], 'count' => 4]);
    send($s, 'kumpul', [item(1, 'a'), item(2, 'd'), item(3, 'e')]);
    expect($s->fresh()->score)->toBe(10)->and($s->items()->pluck('score')->all())->toBe([1, 4, 5, 0]);
});

test('pembahasan langsung mengunci jawaban', function () {
    makeQuestions('berhitung', 3);
    $s = begin(['feedback' => 'langsung']);
    send($s, 'soal/1/periksa', [])->assertUnprocessable();
    send($s, 'soal/1/periksa', [item(1, 'a')])->assertOk()->assertJsonPath('result.scores.b', 5)->assertJsonPath('result.explanation', 'RAHASIA');
    $this->travel(5)->seconds();
    send($s, 'simpan', [item(1, 'b', ['ms' => 4000])])->assertOk();
    $first = $s->items()->first();
    expect($first->answer)->toBe('a')->and($first->milliseconds)->toBe(0);
    $this->get("/latihan/{$s->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('items.0.locked', true)->where('items.0.result.scores.b', 5)->where('items.1.result', null));
});

test('mengedit soal tidak mengubah latihan', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    DB::table('question_options')->update(['score' => 0]);
    Question::query()->update(['body' => 'Diubah']);
    send($s, 'kumpul', [item(1, 'b')]);
    expect($s->fresh()->score)->toBe(5)->and($s->items()->first()->snapshot['body'])->toBe('Soal');
});

test('sumber soal: baru, salah, dan ditandai', function () {
    makeQuestions('berhitung', 4);
    $cancelled = begin();
    $this->post("/latihan/{$cancelled->id}/batal")->assertRedirect('/latihan');
    send($cancelled, 'kumpul');
    expect($cancelled->fresh()->status)->toBe('cancelled')->and($cancelled->fresh()->score)->toBeNull();

    $s = begin();
    $ids = $s->items->pluck('question_id');
    $this->postJson("/latihan/{$s->id}/soal/2/tandai", ['on' => true])->assertOk();
    send($s, 'kumpul', [item(1, 'b'), item(2, 'a')]);

    $this->get('/latihan')->assertInertia(fn (AssertableInertia $p) => $p->where('counts.acak.berhitung.mudah', 4)
        ->where('counts.baru.berhitung.mudah', 1)->where('counts.salah.berhitung.mudah', 2)->where('counts.tanda.berhitung.mudah', 1));
    expect($ids)->not->toContain(begin(['source' => 'baru', 'count' => 1])->items[0]->question_id)
        ->and(begin(['source' => 'salah', 'count' => 2])->items->pluck('question_id')->sort()->values()->all())->toBe($ids->slice(1)->sort()->values()->all())
        ->and(begin(['source' => 'tanda', 'count' => 1])->items[0]->question_id)->toBe($ids[1]);

    // Riwayat orang lain tidak ikut dihitung.
    $this->actingAs(User::factory()->create());
    $this->get('/latihan')->assertInertia(fn (AssertableInertia $p) => $p->where('counts.baru.berhitung.mudah', 4)->missing('counts.salah'));
});

test('kiriman tidak sah ditolak', function () {
    makeQuestions('berhitung', 3);
    $s = begin();
    send($s, 'simpan', [item(1, 'z')])->assertUnprocessable();
    send($s, 'simpan', [item(1, 'b', ['ms' => -1])])->assertUnprocessable();
    send($s, 'simpan', [item(99, 'b')])->assertOk();
    expect($s->items()->whereNotNull('answer')->count())->toBe(0);
});
