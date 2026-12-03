<?php

namespace App\Reports;

use App\Models\PracticeSession;
use App\Models\SessionQuestion;
use Illuminate\Support\Collection;

/** Gabungan beberapa latihan, supaya trennya terlihat. */
class CombinedReport
{
    public const MAX_SESSIONS = 30;

    public const MAX_MISTAKES = 100;

    /**
     * @param  Collection<int, PracticeSession>  $sessions  latihan selesai, dari yang lama, sudah memuat items
     * @return array<string, mixed>
     */
    public static function make(Collection $sessions, int $skipped = 0): array
    {
        $items = $sessions->flatMap->items;
        $mistakes = $items->filter(fn (SessionQuestion $i) => $i->score < config('cpns.max_points_per_question'))
            ->groupBy('question_id')->map(fn (Collection $group) => ['item' => $group->last(), 'wrong' => $group->count()])
            ->sortByDesc(fn ($m) => $m['item']->id);

        return [
            'skipped' => $skipped,
            'total' => SessionReport::stats($items),
            'sessions' => $sessions->map(fn (PracticeSession $s) => [
                'date' => $s->started_at->copy()->setTimezone(Progress::ZONE)->locale('id')->translatedFormat('j M Y, H.i'),
                'title' => $s->settings['title'], 'repeat' => $s->isRepeat(), ...SessionReport::stats($s->items),
            ])->values()->all(),
            'topics' => SessionReport::topics($items),
            'causes' => SessionReport::causes($items),
            'mistake_count' => $mistakes->count(),
            'mistakes' => $mistakes->take(self::MAX_MISTAKES)->values()->all(),
        ];
    }
}
