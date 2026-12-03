<?php

namespace App\Reports;

use App\Models\PracticeSession;
use App\Models\SessionQuestion;
use Illuminate\Support\Collection;

/** Isi laporan sebagai JSON untuk AI. Nama dan email peserta tidak disertakan. */
class SessionJson
{
    private const NOTE = 'TWK dan TIU: benar 5, salah atau kosong 0. TKP: skor 1-5 per pilihan, kosong 0. Pemahaman = skor / skor maksimal x 100. few = kurang dari 5 soal.';

    /** @return array<string, mixed> */
    public static function make(PracticeSession $session): array
    {
        return ['jenis' => 'laporan latihan SKD CPNS', 'keterangan' => self::NOTE] + self::session($session) + ['laporan' => SessionReport::make($session)];
    }

    /**
     * @param  Collection<int, PracticeSession>  $sessions
     * @return array<string, mixed>
     */
    public static function combined(Collection $sessions, int $skipped): array
    {
        $report = CombinedReport::make($sessions, $skipped);

        return [
            'jenis' => 'laporan gabungan SKD CPNS', 'keterangan' => self::NOTE,
            'ringkasan' => $report['total'], 'per_sub_materi' => $report['topics'], 'penyebab_salah' => $report['causes'],
            'latihan_lama_tidak_dimasukkan' => $skipped,
            'latihan' => $sessions->map(fn (PracticeSession $s) => self::session($s))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function session(PracticeSession $s): array
    {
        return [
            'judul' => $s->settings['title'], 'simulasi' => $s->kind === 'simulasi', 'ulang' => $s->isRepeat(),
            'mulai' => $s->started_at->copy()->setTimezone(Progress::ZONE)->toIso8601String(),
            'selesai' => $s->finished_at->copy()->setTimezone(Progress::ZONE)->toIso8601String(),
            'batas_detik' => $s->settings['limit_seconds'] ?? null, 'skor' => $s->score, 'skor_maksimal' => $s->max_score,
            'soal' => $s->items->map(fn (SessionQuestion $i) => [
                'nomor' => $i->position, 'kode' => $i->snapshot['code'], 'tes' => $i->snapshot['subject'], 'sub_materi' => $i->snapshot['topic'],
                'kesulitan' => $i->snapshot['difficulty'], 'isi' => $i->snapshot['body'],
                'pilihan' => array_map(fn ($o) => ['label' => $o['label'], 'isi' => $o['body'], 'skor' => $o['score']], $i->snapshot['options']),
                'gambar' => array_map(fn ($g) => $g['description'], $i->snapshot['images']) ?: null,
                'jawaban' => $i->answer, 'hasil' => SessionReport::verdict($i), 'skor' => $i->score,
                'detik' => (int) round($i->milliseconds / 1000), 'target_detik' => $i->snapshot['target_seconds'], 'ragu' => $i->is_flagged,
                'penyebab_salah' => $i->cause ? SessionQuestion::CAUSES[$i->cause] : null, 'pembahasan' => $i->snapshot['explanation'],
            ])->values()->all(),
        ];
    }
}
