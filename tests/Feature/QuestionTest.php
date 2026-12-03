<?php

use App\Models\ImportLog;
use App\Models\Media;
use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionSeedBatch;
use App\Models\User;
use App\Practice\SessionStarter;
use App\Questions\QuestionDraft;
use App\Questions\QuestionImporter;
use Database\Seeders\KisiKisiSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

beforeEach(function () {
    $this->withoutVite()->seed(KisiKisiSeeder::class);
    Storage::fake('local');
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function png(string $name = 'a.png'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, base64_decode(PNG));
}

function payload(array $change = []): array
{
    return array_replace_recursive([
        'code' => 'HIT-1', 'topic' => 'berhitung', 'difficulty' => 'mudah', 'body' => '1 + 1 = …', 'key' => 'b', 'explanation' => 'Jumlahkan.', 'source' => '',
        'options' => collect(['a' => '0', 'b' => '2', 'c' => '3', 'd' => '4', 'e' => '5'])->map(fn ($b) => ['body' => $b, 'score' => null])->all(),
    ], $change);
}

function row(array $change = []): array
{
    return array_replace(['kode' => 'R-1', 'sub_materi' => 'Deret Angka', 'kesulitan' => 'mudah', 'soal' => '2, 4, 6, …',
        'opsi_a' => '7', 'opsi_b' => '8', 'opsi_c' => '9', 'opsi_d' => '10', 'opsi_e' => '11', 'kunci' => 'B', 'pembahasan' => 'Tambah 2.'], $change);
}

/** Buat file Excel dari beberapa soal. */
function excel(array $rows, ?callable $touch = null): string
{
    $book = new Spreadsheet;
    $sheet = $book->getActiveSheet();
    foreach ([QuestionDraft::columns(), ...array_map(fn ($r) => array_map(fn ($c) => $r[$c] ?? '', QuestionDraft::columns()), $rows)] as $y => $line) {
        foreach ($line as $x => $value) {
            $sheet->setCellValueExplicit([$x + 1, $y + 1], $value, DataType::TYPE_STRING);
        }
    }
    if ($touch) {
        $touch($sheet);
    }
    $file = tempnam(sys_get_temp_dir(), 'uji');
    (new Xlsx($book))->save($file);

    return $file;
}

function zipOf(array $files): string
{
    $path = tempnam(sys_get_temp_dir(), 'uji');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);
    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    return $path;
}

function sendImport(string $path, string $name)
{
    return test()->post('/admin/impor', ['file' => new UploadedFile($path, $name, null, null, true)]);
}

/* ---------- form ---------- */

test('peserta tidak bisa mengelola soal', function () {
    $this->actingAs(User::factory()->create());
    foreach (['/admin/soal', '/admin/soal/baru', '/admin/impor', '/admin/impor/template'] as $url) {
        $this->get($url)->assertForbidden();
    }
    $this->post('/admin/soal', payload())->assertForbidden();
    $this->post('/admin/impor')->assertForbidden();
    expect(Question::count())->toBe(0);
});

test('form menyimpan soal, kunci, dan pilihan bernilai 0', function () {
    $this->post('/admin/soal', payload())->assertRedirect('/admin/soal');
    $q = Question::with('options')->sole();
    expect($q->options->pluck('score', 'label')->all())->toBe(['a' => 0, 'b' => 5, 'c' => 0, 'd' => 0, 'e' => 0])
        ->and($q->options->first()->body)->toBe('0');
    $this->get('/admin/soal')->assertInertia(fn (AssertableInertia $p) => $p->has('questions.data', 1));
    $this->get('/admin/soal?cari=tidakada')->assertInertia(fn (AssertableInertia $p) => $p->has('questions.data', 0));
    $this->get("/admin/soal/{$q->id}/ubah")->assertInertia(fn (AssertableInertia $p) => $p->where('question.options.b.score', 5));
});

test('form menolak isi yang salah', function (array $change, string $field) {
    $this->post('/admin/soal', payload($change))->assertSessionHasErrors($field);
    expect(Question::count())->toBe(0);
})->with([
    'kode kosong' => [['code' => ''], 'code'],
    'kode aneh' => [['code' => '../x'], 'code'],
    'materi' => [['topic' => 'zzz'], 'topic'],
    'kesulitan' => [['difficulty' => 'gampang'], 'difficulty'],
    'soal kosong' => [['body' => ' '], 'body'],
    'pilihan kosong' => [['options' => ['c' => ['body' => '']]], 'option_c'],
    'tanpa kunci' => [['key' => ''], 'answer'],
    'pembahasan kosong' => [['explanation' => ''], 'explanation'],
    'skor tkp kembar' => [['topic' => 'jejaring-kerja', 'options' => ['a' => ['score' => 5], 'b' => ['score' => 5], 'c' => ['score' => 3], 'd' => ['score' => 2], 'e' => ['score' => 1]]], 'answer'],
]);

