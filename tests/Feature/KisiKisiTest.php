<?php

use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Database\Seeders\KisiKisiSeeder;
use Inertia\Testing\AssertableInertia;

test('data kisi-kisi sesuai aturan dan tidak menggandakan data', function () {
    $this->seed(KisiKisiSeeder::class);
    $this->seed(KisiKisiSeeder::class);

    expect(Subject::count())->toBe(3)
        ->and(Topic::count())->toBe(21)
        ->and(Subject::sum('question_count'))->toEqual(110)
        ->and(Subject::pluck('min_score', 'code')->all())->toBe(['TWK' => 65, 'TIU' => 80, 'TKP' => 166])
        ->and(Subject::all()->mapWithKeys(fn ($s) => [$s->code => $s->maxScore()])->all())->toBe(['TWK' => 150, 'TIU' => 175, 'TKP' => 225])
        ->and(Subject::withCount('topics')->pluck('topics_count', 'code')->all())->toBe(['TWK' => 5, 'TIU' => 10, 'TKP' => 6]);
});

test('halaman latihan menampilkan semua tes dan sub-materi', function () {
    $this->withoutVite()->seed(KisiKisiSeeder::class);
    $this->actingAs(User::factory()->create())->get('/latihan')
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Practice/Start')->has('subjects', 3)->has('subjects.1.topics', 10)->where('examSeconds', 6000)->where('examQuestions', 110));
});
