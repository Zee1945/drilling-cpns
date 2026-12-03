<?php

namespace App\Practice;

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\SessionQuestion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SessionStarter
{
    /**
     * Salin soal lalu mulai waktu. Urutan soal mengikuti urutan $questionIds.
     *
     * @param  Collection<int, int>  $questionIds
     * @param  array<string, mixed>  $settings
     */
    public static function start(User $user, Collection $questionIds, array $settings, ?int $limitSeconds, string $kind = 'latihan', ?int $sourceId = null): PracticeSession
    {
        return DB::transaction(function () use ($user, $questionIds, $settings, $limitSeconds, $kind, $sourceId) {
            $questions = Question::with('topic.subject', 'options', 'media')->findMany($questionIds)->keyBy('id');
            $session = PracticeSession::create([
                'user_id' => $user->id, 'kind' => $kind, 'settings' => ['limit_seconds' => $limitSeconds] + $settings, 'status' => 'active',
                'started_at' => now(), 'max_score' => $questions->count() * config('cpns.max_points_per_question'), 'source_session_id' => $sourceId,
            ]);
            foreach ($questionIds->values() as $i => $id) {
                $session->items()->create([
                    'question_id' => $id, 'topic_id' => $questions[$id]->topic_id, 'position' => $i + 1,
                    'snapshot' => SessionQuestion::snapshotOf($questions[$id]),
                ]);
            }
            // Waktu mulai dihitung setelah semua soal selesai disalin.
            $now = now();
            $session->update(['started_at' => $now, 'deadline_at' => $limitSeconds ? $now->copy()->addSeconds($limitSeconds) : null]);

            return $session;
        });
    }
}
