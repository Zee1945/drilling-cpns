<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'filename', 'path', 'row_count', 'status', 'message'])]
class ImportLog extends Model {}