test('tkp menyimpan skor 1 sampai 5', function () {
    $this->post('/admin/soal', payload(['topic' => 'jejaring-kerja', 'options' => ['a' => ['score' => 3], 'b' => ['score' => 5], 'c' => ['score' => 1], 'd' => ['score' => 2], 'e' => ['score' => 4]]]))->assertSessionHasNoErrors();
    expect(Question::sole()->options->pluck('score', 'label')->all())->toBe(['a' => 3, 'b' => 5, 'c' => 1, 'd' => 2, 'e' => 4]);
});

test('kode kembar ditolak, tetapi soal sendiri boleh disimpan ulang', function () {
    $this->post('/admin/soal', payload());
    $this->post('/admin/soal', payload(['code' => 'hit-1']))->assertSessionHasErrors('code');
    $q = Question::sole();
    $this->put("/admin/soal/{$q->id}", payload(['body' => 'Baru']))->assertSessionHasNoErrors();
    expect($q->refresh()->body)->toBe('Baru');
    $this->patch("/admin/soal/{$q->id}/status");
    expect($q->refresh()->is_active)->toBeFalse();
});

test('gambar di soal, pilihan, dan pembahasan disimpan lalu bisa diganti', function () {
    $image = fn ($text) => ['file' => png(), 'description' => $text];
    $this->post('/admin/soal', payload(['options' => ['c' => ['body' => '']], 'images' => ['soal' => $image('Gambar soal'), 'c' => $image('Gambar C'), 'pembahasan' => $image('Jawaban')]]))->assertSessionHasNoErrors();
    $q = Question::sole();
    $old = $q->media()->pluck('path', 'slot');
    expect($old)->toHaveCount(3);
    $this->get(Media::first()->url())->assertOk()->assertHeader('Content-Type', 'image/png');

    // Gambar soal dipertahankan, gambar C diganti, gambar pembahasan dilepas.
    $this->put("/admin/soal/{$q->id}", payload(['options' => ['c' => ['body' => '']], 'images' => ['soal' => ['description' => 'Baru'], 'c' => $image('Gambar C')]]))->assertSessionHasNoErrors();
    $new = $q->media()->pluck('path', 'slot');
    expect($new['soal'])->toBe($old['soal'])->and($new['c'])->not->toBe($old['c'])->and($new)->toHaveCount(2)
        ->and($q->media()->where('slot', 'soal')->value('description'))->toBe('Baru');
    Storage::disk('local')->assertExists($old->all()); // untuk laporan lama

    auth()->logout();
    $this->get(Media::first()->url())->assertRedirect('/login');
});

