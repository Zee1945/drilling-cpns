<?php

namespace App\Practice;

use App\Models\Subject;
use App\Reports\Progress;
use Illuminate\Support\Carbon;

/** Tanggal soal yang dipakai untuk latihan dan simulasi baru, diatur admin per TWK, TIU, dan TKP. */
class DateRule
{
    public const MODES = ['semua', 'bulan', 'sejak', 'rentang'];

    public const MONTHS = [1, 3, 6, 12];

    public static function today(): string
    {
        return Carbon::now(Progress::ZONE)->toDateString();
    }

    public static function monthsAgo(int $months): string
    {
        return Carbon::now(Progress::ZONE)->subMonthsNoOverflow($months)->toDateString();
    }

    /** @return array{?string, ?string} tanggal pertama dan terakhir; null berarti tidak dibatasi */
    public static function range(Subject $s): array
    {
        return match ($s->date_mode) {
            'bulan' => [self::monthsAgo((int) $s->date_months), null],
            'sejak' => [$s->date_from, null],
            'rentang' => [$s->date_from, $s->date_to],
            default => [null, null],
        };
    }

    public static function text(Subject $s): string
    {
        [$from, $to] = self::range($s);
        $show = fn (string $d) => Carbon::parse($d)->locale('id')->translatedFormat('j M Y');

        return $from === null ? 'Semua tanggal' : ($to === null ? 'Sejak '.$show($from) : $show($from).' – '.$show($to));
    }
}
