<?php

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use App\Practice\SessionStarter;
use App\Reports\SessionReport;
use Database\Seeders\KisiKisiSeeder;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->withoutVite()->seed(KisiKisiSeeder::class);
    $this->user = User::factory()->create(['name' => 'Budi <Uji>']);
    $this->actingAs($this->user);
    Carbon::setTestNow('2026-12-03 10:00:00'); // 17.00 WIB
});

/** Latihan dengan soal yang dibuat di tempat. $answers: ['berhitung' => ['b', null]] */
function worked(array $answers, array $opt = []): PracticeSession
{
    $ids = collect();
    $plan = [];
    foreach ($answers as $slug => $list) {
        $topic = Topic::with('subject')->where('slug', $slug)->firstOrFail();
        foreach ($list as $answer) {
            $q = Question::create(['code' => uniqid('R', true), 'topic_id' => $topic->id, 'difficulty' => 'mudah', 'body' => 'Isi soal <script>x</script> '.$slug.' ½', 'explanation' => 'Karena begitu', 'is_active' => true]);
            foreach (Question::LABELS as $n => $label) {
                $q->options()->create(['label' => $label, 'body' => "Pilihan $label", 'score' => $topic->subject->code === 'TKP' ? $n + 1 : ($label === 'b' ? 5 : 0)]);
            }
            $ids->push($q->id);
            $plan[] = $answer;
        }
    }
    $s = SessionStarter::start($opt['user'] ?? test()->user, $ids, ['title' => 'Uji', 'source' => 'acak', 'feedback' => 'akhir'], $opt['limit'] ?? null, $opt['kind'] ?? 'latihan');
    foreach ($s->items()->get() as $i => $item) {
        $item->forceFill(['answer' => $plan[$i], 'milliseconds' => 10000])->save();
    }
    if ($opt['done'] ?? true) {
        $s->whileActive(fn ($x) => $x->finish());
    }

    return $s->fresh();
}

test('angka laporan dihitung sesuai aturan', function () {
    $r = SessionReport::make(worked(['berhitung' => ['b', 'a', null], 'pelayanan-publik' => ['d', null]]));
    expect($r['total'])->toMatchArray(['count' => 5, 'score' => 9, 'max' => 25, 'percent' => 36.0, 'right' => 1, 'wrong' => 1, 'empty' => 2, 'tkp_scored' => 1, 'seconds' => 50, 'few' => false])
        ->and($r['topics'][0])->toMatchArray(['name' => 'Berhitung', 'score' => 5, 'max' => 15, 'percent' => 33.3, 'few' => true])
        ->and($r['topics'][1])->toMatchArray(['name' => 'Pelayanan Publik', 'score' => 4, 'max' => 10, 'percent' => 40.0])
        ->and(array_column($r['subjects'], 'passed'))->toBe([null, null]);
});

test('lulus hanya dinyatakan pada simulasi', function () {
    $r = SessionReport::make(worked(['berhitung' => array_fill(0, 16, 'b'), 'nasionalisme' => ['b']], ['kind' => 'simulasi']));
    expect(array_column($r['subjects'], 'passed', 'code'))->toBe(['TWK' => false, 'TIU' => true]);
});

test('laporan, PDF, ulang, dan hapus hanya untuk pemilik', function () {
    $s = worked(['berhitung' => ['b']]);
    $this->actingAs(User::factory()->admin()->create());
    $this->get("/latihan/{$s->id}/hasil")->assertNotFound();
    $this->get("/latihan/{$s->id}/pdf")->assertNotFound();
    $this->post("/latihan/{$s->id}/ulang", ['soal' => 'semua'])->assertNotFound();
    $this->delete("/latihan/{$s->id}")->assertNotFound();
    $this->get('/riwayat')->assertInertia(fn (AssertableInertia $p) => $p->where('sessions.total', 0));
    expect(PracticeSession::count())->toBe(1);
});

