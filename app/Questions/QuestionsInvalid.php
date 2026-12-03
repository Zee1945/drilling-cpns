<?php

namespace App\Questions;

use RuntimeException;

class QuestionsInvalid extends RuntimeException
{
    /** @param  array<int, array<string, string>>  $errors */
    public function __construct(public readonly array $errors)
    {
        parent::__construct(collect($errors)->map(fn ($e, $i) => 'Soal ke-'.($i + 1).': '.implode(' ', $e))->implode("\n"));
    }
}
