<?php

namespace App\Console\Commands;

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionSeedBatch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

#[Signature('soal:fresh {--hapus-riwayat : Ikut hapus semua riwayat latihan} {--force : Jalankan tanpa bertanya}')]
#[Description('Hapus semua soal, lalu masukkan ulang semua paket soal')]
class FreshQuestions extends Command
{
    public function handle(): int
    {
        if (! glob(config('cpns.seed_path').'/*/soal.json')) {
            $this->error('Tidak ada paket soal. Tidak ada yang dihapus.');

            return self::FAILURE;
        }

        // Soal yang pernah dikerjakan terikat pada riwayat, jadi tidak bisa dihapus sendirian.
        $sessions = PracticeSession::count();
        if ($sessions && ! $this->option('hapus-riwayat')) {
            $this->error("Ada $sessions riwayat latihan yang memakai soal. Tidak ada yang dihapus.");
            $this->line('Untuk ikut menghapus semua riwayat latihan: php artisan soal:fresh --hapus-riwayat');

            return self::FAILURE;
        }

        $this->warn('Database: '.DB::connection()->getDatabaseName());
        $this->line('Dihapus: '.Question::count()." soal (termasuk dari form dan Excel), $sessions riwayat latihan, serta semua tanda dan laporan soal.");
        $this->line('Tetap ada: akun dan materi. Pilihan contoh soal di materi kembali otomatis.');
        if (! $this->option('force') && ! $this->confirm('Data tidak bisa dikembalikan. Lanjutkan?')) {
            $this->line('Dibatalkan.');

            return self::FAILURE;
        }

        $disk = Storage::disk('local');
        $old = $disk->files('questions');
        try {
            DB::transaction(function () {
                PracticeSession::query()->delete();
                Question::query()->delete();
                QuestionSeedBatch::query()->delete();
                if ($this->call('soal:seed') !== self::SUCCESS) {
                    throw new RuntimeException('Paket soal gagal dimasukkan.');
                }
            });
        } catch (Throwable $e) {
            $disk->delete(array_values(array_diff($disk->files('questions'), $old)));
            $this->error($e->getMessage().' Semua dikembalikan seperti semula.');

            return self::FAILURE;
        }
        $disk->delete($old);
        $this->info('Selesai. Sekarang ada '.Question::count().' soal.');

        return self::SUCCESS;
    }
}
