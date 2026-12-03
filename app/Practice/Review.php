<?php

namespace App\Practice;

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\User;
use App\Reports\Progress;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Pengulangan berkala. Soal yang salah muncul lagi setelah 1, 3, 7, lalu 14 hari.
 * Salah lagi = mulai dari 1 hari. Benar sebelum jadwalnya tidak mengubah jadwal.
 */
class Review
{
    public const GAPS = [1, 3, 7, 14];

    public const SOURCE = 'jadwal';

    public const PER_SESSION = 20;

    /**
     * Jadwal dihitung dari riwayat, jadi ikut berubah saat riwayat dihapus.
     *
     * @return Collection<int, string> id soal => tanggal Jakarta, dari yang paling awal
     */
    public static function schedule(User $user): Collection
    {
        $full = (int) config('cpns.max_points_per_question');
        $rows = Progress::answers($user)->whereIn('i.question_id', Progress::answers($user)->where('i.score', '<', $full)->select('i.question_id'))
            ->orderBy('s.finished_at')->orderBy('s.id')->get(['i.question_id', 'i.score', 's.finished_at']);

        $plan = [];
        foreach ($rows as $row) {
            $id = (int) $row->question_id;
            $day = Carbon::parse($row->finished_at, 'UTC')->setTimezone(Progress::ZONE)->toDateString();
            if ($row->score < $full) {
                $plan[$id] = ['stage' => 0, 'due' => self::after($day, self::GAPS[0])];
            } elseif (isset($plan[$id]) && $day >= $plan[$id]['due']) {
                $stage = $plan[$id]['stage'] + 1;
                if ($stage < count(self::GAPS)) {
                    $plan[$id] = ['stage' => $stage, 'due' => self::after($day, self::GAPS[$stage])];
                } else {
                    unset($plan[$id]); // sudah benar di keempat jadwal
                }
            }
        }
        $active = Question::where('is_active', true)->whereIn('id', array_keys($plan))->pluck('id')->flip();

        return collect($plan)->filter(fn ($p, $id) => $active->has($id))->map(fn ($p) => $p['due'])->sort();
    }

    /** @return Collection<int, int> id soal yang waktunya sudah tiba */
    public static function due(User $user): Collection
    {
        return self::schedule($user)->filter(fn ($date) => $date <= self::today())->keys();
    }

    /** @return array{due: int, next: ?string, next_count: int, limit: int, active: bool} */
    public static function status(User $user): array
    {
        $plan = self::schedule($user);
        $later = $plan->filter(fn ($date) => $date > self::today());
        $next = $later->first();

        return [
            'due' => $plan->count() - $later->count(),
            'next' => $next ? Carbon::parse($next)->locale('id')->translatedFormat('j F Y') : null,
            'next_count' => $later->filter(fn ($date) => $date === $next)->count(),
            'limit' => self::PER_SESSION,
            'active' => self::unfinished($user) !== null,
        ];
    }

    public static function unfinished(User $user): ?PracticeSession
    {
        return PracticeSession::where('user_id', $user->id)->where('status', 'active')->where('settings->source', self::SOURCE)->whereNull('settings->repeat')->latest('id')->first();
    }

    private static function today(): string
    {
        return Carbon::now(Progress::ZONE)->toDateString();
    }

    private static function after(string $day, int $days): string
    {
        return Carbon::parse($day)->addDays($days)->toDateString();
    }
}
