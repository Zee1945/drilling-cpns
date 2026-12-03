<?php

namespace App\Questions;

use App\Models\Question;
use App\Models\Topic;
use Illuminate\Http\File;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Satu-satunya pintu masuk soal: form, Excel, dan seeder memakai aturan yang sama. */
class QuestionImporter
{
    public const MAX_IMAGE_BYTES = 2 * 1024 * 1024;

    private const IMAGE_TYPES = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];

    /** @var Collection<int, Topic>|null */
    private ?Collection $topics = null;

    /**
     * Periksa beberapa soal sekaligus.
     *
     * @param  list<QuestionDraft>  $drafts
     * @return array<int, array<string, string>> urutan soal => [bagian => pesan]; kosong berarti semua benar
     */
    public function check(array $drafts, ?Question $editing = null): array
    {
        $used = Question::whereIn('code', array_map(fn ($d) => $d->code, $drafts))
            ->when($editing, fn ($q) => $q->whereKeyNot($editing->id))
            ->pluck('code')->mapWithKeys(fn ($code) => [Str::lower($code) => true])->all();
        $errors = [];

        foreach ($drafts as $i => $draft) {
            $found = $this->checkOne($draft, $editing);
            $code = Str::lower($draft->code);
            if ($code !== '' && isset($used[$code])) {
                $found['code'] = "Kode {$draft->code} sudah dipakai.";
            }
            $used[$code] = true;
            if ($found) {
                $errors[$i] = $found;
            }
        }

        return $errors;
    }

    /**
     * Simpan semua soal atau tidak sama sekali.
     *
     * @param  list<QuestionDraft>  $drafts
     * @param  callable|null  $alongside  dijalankan dalam transaksi yang sama
     * @return list<Question>
     */
    public function save(array $drafts, ?Question $editing = null, ?callable $alongside = null): array
    {
        if ($errors = $this->check($drafts, $editing)) {
            throw new QuestionsInvalid($errors);
        }

        $stored = [];
        try {
            return DB::transaction(function () use ($drafts, $editing, $alongside, &$stored) {
                $saved = [];
                foreach ($drafts as $draft) {
                    $saved[] = $this->write($draft, $editing ?? new Question, $stored);
                }
                if ($alongside) {
                    $alongside();
                }

                return $saved;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($stored); // hanya gambar baru dari penyimpanan yang gagal ini

            throw $e;
        }
    }

    public function findTopic(string $value): ?Topic
    {
        $this->topics ??= Topic::with('subject')->get();
        $value = Str::lower($value);

        return $this->topics->first(fn (Topic $t) => $t->slug === $value || Str::lower($t->name) === $value);
    }

    public static function imageProblem(string $path): ?string
    {
        if (! is_file($path)) {
            return 'file tidak ditemukan.';
        }
        if (filesize($path) > self::MAX_IMAGE_BYTES) {
            return 'ukuran maksimal 2 MB.';
        }

        return self::imageExtension($path) ? null : 'harus PNG, JPG, atau WebP.';
    }

    /** Jenis file dilihat dari isinya, bukan dari namanya. */
    public static function imageExtension(string $path): ?string
    {
        $info = @getimagesize($path);

        return $info ? (self::IMAGE_TYPES[$info[2]] ?? null) : null;
    }

    /** @return array<string, string> */
    private function checkOne(QuestionDraft $d, ?Question $editing): array
    {
        $e = [];
        if ($d->problems) {
            $e['file'] = implode(' ', $d->problems);
        }
        if (! preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]{0,63}\z/', $d->code)) {
            $e['code'] = 'Kode wajib diisi: huruf, angka, titik, atau strip, maksimal 64 karakter.';
        }
        $topic = $this->findTopic($d->topic);
        if (! $topic) {
            $e['topic'] = 'Sub-materi tidak dikenal.';
        }
        if (! in_array($d->difficulty, Question::DIFFICULTIES, true)) {
            $e['difficulty'] = 'Kesulitan harus mudah, sedang, atau sulit.';
        }
        if ($d->date !== '' && ! (preg_match('/\A(20\d\d)-(\d\d)-(\d\d)\z/', $d->date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]))) {
            $e['date'] = 'Tanggal soal tidak benar. Contoh: 2026-12-31.';
        }
        foreach (['body' => 'Soal', 'explanation' => 'Pembahasan'] as $field => $name) {
            if ($d->$field === '') {
                $e[$field] = "$name wajib diisi.";
            } elseif (mb_strlen($d->$field) > 10000) {
                $e[$field] = "$name maksimal 10.000 karakter.";
            }
        }
        if (mb_strlen($d->source) > 255) {
            $e['source'] = 'Sumber maksimal 255 karakter.';
        }

        foreach (Question::LABELS as $l) {
            $body = $d->options[$l]['body'] ?? '';
            $name = 'Pilihan '.strtoupper($l);
            if ($body === '' && ! isset($d->images[$l])) {
                $e["option_$l"] = "$name wajib diisi teks atau gambar.";
            } elseif (mb_strlen($body) > 2000) {
                $e["option_$l"] = "$name maksimal 2.000 karakter.";
            }
        }

        if ($topic?->subject->code === 'TKP') {
            $scores = array_map(fn ($l) => $d->options[$l]['score'] ?? null, Question::LABELS);
            sort($scores);
            if ($scores !== [1, 2, 3, 4, 5]) {
                $e['answer'] = 'Skor TKP harus 1 sampai 5 dan tidak boleh kembar.';
            }
        } elseif ($topic && ! in_array($d->key, Question::LABELS, true)) {
            $e['answer'] = 'Pilih satu kunci jawaban: A, B, C, D, atau E.';
        }

        $kept = $editing ? $editing->media()->pluck('slot')->all() : [];
        foreach ($d->images as $slot => $image) {
            if ($image['description'] === '') {
                $e["image_$slot"] = "Gambar $slot wajib punya deskripsi.";
            } elseif (mb_strlen($image['description']) > 2000) {
                $e["image_$slot"] = "Deskripsi gambar $slot maksimal 2.000 karakter.";
            }
            $problem = $image['file'] !== null ? self::imageProblem($image['file'])
                : (in_array($slot, $kept, true) ? null : 'file tidak ditemukan.');
            if ($problem) {
                $e["image_$slot"] = "Gambar $slot: $problem";
            }
        }

        return $e;
    }

    /** @param  list<string>  $stored */
    private function write(QuestionDraft $d, Question $question, array &$stored): Question
    {
        $topic = $this->findTopic($d->topic);
        $question->fill([
            'code' => $d->code, 'topic_id' => $topic->id, 'difficulty' => $d->difficulty,
            'body' => $d->body, 'explanation' => $d->explanation, 'source' => $d->source === '' ? null : $d->source,
            ...($d->date === '' ? [] : ['question_date' => $d->date]),
        ])->save();

        foreach (Question::LABELS as $l) {
            $body = $d->options[$l]['body'];
            $score = $topic->subject->code === 'TKP' ? $d->options[$l]['score']
                : ($l === $d->key ? config('cpns.max_points_per_question') : 0);
            $question->options()->updateOrCreate(['label' => $l], ['body' => $body === '' ? null : $body, 'score' => $score]);
        }

        // Hanya catatannya yang dilepas. File gambar lama dibiarkan untuk laporan lama.
        $question->media()->whereNotIn('slot', array_keys($d->images))->delete();
        foreach ($d->images as $slot => $image) {
            $values = ['description' => $image['description']];
            if ($image['file'] !== null) {
                $name = Str::uuid().'.'.self::imageExtension($image['file']);
                $path = Storage::disk('local')->putFileAs('questions', new File($image['file']), $name);
                if ($path === false) {
                    throw new RuntimeException('Gambar gagal disimpan.');
                }
                $values['path'] = $stored[] = $path;
            }
            $question->media()->updateOrCreate(['slot' => $slot], $values);
        }

        return $question;
    }
}