test('gambar yang salah ditolak', function () {
    $try = fn ($file, $text = 'x') => $this->post('/admin/soal', payload(['images' => ['soal' => ['file' => $file, 'description' => $text]]]))->assertSessionHasErrors('image_soal');
    $try(png(), '');
    $try(UploadedFile::fake()->createWithContent('a.png', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'));
    $try(UploadedFile::fake()->createWithContent('a.png', '<?php echo 1;'));
    $try(UploadedFile::fake()->createWithContent('a.png', base64_decode(PNG).str_repeat('x', 2 * 1024 * 1024)));
    $this->post('/admin/soal', payload(['images' => ['soal' => ['description' => 'tanpa file']]]))->assertSessionHasErrors('image_soal');
    expect(Question::count())->toBe(0)->and(Storage::disk('local')->allFiles('questions'))->toBe([]);
});

test('penyimpanan yang gagal tidak meninggalkan soal atau gambar', function () {
    $file = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($file, base64_decode(PNG));
    $draft = QuestionDraft::fromRow(row(['gambar_soal' => 'a.png', 'deskripsi_soal' => 'x']), fn () => $file);
    expect(fn () => app(QuestionImporter::class)->save([$draft], alongside: fn () => throw new RuntimeException('gagal')))->toThrow(RuntimeException::class);
    expect(Question::count())->toBe(0)->and(Storage::disk('local')->allFiles('questions'))->toBe([]);
});

/* ---------- excel ---------- */

test('template bisa dibaca lagi dan kolomnya lengkap', function () {
    $file = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($file, $this->get('/admin/impor/template')->assertOk()->streamedContent());
    $book = IOFactory::load($file);
    expect(array_filter($book->getSheet(0)->rangeToArray('A1:AH1')[0]))->toEqualCanonicalizing(QuestionDraft::columns())
        ->and($book->getSheetNames())->toBe(['Soal', 'Petunjuk']);
});

test('excel dipratinjau lalu disimpan satu kali', function () {
    sendImport(excel([row(), row(['kode' => 'R-2'])]), 'soal.xlsx')->assertRedirect();
    $log = ImportLog::sole();
    $this->get("/admin/impor/{$log->id}")->assertInertia(fn (AssertableInertia $p) => $p->has('rows', 2)->where('rows.0.line', 2)->where('rows.0.errors', []));
    expect(Question::count())->toBe(0);

    $this->actingAs(User::factory()->admin()->create())->post("/admin/impor/{$log->id}")->assertNotFound(); // milik admin lain
    $this->actingAs($this->admin)->post("/admin/impor/{$log->id}")->assertRedirect('/admin/soal');
    $this->post("/admin/impor/{$log->id}")->assertNotFound();
    expect(Question::count())->toBe(2)->and($log->refresh()->status)->toBe('saved')->and(Storage::disk('local')->allFiles('imports'))->toBe([]);
});

test('satu baris salah membuat semua baris batal', function () {
    sendImport(excel([row(), row(['kode' => 'R-2', 'kunci' => 'Z']), row(['kode' => 'r-1'])]), 'soal.xlsx');
    $log = ImportLog::sole();
    $this->get("/admin/impor/{$log->id}")->assertInertia(fn (AssertableInertia $p) => $p->where('rows.0.errors', [])->has('rows.1.errors', 1)->has('rows.2.errors', 1));
    $this->post("/admin/impor/{$log->id}")->assertSessionHasErrors('file');
    expect(Question::count())->toBe(0);
});

test('persen dan rumus excel tetap sebagai teks', function () {
    sendImport(excel([row()], function ($sheet) {
        $at = fn ($c) => array_search($c, QuestionDraft::columns()) + 1;
        $sheet->setCellValue([$at('opsi_a'), 2], 0.25)->getStyle([$at('opsi_a'), 2])->getNumberFormat()->setFormatCode('0%');
        $sheet->setCellValue([$at('opsi_c'), 2], '=1+1');
    }), 'soal.xlsx');
    $this->post('/admin/impor/'.ImportLog::sole()->id)->assertSessionHasNoErrors();
    expect(Question::sole()->options->pluck('body', 'label')->only(['a', 'c'])->all())->toBe(['a' => '25%', 'c' => '=1+1']);
});

test('zip memasang gambar pada soal dan pilihan yang benar', function (string $root) {
    $path = zipOf([
        $root.'soal.xlsx' => file_get_contents(excel([row(['gambar_soal' => 'S.png', 'deskripsi_soal' => 'Deret', 'opsi_b' => '', 'gambar_b' => 'b.png', 'deskripsi_b' => 'Delapan'])])),
        $root.'images/s.png' => base64_decode(PNG), $root.'images/b.png' => base64_decode(PNG), $root.'images/../../jahat.png' => 'x',
    ]);
    sendImport($path, 'paket.zip');
    $this->post('/admin/impor/'.ImportLog::sole()->id)->assertSessionHasNoErrors();
    expect(Question::sole()->media()->pluck('description', 'slot')->all())->toEqual(['soal' => 'Deret', 'b' => 'Delapan']);
})->with(['di luar' => '', 'di dalam folder' => 'paket/']);

test('file impor yang salah ditolak dengan pesan', function () {
    $fail = fn ($path, $name) => sendImport($path, $name)->assertSessionHasErrors('file');
    $text = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($text, 'bukan excel');
    $fail($text, 'a.xlsx');
    $fail($text, 'a.zip');
    $fail($text, 'a.csv');
    $fail(zipOf(['lain.txt' => 'x']), 'a.zip');
    $fail(excel([]), 'a.xlsx');
    $image = tempnam(sys_get_temp_dir(), 'uji');
    file_put_contents($image, base64_decode(PNG));
    $fail(excel([row()], function ($sheet) use ($image) {
        (new Drawing)->setPath($image)->setWorksheet($sheet);
    }), 'a.xlsx');
    sendImport(excel([row(['gambar_soal' => 'hilang.png', 'deskripsi_soal' => 'x'])]), 'a.xlsx');
    $this->get('/admin/impor/'.ImportLog::latest('id')->first()->id)->assertInertia(fn (AssertableInertia $p) => $p->has('rows.0.errors', 2));
    expect(Question::count())->toBe(0);
});

/* ---------- seeder ---------- */

function batch(string $name, array $rows, array $images = []): void
{
    $folder = config('cpns.seed_path')."/$name";
    File::ensureDirectoryExists("$folder/images");
    file_put_contents("$folder/soal.json", json_encode($rows));
    foreach ($images as $image) {
        file_put_contents("$folder/images/$image", base64_decode(PNG));
    }
}

describe('seeder', function () {
    beforeEach(fn () => config(['cpns.seed_path' => sys_get_temp_dir().'/uji-soal-'.uniqid()]));

    test('paket hanya dijalankan satu kali dan paket baru ikut jalan', function () {
        batch('01_a', [row(['gambar_soal' => 's.png', 'deskripsi_soal' => 'Deret'])], ['s.png']);
        $this->artisan('soal:seed')->assertSuccessful();
        $this->artisan('soal:seed')->expectsOutputToContain('Tidak ada paket baru')->assertSuccessful();
        expect(Question::count())->toBe(1)->and(Media::count())->toBe(1);
        batch('02_b', [row(['kode' => 'R-2'])]);
        $this->artisan('soal:seed')->assertSuccessful();
        expect(Question::count())->toBe(2)->and(QuestionSeedBatch::count())->toBe(2);
    });

    test('paket gagal tidak tercatat dan bisa dijalankan lagi setelah diperbaiki', function () {
        batch('01_a', [row(), row(['kode' => 'R-2', 'kunci' => ''])]);
        $this->artisan('soal:seed')->assertFailed();
        expect(Question::count())->toBe(0)->and(QuestionSeedBatch::count())->toBe(0);
        batch('01_a', [row(), row(['kode' => 'R-2'])]);
        $this->artisan('soal:seed')->assertSuccessful();
        expect(Question::count())->toBe(2);
    });

    test('perubahan pada paket lama hanya diberi peringatan', function () {
        batch('01_a', [row()]);
        $this->artisan('soal:seed');
        batch('01_a', [row(['soal' => 'diubah'])]);
        $this->artisan('soal:seed')->expectsOutputToContain('isi berubah')->assertSuccessful();
        expect(Question::sole()->body)->toBe('2, 4, 6, …');
    });

    test('gambar di luar folder paket dan json rusak ditolak', function () {
        batch('01_a', [row(['gambar_soal' => '../soal.json', 'deskripsi_soal' => 'x'])]);
        $this->artisan('soal:seed')->assertFailed();
        file_put_contents(config('cpns.seed_path').'/01_a/soal.json', '{rusak');
        $this->artisan('soal:seed')->assertFailed();
        expect(Question::count())->toBe(0);
    });

    test('soal:fresh mengganti semua soal dan gambar, akun tetap ada', function () {
        batch('01_a', [row(['gambar_soal' => 's.png', 'deskripsi_soal' => 'Deret'])], ['s.png']);
        $this->artisan('soal:seed');
        app(QuestionImporter::class)->save([QuestionDraft::fromRow(row(['kode' => 'FORM-1']), fn () => null)]);
        $old = Media::sole()->path;
        batch('01_a', [row(['soal' => 'baru', 'gambar_soal' => 's.png', 'deskripsi_soal' => 'Deret'])], ['s.png']);
        $this->artisan('soal:fresh')->expectsConfirmation('Data tidak bisa dikembalikan. Lanjutkan?', 'no')->assertFailed();
        expect(Question::count())->toBe(2);
        $this->artisan('soal:fresh', ['--force' => true])->assertSuccessful();
        expect(Question::sole()->body)->toBe('baru')->and(User::count())->toBe(1)->and(Storage::disk('local')->files('questions'))->toBe([Media::sole()->path]);
        Storage::disk('local')->assertMissing($old);
    });

    test('soal:fresh menolak jika ada riwayat, kecuali diminta ikut dihapus', function () {
        batch('01_a', [row()]);
        $this->artisan('soal:seed');
        SessionStarter::start($this->admin, Question::pluck('id'), ['title' => 'Uji', 'feedback' => 'akhir'], null);
        $this->artisan('soal:fresh', ['--force' => true])->expectsOutputToContain('Ada 1 riwayat')->assertFailed();
        expect(PracticeSession::count())->toBe(1);
        $this->artisan('soal:fresh', ['--force' => true, '--hapus-riwayat' => true])->assertSuccessful();
        expect(PracticeSession::count())->toBe(0)->and(Question::count())->toBe(1);
    });

    test('soal:fresh mengembalikan semuanya jika paket gagal atau tidak ada', function () {
        batch('01_a', [row(['gambar_soal' => 's.png', 'deskripsi_soal' => 'Deret'])], ['s.png']);
        $this->artisan('soal:seed');
        $id = Question::sole()->id;
        $files = Storage::disk('local')->files('questions');
        batch('02_b', [row(['kode' => 'R-2', 'kunci' => ''])]);
        $this->artisan('soal:fresh', ['--force' => true])->assertFailed();
        expect(Question::sole()->id)->toBe($id)->and(QuestionSeedBatch::count())->toBe(1)->and(Storage::disk('local')->files('questions'))->toBe($files);
        config(['cpns.seed_path' => sys_get_temp_dir().'/kosong-'.uniqid()]);
        $this->artisan('soal:fresh', ['--force' => true])->assertFailed();
        expect(Question::count())->toBe(1);
    });
});