test('PDF dibuat, dan ditolak sebelum dikumpulkan', function () {
    $s = worked(['berhitung' => ['b', 'a', null], 'pelayanan-publik' => ['d']]);
    $r = $this->get("/latihan/{$s->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($r->getContent())->toStartWith('%PDF')->and($r->headers->get('Content-Disposition'))->toContain('laporan-cpns-2026-12-03-1700');
    $open = worked(['berhitung' => ['b']], ['done' => false]);
    $this->get("/latihan/{$open->id}/pdf")->assertNotFound();
});

test('isi PDF: semua soal tercantum dan HTML tidak dijalankan', function () {
    $s = worked(['berhitung' => ['b', 'a', null], 'pelayanan-publik' => ['d']]);
    $html = view('pdf.summary', ['session' => $s, 'user' => $this->user, 'report' => SessionReport::make($s)])->render();
    expect($html)->toContain('Budi &lt;Uji&gt;')->toContain('9 dari 20')->toContain('45%')->toContain('17.00 WIB')->toContain('tanpa timer mundur');
    foreach ($s->items()->get() as $item) {
        $html = view('pdf.question', ['item' => $item, 's' => $item->snapshot, 'image' => fn () => null])->render();
        expect($html)->toContain("Soal {$item->position}")->toContain('&lt;script&gt;')->toContain('Karena begitu')->not->toContain('<script>')->toContain(SessionReport::verdict($item));
    }
});

test('riwayat: urutan terbaru, waktu Jakarta, dan saringan', function () {
    Carbon::setTestNow('2026-12-01 18:00:00'); // 2 Desember 01.00 WIB
    $old = worked(['berhitung' => ['b', 'a']]);
    Carbon::setTestNow('2026-12-03 10:00:00');
    $new = worked(['pelayanan-publik' => ['e']]);
    $open = worked(['berhitung' => ['b']], ['done' => false]);
    $ids = fn (string $query) => collect($this->get('/riwayat'.$query)->assertOk()->inertiaProps('sessions.data'))->pluck('id')->all();

    $this->get('/riwayat')->assertInertia(fn (AssertableInertia $p) => $p->component('History')
        ->where('sessions.data.2.date', '2 Desember 2026, 01.00')->where('sessions.data.2.percent', 50)->where('sessions.data.2.wrong', 1)->where('sessions.data.2.seconds', 20)
        ->where('sessions.data.0.percent', null));
    expect($ids(''))->toBe([$open->id, $new->id, $old->id])
        ->and($ids('?dari=2026-12-02&sampai=2026-12-02'))->toBe([$old->id])
        ->and($ids('?sampai=2026-12-01'))->toBe([])
        ->and($ids('?tes=TKP'))->toBe([$new->id])
        ->and($ids('?topik=berhitung'))->toBe([$open->id, $old->id])
        ->and($ids('?tes=TKP&topik=berhitung'))->toBe([])
        ->and($ids('?status=active'))->toBe([$open->id]);
    $this->get('/riwayat?dari=salah')->assertSessionHasErrors('dari');
});

test('riwayat menutup latihan yang waktunya habis', function () {
    $s = worked(['berhitung' => ['b']], ['done' => false, 'limit' => 60]);
    Carbon::setTestNow(now()->addMinutes(5));
    $this->get('/riwayat')->assertInertia(fn (AssertableInertia $p) => $p->where('sessions.data.0.status', 'done')->where('sessions.data.0.score', 5));
});

test('mengulang membuat riwayat baru tanpa mengubah yang lama', function () {
    $s = worked(['berhitung' => ['b', 'a', null, 'b']], ['limit' => 100]);
    $before = $s->items()->get()->toArray();
    $this->post("/latihan/{$s->id}/ulang", ['soal' => 'semua'])->assertRedirect();
    $again = PracticeSession::latest('id')->first();
    expect($again->items->pluck('question_id')->all())->toBe($s->items->pluck('question_id')->all())
        ->and($again->settings['limit_seconds'])->toBe(100)->and($again->source_session_id)->toBe($s->id)->and($again->status)->toBe('active')
        ->and($s->fresh()->score)->toBe(10)->and($s->items()->get()->toArray())->toBe($before);

    $this->post("/latihan/{$s->id}/ulang", ['soal' => 'salah']);
    $wrong = PracticeSession::latest('id')->first();
    expect($wrong->items->pluck('question_id')->all())->toBe($s->items->slice(1, 2)->pluck('question_id')->values()->all())->and($wrong->settings['limit_seconds'])->toBe(50);

    $this->post("/latihan/{$again->id}/ulang", ['soal' => 'semua'])->assertNotFound(); // belum selesai
});

test('TKP: yang salah berarti skor di bawah 5, dan soal nonaktif dilewati', function () {
    $s = worked(['pelayanan-publik' => ['e', 'd', 'a']]);
    Question::whereKey($s->items[2]->question_id)->update(['is_active' => false]);
    $this->post("/latihan/{$s->id}/ulang", ['soal' => 'salah']);
    expect(PracticeSession::latest('id')->first()->items->pluck('question_id')->all())->toBe([$s->items[1]->question_id]);
    Question::query()->update(['is_active' => false]);
    $this->from('/riwayat')->post("/latihan/{$s->id}/ulang", ['soal' => 'semua'])->assertRedirect('/riwayat')->assertSessionHas('notice');
});

test('menghapus riwayat tidak menghapus latihan ulangannya', function () {
    $s = worked(['berhitung' => ['b']]);
    $this->post("/latihan/{$s->id}/ulang", ['soal' => 'semua']);
    $this->delete("/latihan/{$s->id}")->assertRedirect('/riwayat');
    $left = PracticeSession::sole();
    expect($left->source_session_id)->toBeNull()->and($left->isRepeat())->toBeTrue()->and($left->items)->toHaveCount(1);
});
