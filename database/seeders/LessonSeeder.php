<?php

namespace Database\Seeders;

use App\Models\Lesson;
use App\Models\Topic;
use Illuminate\Database\Seeder;

/** Isi materi awal. Materi yang sudah ada tidak ditimpa, supaya perubahan admin aman. */
class LessonSeeder extends Seeder
{
    public function run(): void
    {
        $topics = Topic::pluck('id', 'slug');
        foreach (json_decode(file_get_contents(database_path('materi/materi.json')), true, flags: JSON_THROW_ON_ERROR) as $slug => $lesson) {
            Lesson::firstOrCreate(['topic_id' => $topics[$slug]], $lesson);
        }
    }
}
