<?php

namespace App\Reports;

use App\Models\PracticeSession;
use App\Models\SessionQuestion;
use App\Models\Subject;
use Illuminate\Support\Collection;

/** Angka laporan satu latihan. Dipakai layar dan PDF supaya hasilnya selalu sama. */
class SessionReport
{
    public const FEW = 5;

    /** @return array<string, mixed> */
    public static function make(PracticeSession $session): array
    {
        $items = $session->items()->get();
        $subjects = Subject::orderBy('position')->get()->keyBy('code');
        $bySubject = $items->groupBy('snapshot.subject');

        return [
            'total' => self::stats($items),
            'is_simulation' => $session->kind === 'simulasi',
            'subjects' => $subjects->filter(fn (Subject $s) => $bySubject->has($s->code))->map(function (Subject $s) use ($bySubject, $session) {
                $stats = self::stats($bySubject[$s->code]);

                return [
                    'code' => $s->code, 'name' => $s->name, ...$stats,
                    'min_score' => $s->min_score, 'full_score' => $s->maxScore(),
                    'min_percent' => round($s->min_score / $s->maxScore() * 100, 1),
                    // Lulus atau tidak hanya dinyatakan pada simulasi penuh.
                    'passed' => $session->kind === 'simulasi' ? $stats['score'] >= $s->min_score : null,
                ];
            })->values()->all(),
            'causes' => self::causes($items),
            'topics' => self::topics($items),
        ];
    }

    /**
     * @param  Collection<int, SessionQuestion>  $items
     * @return list<array<string, mixed>>
     */
    public static function topics(Collection $items): array
    {
        return $items->groupBy('topic_id')->map(fn (Collection $group) => [
            'id' => $group[0]->topic_id, 'subject' => $group[0]->snapshot['subject'], 'name' => $group[0]->snapshot['topic'],
            'target_seconds' => $group[0]->snapshot['target_seconds'], ...self::stats($group),
        ])->sortBy('id')->values()->all();
    }

    /**
     * Penyebab salah yang diisi pengguna.
     *
     * @param  Collection<int, SessionQuestion>  $items
     * @return array{filled: int, total: int, rows: array<string, int>}
     */
    public static function causes(Collection $items): array
    {
        $wrong = $items->filter(fn ($i) => $i->score < config('cpns.max_points_per_question'));
        $rows = collect(SessionQuestion::CAUSES)->mapWithKeys(fn ($label, $key) => [$label => $wrong->where('cause', $key)->count()])->filter();

        return ['filled' => $rows->sum(), 'total' => $wrong->count(), 'rows' => $rows->all()];
    }

    /**
     * @param  Collection<int, SessionQuestion>  $items
     * @return array<string, int|float|bool>
     */
    public static function stats(Collection $items): array
    {
        $max = $items->count() * config('cpns.max_points_per_question');
        $score = (int) $items->sum('score');
        $scored = $items->filter(fn ($i) => $i->answer !== null);
        $exact = $scored->filter(fn ($i) => $i->snapshot['subject'] !== 'TKP');
        $right = $exact->filter(fn ($i) => $i->score === config('cpns.max_points_per_question'))->count();
        $seconds = $items->sum('milliseconds') / 1000;

        return [
            'count' => $items->count(), 'score' => $score, 'max' => $max,
            'percent' => $max ? round($score / $max * 100, 1) : 0,
            'right' => $right, 'wrong' => $exact->count() - $right, 'empty' => $items->count() - $scored->count(),
            'tkp_scored' => $scored->count() - $exact->count(),
            'seconds' => (int) round($seconds), 'average_seconds' => $items->count() ? (int) round($seconds / $items->count()) : 0,
            'few' => $items->count() < self::FEW,
        ];
    }

    /** 3725 → "1 jam 2 menit 5 detik" */
    public static function duration(int $seconds): string
    {
        $parts = [[intdiv($seconds, 3600), 'jam'], [intdiv($seconds % 3600, 60), 'menit'], [$seconds % 60, 'detik']];

        return collect($parts)->filter(fn ($p) => $p[0] > 0)->map(fn ($p) => "{$p[0]} {$p[1]}")->implode(' ') ?: '0 detik';
    }

    /** Persen dengan koma, seperti di layar. */
    public static function percent(float $value): string
    {
        return str_replace('.', ',', (string) round($value, 1)).'%';
    }

    public static function verdict(SessionQuestion $item): string
    {
        return match (true) {
            $item->answer === null => 'Kosong',
            $item->snapshot['subject'] === 'TKP' => "Skor {$item->score}",
            $item->score === config('cpns.max_points_per_question') => 'Benar',
            default => 'Salah',
        };
    }
}
