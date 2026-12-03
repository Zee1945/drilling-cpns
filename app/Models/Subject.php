<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'question_count', 'min_score', 'target_seconds', 'position'])]
class Subject extends Model
{
    /** @return HasMany<Topic, $this> */
    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('position');
    }

    public function maxScore(): int
    {
        return $this->question_count * config('cpns.max_points_per_question');
    }
}
