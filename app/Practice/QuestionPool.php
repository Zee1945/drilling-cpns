<?php

namespace App\Practice;

use App\Models\Question;
use App\Models\Topic;
use App\Models\User;
use App\Reports\Progress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Soal aktif yang cocok dengan pilihan pengguna. */
class QuestionPool
{
    public const SOURCES = ['acak', 'baru', 'masih', 'salah', 'tanda'];

    /** Sumber yang mengikuti tanggal soal. Soal salah dan ditandai tetap bisa dilatih. */
    private const DATED = ['acak', 'baru'];

    /**
     * @param  list<int>  $topicIds
     * @return Builder<Question>
     */
    public static function query(User $user, array $topicIds, string $source, string $difficulty): Builder
    {
        return Question::query()->where('is_active', true)->whereIn('topic_id', $topicIds)
            ->when(in_array($source, self::DATED, true), fn ($q) => $q->inDate())
            ->when($difficulty !== 'campur', fn ($q) => $q->where('difficulty', $difficulty))
            ->when($source === 'baru', fn ($q) => $q->whereNotIn('id', self::worked($user)))
            ->when($source === 'masih', fn ($q) => $q->whereIn('id', Progress::mistakes($user)->where('l.score', '<', config('cpns.max_points_per_question'))->select('l.question_id')))
            ->when($source === 'salah', fn ($q) => $q->whereIn('id', self::worked($user)->where('i.score', '<', config('cpns.max_points_per_question'))))
            ->when($source === 'tanda', fn ($q) => $q->whereIn('id', DB::table('bookmarks')->where('user_id', $user->id)->select('question_id')));
    }

    /**
     * Jumlah soal per sumber, sub-materi, dan kesulitan, untuk ditampilkan sebelum mulai.
     *
     * @param  Collection<int, Topic>  $topics
     * @return array<string, array<string, array<string, int>>>
     */
    public static function counts(User $user, Collection $topics): array
    {
        $slugs = $topics->pluck('slug', 'id');
        $counts = [];
        foreach (self::SOURCES as $source) {
            $rows = self::query($user, $slugs->keys()->all(), $source, 'campur')
                ->selectRaw('topic_id, difficulty, count(*) as n')->groupBy('topic_id', 'difficulty')->toBase()->get();
            foreach ($rows as $row) {
                $counts[$source][$slugs[$row->topic_id]][$row->difficulty] = (int) $row->n;
            }
        }

        return $counts;
    }

    /** Soal dari latihan yang sudah dikumpulkan. Latihan yang dibatalkan tidak dihitung. */
    private static function worked(User $user): \Illuminate\Database\Query\Builder
    {
        return DB::table('session_questions as i')->join('practice_sessions as s', 's.id', '=', 'i.practice_session_id')
            ->where('s.user_id', $user->id)->where('s.status', 'done')->select('i.question_id');
    }
}
