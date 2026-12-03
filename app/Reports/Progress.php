<?php

namespace App\Reports;

use App\Models\PracticeSession;
use App\Models\SessionQuestion;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Angka perkembangan satu pengguna. Hanya latihan yang sudah dikumpulkan yang dihitung. */
class Progress
{
    public const ZONE = 'Asia/Jakarta';

    /** Soal berbeda terbaru yang dipakai untuk pemahaman saat ini. */
    public const RECENT = 20;

    /** Semua jawaban dari latihan yang dikumpulkan. */
    public static function answers(User $user): Builder
    {
        return DB::table('session_questions as i')->join('practice_sessions as s', 's.id', '=', 'i.practice_session_id')
            ->where('s.user_id', $user->id)->where('s.status', 'done');
    }

    /**
     * Pemahaman saat ini per sub-materi: hanya jawaban pertama tiap soal, dari maksimal 20 soal berbeda terbaru.
     *
     * @return array<int, array{count: int, score: int, max: int, percent: float, few: bool}>
     */
    public static function current(User $user): array
    {
        $first = self::answers($user)->select('i.topic_id', 'i.score', 'i.position', 's.started_at', 's.id as session_id')
            ->selectRaw('row_number() over (partition by i.question_id order by s.started_at, s.id) as attempt');
        $recent = DB::query()->fromSub($first, 'f')->where('attempt', 1)->select('topic_id', 'score')
            ->selectRaw('row_number() over (partition by topic_id order by started_at desc, session_id desc, position desc) as place');
        $rows = DB::query()->fromSub($recent, 'r')->where('place', '<=', self::RECENT)
            ->selectRaw('topic_id, count(*) as n, sum(score) as total')->groupBy('topic_id')->get();

        return $rows->mapWithKeys(fn ($r) => [(int) $r->topic_id => self::figure((int) $r->n, (int) $r->total)])->all();
    }

    /** Dashboard. $days: 7, 30, atau 0 untuk semua. @return array<string, mixed> */
    public static function dashboard(User $user, int $days, string $subjectCode): array
    {
        $subjects = Subject::with('topics')->orderBy('position')->get()->when($subjectCode, fn ($all) => $all->where('code', $subjectCode))->values();
        $topicIds = $subjects->flatMap(fn (Subject $s) => $s->topics->pluck('id'))->all();
        $current = self::current($user);

        $period = fn () => self::answers($user)->whereIn('i.topic_id', $topicIds)
            ->when($days, fn ($q) => $q->where('s.finished_at', '>=', Carbon::now(self::ZONE)->startOfDay()->subDays($days - 1)->utc()->format('Y-m-d H:i:s')));
        $average = $period()->selectRaw('i.topic_id, count(*) as n, sum(i.score) as total, sum(i.milliseconds) as ms')->groupBy('i.topic_id')->get()->keyBy('topic_id');
        $sum = fn (Collection $ids) => $average->only($ids->all());

        $bySubject = $subjects->map(function (Subject $s) use ($current, $average, $sum) {
            $ids = $s->topics->pluck('id');
            $now = collect($current)->only($ids->all());
            $avg = $sum($ids);
            $n = (int) $avg->sum('n');

            return [
                'code' => $s->code, 'name' => $s->name, 'target_seconds' => $s->target_seconds,
                'current' => self::figure((int) $now->sum('count'), (int) $now->sum('score')),
                'average' => self::figure($n, (int) $avg->sum('total')),
                'average_seconds' => $n ? (int) round($avg->sum('ms') / $n / 1000) : null,
                'topics' => $s->topics->map(fn ($t) => [
                    'slug' => $t->slug, 'name' => $t->name, 'group' => $t->group,
                    'current' => $current[$t->id] ?? self::figure(0, 0),
                    'average' => self::figure((int) ($average[$t->id]->n ?? 0), (int) ($average[$t->id]->total ?? 0)),
                ])->values()->all(),
            ];
        })->all();

        return [
            'summary' => [
                'sessions' => $period()->distinct()->count('s.id'),
                'questions' => (int) $average->sum('n'),
                'seconds' => (int) round($average->sum('ms') / 1000),
                'streak' => self::streak($user),
            ],
            'subjects' => $bySubject,
            'weak' => self::weak($bySubject),
            'trend' => self::trend($period()),
            'causes' => self::causes($period()),
            'simulations' => self::simulations($user, $subjectCode),
            'has_data' => self::answers($user)->exists(),
        ];
    }

    /** Target harian dan hitung mundur. @return array{goal: ?int, done: int, days_left: ?int, exam_date: ?string} */
    public static function target(User $user): array
    {
        $today = Carbon::now(self::ZONE)->startOfDay();
        $exam = $user->exam_date ? Carbon::parse($user->exam_date->toDateString(), self::ZONE) : null;

        return [
            'goal' => $user->daily_target,
            'done' => self::answers($user)->whereNotNull('i.answer')->where('s.finished_at', '>=', $today->copy()->utc()->format('Y-m-d H:i:s'))->count(),
            'days_left' => $exam ? (int) $today->diffInDays($exam) : null,
            'exam_date' => $exam?->locale('id')->translatedFormat('j F Y'),
        ];
    }

