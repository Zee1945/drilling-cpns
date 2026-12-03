<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Gambar soal. File tidak pernah ditimpa, supaya laporan lama tetap utuh. */
#[Fillable(['question_id', 'slot', 'path', 'description'])]
class Media extends Model
{
    public $timestamps = false;

    protected $table = 'media';

    public function url(): string
    {
        return '/gambar/'.basename($this->path);
    }
}
