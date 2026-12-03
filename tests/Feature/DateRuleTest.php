<?php

use App\Models\ImportLog;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use App\Practice\DateRule;
use App\Practice\QuestionPool;
use App\Practice\SessionStarter;
use App\Practice\Simulation;
use Database\Seeders\KisiKisiSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

beforeEach(function () {
    $this->withoutVite()->seed(KisiKisiSeeder::class);
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
    Carbon::setTestNow('2026-12-03 18:00:00'); // 4 Desember 01.00 WIB
});

function dated(string $slug, string $date, int $count = 1): void
{
    makeQuestions($slug, $count);
    Question::latest('id')->limit($count)->get()->each->update(['question_date' => $date]);
}

function rules(array $change = []): array
{
    return ['rules' => array_replace(array_fill_keys(['TWK', 'TIU', 'TKP'], ['mode' => 'semua', 'from' => '', 'to' => '', 'months' => 6]), $change)];
}

function usable(string $source = 'acak'): array
{
    return QuestionPool::query(test()->admin, Topic::pluck('id')->all(), $source, 'campur')->orderBy('id')->get()->map(fn ($q) => $q->topic->subject->code.' '.$q->question_date)->all();
}

test('aturan tanggal dipisah per jenis soal, termasuk tanggal batasnya', function () {
    foreach (['2026-06-03', '2026-06-04', '2026-11-30', '2026-12-01'] as $date) {
        foreach (['nasionalisme', 'berhitung', 'pelayanan-publik'] as $slug) {
            dated($slug, $date);
        }
    }
    expect(usable())->toHaveCount(12);
    $this->put('/admin/tanggal-soal', rules([
        'TWK' => ['mode' => 'bulan', 'months' => 6],
        'TIU' => ['mode' => 'sejak', 'from' => '2026-12-01'],
        'TKP' => ['mode' => 'rentang', 'from' => '2026-06-04', 'to' => '2026-11-30'],
    ]))->assertSessionHasNoErrors();
    expect(collect(usable())->sort()->values()->all())->toBe(['TIU 2026-12-01', 'TKP 2026-06-04', 'TKP 2026-11-30', 'TWK 2026-06-04', 'TWK 2026-11-30', 'TWK 2026-12-01']);

    Carbon::setTestNow('2026-12-04 18:00:00'); // batas bulan maju sendiri
    expect(usable())->not->toContain('TWK 2026-06-04')->toContain('TKP 2026-06-04');

    $this->seed(KisiKisiSeeder::class); // deploy menjalankan seeder ini dan tidak boleh menghapus pengaturan
    expect(Subject::pluck('date_mode', 'code')->all())->toBe(['TWK' => 'bulan', 'TIU' => 'sejak', 'TKP' => 'rentang']);
    $this->get('/latihan')->assertInertia(fn (AssertableInertia $p) => $p->where('subjects.0.dates', 'Sejak 5 Jun 2026')->where('subjects.2.dates', '4 Jun 2026 – 30 Nov 2026'));
    $this->put('/admin/tanggal-soal', rules())->assertSessionHasNoErrors();
    expect(usable())->toHaveCount(12);
});

test('pengaturan yang salah ditolak dan hanya admin yang boleh', function (array $rule, string $field) {
    $this->put('/admin/tanggal-soal', rules(['TIU' => $rule]))->assertSessionHasErrors("rules.TIU.$field");
    expect(Subject::where('date_mode', '!=', 'semua')->count())->toBe(0);
    $this->actingAs(User::factory()->create());
    $this->put('/admin/tanggal-soal', rules())->assertForbidden();
    $this->get('/admin/tanggal-soal')->assertForbidden();
    $this->patch('/admin/soal/tanggal', ['ids' => [1], 'date' => '2026-01-01'])->assertForbidden();
})->with([
    [['mode' => 'lain'], 'mode'],
    [['mode' => 'bulan', 'months' => 5], 'months'],
    [['mode' => 'sejak', 'from' => ''], 'from'],
    [['mode' => 'rentang', 'from' => '2026-12-02', 'to' => '2026-12-01'], 'to'],
    [['mode' => 'rentang', 'from' => '2026-02-30', 'to' => '2026-12-01'], 'from'],
]);

test('soal salah, ditandai, ulangan, dan latihan berjalan tidak dibatasi tanggal', function () {
    dated('berhitung', '2020-01-01', 2);
    $s = SessionStarter::start($this->admin, Question::pluck('id'), ['title' => 'Uji', 'feedback' => 'akhir'], null);
    $this->put('/admin/tanggal-soal', rules(['TIU' => ['mode' => 'bulan', 'months' => 1]]));
    $this->get("/latihan/{$s->id}")->assertInertia(fn (AssertableInertia $p) => $p->has('items', 2));
    $s->whileActive(fn ($x) => $x->finish());
    DB::table('bookmarks')->insert(['user_id' => $this->admin->id, 'question_id' => Question::value('id')]);
    expect([count(usable()), count(usable('baru')), count(usable('masih')), count(usable('salah')), count(usable('tanda'))])->toBe([0, 0, 2, 2, 1]);
    $this->post('/latihan', choice(['count' => 1]))->assertSessionHasErrors('count');
    begin(['source' => 'salah', 'count' => 2]);
    expect(PracticeSession::count())->toBe(2);
});

