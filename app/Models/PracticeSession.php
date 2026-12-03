<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Fillable(['user_id', 'kind', 'settings', 'status', 'started_at', 'deadline_at', 'finished_at', 'score', 'max_score', 'source_session_id'])]
class PracticeSession extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s.v';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['settings' => 'array', 'started_at' => 'datetime', 'deadline_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    /** @return HasMany<SessionQuestion, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(SessionQuestion::class)->orderBy('position');
    }

    /** Tetap benar walau latihan asalnya sudah dihapus. */
    public function isRepeat(): bool
    {
        return (bool) ($this->settings['repeat'] ?? false);
    }

    public function isExpired(): bool
    {
        return $this->deadline_at !== null && now()->gte($this->deadline_at);
    }

    /**
     * Jalankan perubahan selama latihan masih berjalan. Baris latihan dikunci, jadi dua permintaan tidak bertabrakan.
     * Jika waktu habis, latihan langsung dikumpulkan. Mengembalikan false bila latihan sudah tidak berjalan.
     */
    public function whileActive(?Closure $change = null): bool
    {
        return DB::transaction(function () use ($change) {
            $fresh = self::lockForUpdate()->findOrFail($this->id);
            if ($fresh->status === 'active' && $fresh->isExpired()) {
                $fresh->finish($fresh->deadline_at);
            }
            $active = $fresh->status === 'active';
            if ($active && $change) {
                $change($fresh);
            }
            $this->setRawAttributes($fresh->getAttributes(), true)->unsetRelations();

            return $active;
        });
    }

    /** Hitung skor satu kali. Panggil hanya dari dalam whileActive(). */
    public function finish(?Carbon $at = null): void
    {
        $total = 0;
        foreach ($this->items()->get() as $item) {
            $item->forceFill(['score' => $item->scoreForAnswer()])->save();
            $total += $item->score;
        }
        $this->update(['status' => 'done', 'finished_at' => $at ?? now(), 'score' => $total]);
    }

    /** Kumpulkan latihan milik pengguna yang waktunya habis, termasuk jika browser sudah ditutup. */
    public static function closeExpired(User $user): void
    {
        self::where('user_id', $user->id)->where('status', 'active')->where('deadline_at', '<=', now()->format('Y-m-d H:i:s.v'))
            ->get()->each(fn (self $session) => $session->whileActive());
    }

    /**
     * Latihan yang belum selesai, untuk tombol Lanjutkan.
     *
     * @return list<array<string, mixed>>
     */
    public static function unfinished(User $user): array
    {
        self::closeExpired($user);

        return self::where('user_id', $user->id)->where('status', 'active')->latest('id')
            ->withCount(['items', 'items as answered_count' => fn ($q) => $q->whereNotNull('answer')])->get()
            ->map(fn (self $s) => [
                'id' => $s->id, 'title' => $s->settings['title'], 'total' => $s->items_count, 'answered' => $s->answered_count,
                'seconds_left' => $s->deadline_at ? max(0, (int) now()->diffInSeconds($s->deadline_at)) : null,
            ])->values()->all();
    }
}
