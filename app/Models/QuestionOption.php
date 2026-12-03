<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['question_id', 'label', 'body', 'score'])]
class QuestionOption extends Model
{
    public $timestamps = false;
}
