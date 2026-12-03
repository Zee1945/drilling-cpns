<?php

namespace App\Practice;

use App\Models\Subject;

class TimeLimit
{
    /** Rata-rata ujian: jumlah soal × 100 menit ÷ 110, dibulatkan ke atas. */
    public static function official(int $questions): int
    {
        $total = array_sum(array_column(config('cpns.subjects'), 'question_count'));

        return intdiv($questions * config('cpns.exam_minutes') * 60 + $total - 1, $total);
    }

    public static function strategy(Subject $subject, int $questions): int
    {
        return $questions * $subject->target_seconds;
    }
}