    /** Penyebab salah pada periode ini. @return array{total: int, rows: list<array{label: string, count: int}>} */
    private static function causes(Builder $answers): array
    {
        $rows = $answers->where('i.score', '<', config('cpns.max_points_per_question'))->selectRaw('i.cause, count(*) as n')->groupBy('i.cause')->pluck('n', 'cause');

        return [
            'total' => (int) $rows->sum(),
            'rows' => collect(SessionQuestion::CAUSES)->map(fn ($label, $key) => ['label' => $label, 'count' => (int) ($rows[$key] ?? 0)])
                ->filter(fn ($row) => $row['count'] > 0)->sortByDesc('count')->values()->all(),
        ];
    }

    /** Jawaban terakhir tiap soal yang pernah salah. */
    public static function mistakes(User $user): Builder
    {
        $full = (int) config('cpns.max_points_per_question');
        $ranked = self::answers($user)->select('i.id', 'i.question_id', 'i.topic_id', 'i.score', 's.started_at')
            ->selectRaw('row_number() over (partition by i.question_id order by s.started_at desc, s.id desc) as place')
            ->selectRaw('sum(i.score < ?) over (partition by i.question_id) as wrong_count', [$full]);

        return DB::query()->fromSub($ranked, 'l')->where('l.place', 1)->where('l.wrong_count', '>', 0);
    }

    /** Jumlah hari latihan beruntun sampai hari ini, atau sampai kemarin jika hari ini belum latihan. */
    public static function streak(User $user): int
    {
        $days = PracticeSession::where('user_id', $user->id)->where('status', 'done')->pluck('finished_at')
            ->map(fn ($d) => $d->copy()->setTimezone(self::ZONE)->toDateString())->flip();
        $day = Carbon::now(self::ZONE);
        if (! $days->has($day->toDateString())) {
            $day->subDay();
        }
        for ($n = 0; $days->has($day->toDateString()); $n++) {
            $day->subDay();
        }

        return $n;
    }

    /** Tiga sub-materi terlemah. Yang datanya cukup didahulukan. */
    private static function weak(array $subjects): array
    {
        return collect($subjects)->flatMap(fn ($s) => array_map(fn ($t) => ['subject' => $s['code'], ...$t], $s['topics']))
            ->filter(fn ($t) => $t['current']['count'] > 0 && $t['current']['score'] < $t['current']['max'])
            ->sortBy([fn ($a, $b) => $a['current']['few'] <=> $b['current']['few'], fn ($a, $b) => $a['current']['percent'] <=> $b['current']['percent']])
            ->take(3)->values()->all();
    }

    /** Rata-rata per hari. Jika rentangnya lebih dari 60 hari, per minggu. */
    private static function trend(Builder $answers): array
    {
        $rows = $answers->selectRaw('date(date_add(s.finished_at, interval 7 hour)) as day, count(*) as n, sum(i.score) as total')->groupBy('day')->orderBy('day')->get();
        $weekly = $rows->isNotEmpty() && Carbon::parse($rows->first()->day)->diffInDays(Carbon::parse($rows->last()->day)) > 60;

        return [
            'weekly' => $weekly,
            'points' => $rows->groupBy(fn ($r) => $weekly ? Carbon::parse($r->day)->startOfWeek(Carbon::MONDAY)->toDateString() : $r->day)
                ->map(fn ($group, $day) => [
                    'label' => Carbon::parse($day)->locale('id')->translatedFormat('j M'),
                    ...self::figure((int) $group->sum('n'), (int) $group->sum('total')),
                ])->values()->all(),
        ];
    }

    private static function simulations(User $user, string $subjectCode): array
    {
        $sessions = PracticeSession::where('user_id', $user->id)->where('status', 'done')->where('kind', 'simulasi')->latest('finished_at')->limit(10)->get();
        $subjects = Subject::orderBy('position')->get();
        $scores = DB::table('session_questions as i')->join('topics as t', 't.id', '=', 'i.topic_id')->whereIn('i.practice_session_id', $sessions->pluck('id'))
            ->selectRaw('i.practice_session_id as session_id, t.subject_id, sum(i.score) as total')->groupBy('session_id', 't.subject_id')->get()->groupBy('session_id');

        return $sessions->map(function (PracticeSession $s) use ($subjects, $scores, $subjectCode) {
            $parts = $subjects->map(function (Subject $j) use ($s, $scores) {
                $score = (int) ($scores[$s->id]?->firstWhere('subject_id', $j->id)->total ?? 0);

                return ['code' => $j->code, 'score' => $score, 'min' => $j->min_score, 'max' => $j->maxScore(), 'passed' => $score >= $j->min_score];
            });

            return [
                'id' => $s->id, 'date' => $s->finished_at->copy()->setTimezone(self::ZONE)->locale('id')->translatedFormat('j F Y, H.i'), 'repeat' => $s->isRepeat(),
                'score' => $s->score, 'max' => $s->max_score, 'passed' => $parts->every('passed', true),
                'subjects' => $parts->when($subjectCode, fn ($all) => $all->where('code', $subjectCode))->values()->all(),
            ];
        })->all();
    }

    /** @return array{count: int, score: int, max: int, percent: float, few: bool} */
    public static function figure(int $count, int $score): array
    {
        $max = $count * config('cpns.max_points_per_question');

        return ['count' => $count, 'score' => $score, 'max' => $max, 'percent' => $max ? round($score / $max * 100, 1) : 0.0, 'few' => $count < SessionReport::FEW];
    }
}
