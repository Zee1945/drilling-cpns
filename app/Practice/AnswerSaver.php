<?php

namespace App\Practice;

use App\Models\PracticeSession;

class AnswerSaver
{
    /**
     * Panggil dari dalam PracticeSession::whileActive().
     *
     * @param  list<array{position: int, answer: ?string, flagged: bool, ms: int, at: int}>  $changes
     */
    public static function save(PracticeSession $session, array $changes): void
    {
        $items = $session->items()->get()->keyBy('position');
        $now = now();
        $elapsed = max(0, (int) $session->started_at->diffInMilliseconds($now));

        foreach ($changes as $change) {
            $item = $items->get($change['position']);
            if (! $item || $item->is_locked) {
                continue;
            }
            // Waktu hanya bisa bertambah, dan jumlahnya tidak bisa melebihi lama latihan.
            $others = $items->sum('milliseconds') - $item->milliseconds;
            $item->milliseconds = max($item->milliseconds, min((int) $change['ms'], max(0, $elapsed - $others)));

            // Kiriman lama yang datang terlambat tidak boleh menimpa jawaban baru.
            $at = min((int) $change['at'], (int) $now->getTimestampMs());
            if ($at > $item->changed_at) {
                $item->answer = $change['answer'];
                $item->is_flagged = (bool) $change['flagged'];
                $item->changed_at = $at;
            }
            $item->save();
        }
    }
}
