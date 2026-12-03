<?php

namespace App\Practice;

use App\Models\Question;
use App\Models\Subject;
use Illuminate\Support\Collection;

/** Simulasi 110 soal. Pembagian per sub-materi tidak diatur kisi-kisi, jadi admin boleh mengubahnya. */
class Simulation
{
    /** @return array<int, int> jumlah soal per id sub-materi */
    public static function plan(Subject $subject): array
    {
        $topics = $subject->topics;
        if ($topics->every(fn ($t) => $t->simulation_count !== null) && $topics->sum('simulation_count') === $subject->question_count) {
            return $topics->pluck('simulation_count', 'id')->all();
        }
        $base = intdiv($subject->question_count, $topics->count());
        $extra = $subject->question_count % $topics->count();

        return $topics->values()->mapWithKeys(fn ($t, $i) => [$t->id => $base + ($i < $extra ? 1 : 0)])->all();
    }

    /** @return array{ready: bool, subjects: list<array{code: string, need: int, have: int}>, short: list<string>} */
    public static function status(): array
    {
        $have = Question::where('is_active', true)->inDate()->selectRaw('topic_id, count(*) as n')->groupBy('topic_id')->pluck('n', 'topic_id');
        $subjects = [];
        $short = [];
        foreach (Subject::with('topics')->orderBy('position')->get() as $s) {
            $total = $s->topics->sum(fn ($t) => $have[$t->id] ?? 0);
            $subjects[] = ['code' => $s->code, 'need' => $s->question_count, 'have' => $total];
            foreach (self::plan($s) as $id => $n) {
                if (($have[$id] ?? 0) < $n) {
                    $short[] = $s->topics->firstWhere('id', $id)->name;
                }
            }
        }

        return ['ready' => collect($subjects)->every(fn ($s) => $s['have'] >= $s['need']), 'subjects' => $subjects, 'short' => $short];
    }

    /**
     * Pilih soal. Jika satu sub-materi kurang, sisanya diambil dari sub-materi lain di tes yang sama.
     *
     * @return Collection<int, int>|null null jika soal belum cukup
     */
    public static function pick(): ?Collection
    {
        $all = collect();
        foreach (Subject::with('topics')->orderBy('position')->get() as $s) {
            $ids = Question::where('is_active', true)->inDate()->whereIn('topic_id', $s->topics->pluck('id'))->get(['id', 'topic_id'])->shuffle();
            $chosen = collect(self::plan($s))->flatMap(fn ($n, $topicId) => $ids->where('topic_id', $topicId)->take($n)->pluck('id'));
            $chosen = $chosen->concat($ids->pluck('id')->diff($chosen)->take($s->question_count - $chosen->count()));
            if ($chosen->count() < $s->question_count) {
                return null;
            }
            $all = $all->concat($chosen->shuffle());
        }

        return $all->values();
    }
}
