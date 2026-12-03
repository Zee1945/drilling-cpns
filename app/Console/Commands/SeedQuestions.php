<?php

namespace App\Console\Commands;

use App\Models\QuestionSeedBatch;
use App\Questions\QuestionDraft;
use App\Questions\QuestionImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use JsonException;
use RuntimeException;
use Throwable;

#[Signature('soal:seed')]
#[Description('Masukkan paket soal yang belum pernah dijalankan')]
class SeedQuestions extends Command
{
    public function handle(QuestionImporter $importer): int
    {
        $folders = glob(config('cpns.seed_path').'/*', GLOB_ONLYDIR) ?: [];
        sort($folders);
        $done = QuestionSeedBatch::pluck('checksum', 'name');
        $new = 0;

        foreach ($folders as $folder) {
            $name = basename($folder);
            $checksum = $this->checksum($folder);

            if ($done->has($name)) {
                if ($done[$name] !== $checksum) {
                    $this->warn("$name: isi berubah setelah dijalankan. Paket dilewati; buat paket baru untuk perubahan ini.");
                }

                continue;
            }

            try {
                $drafts = $this->drafts($folder);
                $importer->save($drafts, alongside: fn () => QuestionSeedBatch::create([
                    'name' => $name, 'checksum' => $checksum, 'question_count' => count($drafts), 'ran_at' => now(),
                ]));
            } catch (Throwable $e) {
                $this->error("$name gagal. Tidak ada soal dari paket ini yang disimpan.");
                $this->line($e->getMessage());

                return self::FAILURE;
            }
            $new++;
            $this->info("$name: ".count($drafts).' soal ditambahkan.');
        }

        if ($new === 0) {
            $this->line('Tidak ada paket baru.');
        }

        return self::SUCCESS;
    }

    /** @return list<QuestionDraft> */
    private function drafts(string $folder): array
    {
        if (! is_file("$folder/soal.json")) {
            throw new RuntimeException('File soal.json tidak ditemukan.');
        }
        try {
            $rows = json_decode((string) file_get_contents("$folder/soal.json"), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('soal.json tidak bisa dibaca: '.$e->getMessage());
        }
        if (! is_array($rows) || ! array_is_list($rows) || $rows === [] || array_filter($rows, fn ($r) => ! is_array($r))) {
            throw new RuntimeException('soal.json harus berisi daftar soal.');
        }

        // Soal tanpa tanggal memakai tanggal di nama folder, supaya soal:fresh tidak membuat soal lama terlihat baru.
        $date = preg_match('/\A(\d{4})_(\d{2})_(\d{2})_/', basename($folder), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? "$m[1]-$m[2]-$m[3]" : '';

        return array_map(fn (array $row) => QuestionDraft::fromRow(($row['tanggal_soal'] ?? '') === '' ? ['tanggal_soal' => $date] + $row : $row, function (string $image) use ($folder) {
            $file = "$folder/images/$image";

            return basename($image) === $image && is_file($file) ? $file : null;
        }), $rows);
    }

    private function checksum(string $folder): string
    {
        $files = array_filter([...(glob("$folder/*") ?: []), ...(glob("$folder/images/*") ?: [])], is_file(...));
        sort($files);
        // Akhir baris soal.json disamakan, karena Git bisa mengubahnya di Windows.
        $parts = array_map(function ($f) use ($folder) {
            $content = (string) file_get_contents($f);
            $content = str_ends_with($f, '.json') ? str_replace("\r\n", "\n", $content) : $content;

            return substr($f, strlen($folder)).':'.hash('sha256', $content);
        }, $files);

        return hash('sha256', implode("\n", $parts));
    }
}
