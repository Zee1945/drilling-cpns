<?php

namespace App\Models;

use App\Practice\DateRule;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'topic_id', 'difficulty', 'body', 'explanation', 'source', 'is_active', 'question_date'])]
class Question extends Model
{
    public const DIFFICULTIES = ['mudah', 'sedang', 'sulit'];

    public const LABELS = ['a', 'b', 'c', 'd', 'e'];

    public const SLOTS = ['soal', 'a', 'b', 'c', 'd', 'e', 'pembahasan'];

    protected static function booted(): void
    {
        static::creating(function (Question $q) {
            $q->question_date ??= DateRule::today();
        });
    }

    /**
     * Soal yang tanggalnya sesuai pengaturan admin.
     *
     * @param  Builder<Question>  $query
     */
    public function scopeInDate(Builder $query): void
    {
        $query->where(function (Builder $any) {
            foreach (Subject::all() as $s) {
                [$from, $to] = DateRule::range($s);
                $any->orWhere(fn (Builder $q) => $q->whereIn('topic_id', Topic::select('id')->where('subject_id', $s->id))
                    ->when($from, fn ($q) => $q->where('question_date', '>=', $from))
                    ->when($to, fn ($q) => $q->where('question_date', '<=', $to)));
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** @return BelongsTo<Topic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** @return HasMany<QuestionOption, $this> */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('label');
    }

    /** @return HasMany<Media, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(Media::class);
    }
}
