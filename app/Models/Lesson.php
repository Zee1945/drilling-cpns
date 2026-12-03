<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['topic_id', 'summary', 'points', 'steps', 'keywords', 'trap', 'trick', 'example_question_id'])]
class Lesson extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['points' => 'array', 'steps' => 'array', 'keywords' => 'array'];
    }

    /** @return BelongsTo<Topic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** Contoh soal pilihan admin, atau soal aktif pertama di sub-materi ini. */
    public static function exampleFor(Topic $topic, ?self $lesson): ?Question
    {
        $active = Question::with('topic.subject', 'options', 'media')->where('topic_id', $topic->id)->where('is_active', true);

        return ($lesson?->example_question_id ? (clone $active)->find($lesson->example_question_id) : null) ?? $active->orderBy('id')->first();
    }
}
