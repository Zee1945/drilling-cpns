<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'checksum', 'question_count', 'ran_at'])]
class QuestionSeedBatch extends Model
{
    public $timestamps = false;
}