test('simulasi hanya memakai soal dalam tanggal dan tidak mengganti dengan soal lama', function () {
    Topic::pluck('slug')->each(fn ($slug) => dated($slug, '2026-11-01', 9));
    dated('berhitung', '2020-01-01', 30);
    $this->put('/admin/tanggal-soal', rules(['TIU' => ['mode' => 'sejak', 'from' => '2026-10-01']]));
    expect(Question::findMany(Simulation::pick())->min('question_date'))->toBe('2026-11-01');
    $this->put('/admin/tanggal-soal', rules(['TIU' => ['mode' => 'sejak', 'from' => '2026-12-01']]));
    expect(Simulation::pick())->toBeNull()->and(Simulation::status()['ready'])->toBeFalse();
});

test('tanggal soal dari form: otomatis hari ini WIB, bisa diubah, dan diperiksa', function () {
    $this->post('/admin/soal', payload())->assertSessionHasNoErrors();
    $q = Question::sole();
    expect($q->question_date)->toBe('2026-12-04');
    $this->put("/admin/soal/{$q->id}", payload(['date' => '2026-01-31']))->assertSessionHasNoErrors();
    $this->put("/admin/soal/{$q->id}", payload())->assertSessionHasNoErrors();
    expect($q->fresh()->question_date)->toBe('2026-01-31');
    $this->put("/admin/soal/{$q->id}", payload(['date' => '2026-02-30']))->assertSessionHasErrors('date');
});

test('tanggal soal dari excel: teks, sel tanggal, kosong, dan salah', function () {
    $file = excel([row(['tanggal_soal' => '31/10/2026']), row(['kode' => 'R-2']), row(['kode' => 'R-3']), row(['kode' => 'R-4', 'tanggal_soal' => '2026-09-01'])], function ($sheet) {
        $sheet->setCellValueExplicit('D3', 46300, DataType::TYPE_NUMERIC);
        $sheet->getStyle('D3')->getNumberFormat()->setFormatCode('m/d/yyyy');
    });
    sendImport($file, 'a.xlsx')->assertSessionHasNoErrors();
    $import = ImportLog::sole();
    $this->get("/admin/impor/{$import->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('rows.0.date', '2026-10-31')->where('rows.2.date', '2026-12-04'));
    $this->post("/admin/impor/{$import->id}")->assertSessionHasNoErrors();
    expect(Question::orderBy('code')->pluck('question_date')->all())->toBe(['2026-10-31', '2026-10-05', '2026-12-04', '2026-09-01']);
    sendImport(excel([row(['kode' => 'R-9', 'tanggal_soal' => '31/02/2026'])]), 'b.xlsx');
    $this->get('/admin/impor/'.ImportLog::latest('id')->value('id'))->assertInertia(fn (AssertableInertia $p) => $p->has('rows.0.errors', 1));
});

test('paket soal memakai tanggal folder, dan soal:fresh tidak mengubahnya', function () {
    config(['cpns.seed_path' => sys_get_temp_dir().'/uji-tanggal-'.uniqid()]);
    batch('2026_03_05_001_a', [row(), row(['kode' => 'R-2', 'tanggal_soal' => '2026-04-01'])]);
    batch('lain', [row(['kode' => 'R-3'])]);
    $dates = ['2026-03-05', '2026-04-01', '2026-12-04'];
    $this->artisan('soal:seed')->assertSuccessful();
    expect(Question::orderBy('code')->pluck('question_date')->all())->toBe($dates);
    $this->artisan('soal:fresh', ['--force' => true])->assertSuccessful();
    expect(Question::orderBy('code')->pluck('question_date')->all())->toBe($dates);
});

test('bank soal: saring dan ubah tanggal beberapa soal', function () {
    dated('berhitung', '2026-01-01', 2);
    dated('nasionalisme', '2026-12-01');
    $this->put('/admin/tanggal-soal', rules(['TIU' => ['mode' => 'sejak', 'from' => '2026-06-01']]));
    $total = fn (string $query) => $this->get("/admin/soal?$query")->assertOk()->inertiaProps('questions.total');
    expect([$total(''), $total('tanggal=dipakai'), $total('tanggal=luar'), $total('dari=2026-12-01'), $total('sampai=2026-01-01'), $total('tanggal=luar&topik=nasionalisme')])->toBe([3, 1, 2, 1, 2, 0]);
    $this->get('/admin/soal')->assertInertia(fn (AssertableInertia $p) => $p->where('questions.data.0.in_date', true)->where('questions.data.1.in_date', false)->where('questions.data.1.date', '2026-01-01'));
    $this->patch('/admin/soal/tanggal', ['ids' => Question::orderBy('id')->limit(2)->pluck('id')->all(), 'date' => '2026-07-01'])->assertSessionHasNoErrors();
    expect($total('tanggal=luar'))->toBe(0)->and(Question::where('question_date', '2026-07-01')->count())->toBe(2);
    $this->patch('/admin/soal/tanggal', ['ids' => [], 'date' => 'x'])->assertSessionHasErrors(['ids', 'date']);
});

test('halaman tanggal soal berisi jumlah soal aktif dan bulan mundur yang benar', function () {
    dated('berhitung', '2026-01-01', 2);
    Question::latest('id')->first()->update(['is_active' => false]);
    $this->get('/admin/tanggal-soal')->assertInertia(fn (AssertableInertia $p) => $p->has('subjects', 3)->has('counts', 1)->where('counts.0.n', 1)->where('counts.0.date', '2026-01-01'));
    Carbon::setTestNow('2026-08-31 05:00:00');
    expect(DateRule::monthsAgo(6))->toBe('2026-02-28');
});
