<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Salinan satu soal di dalam latihan. Mengedit soal asli tidak mengubahnya. */
#[Fillable(['practice_session_id', 'question_id', 'topic_id', 'position', 'snapshot'])]
class SessionQuestion extends Model
{
    public const CAUSES = ['konsep' => 'Belum paham konsep', 'teliti' => 'Kurang teliti', 'waktu' => 'Kurang waktu', 'menebak' => 'Menebak'];

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'is_flagged' => 'boolean', 'is_locked' => 'boolean'];
    }

    /** @return BelongsTo<Topic, $this> */
    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    /** @return array<string, mixed> */
    public static function snapshotOf(Question $question): array
    {
        return [
            'code' => $question->code,
            'subject' => $question->topic->subject->code,
            'topic' => $question->topic->name,
            'target_seconds' => $question->topic->subject->target_seconds,
            'difficulty' => $question->difficulty,
            'body' => $question->body,
            'explanation' => $question->explanation,
            'source' => $question->source,
            'options' => $question->options->map->only(['label', 'body', 'score'])->values()->all(),
            'images' => $question->media->mapWithKeys(fn (Media $m) => [$m->slot => ['url' => $m->url(), 'description' => $m->description]])->all(),
        ];
    }

    public function scoreForAnswer(): int
    {
        return (int) (collect($this->snapshot['options'])->firstWhere('label', $this->answer)['score'] ?? 0);
    }

    /**
     * Isi yang boleh dilihat sebelum jawaban diperiksa: tanpa kunci, skor, dan pembahasan.
     *
     * @return array<string, mixed>
     */
    public function publicPart(): array
    {
        $s = $this->snapshot;

        return [
            'position' => $this->position,
            'question_id' => $this->question_id,
            'subject' => $s['subject'], 'topic' => $s['topic'], 'target_seconds' => $s['target_seconds'],
            'body' => $s['body'],
            'image' => $s['images']['soal'] ?? null,
            'options' => array_map(fn ($o) => ['label' => $o['label'], 'body' => $o['body'], 'image' => $s['images'][$o['label']] ?? null], $s['options']),
            'answer' => $this->answer, 'flagged' => $this->is_flagged, 'locked' => $this->is_locked,
            'ms' => $this->milliseconds, 'at' => $this->changed_at,
        ];
    }

    /**
     * Kunci dan pembahasan. Hanya dikirim setelah jawaban terkunci atau latihan selesai.
     *
     * @return array<string, mixed>
     */
    public function answerPart(): array
    {
        return [
            'scores' => array_column($this->snapshot['options'], 'score', 'label'),
            'explanation' => $this->snapshot['explanation'],
            'explanation_image' => $this->snapshot['images']['pembahasan'] ?? null,
        ];
    }
}
