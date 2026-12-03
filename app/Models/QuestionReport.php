<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/** Laporan pengguna tentang soal yang bermasalah. */
#[Fillable(['user_id', 'question_id', 'reason', 'note', 'handled_at'])]
class QuestionReport extends Model
{
    public const REASONS = ['kunci' => 'Kunci salah', 'soal' => 'Soal tidak jelas', 'gambar' => 'Gambar bermasalah', 'pembahasan' => 'Pembahasan salah', 'lain' => 'Lainnya'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Question, $this> */
    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Soal yang laporannya dari pengguna ini belum ditangani.
     *
     * @param  Collection<int, int>  $questionIds
     * @return Collection<int, int>
     */
    public static function openFor(User $user, Collection $questionIds): Collection
    {
        return self::where('user_id', $user->id)->whereNull('handled_at')->whereIn('question_id', $questionIds)->pluck('question_id');
    }
}
