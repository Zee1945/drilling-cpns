<?php

namespace Database\Seeders;

use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Database\Seeder;

/** Aman dijalankan berulang: data lama diperbarui, bukan digandakan. */
class KisiKisiSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;

        foreach (config('cpns.subjects') as $code => $data) {
            $subject = Subject::updateOrCreate(['code' => $code], [
                'name' => $data['name'],
                'question_count' => $data['question_count'],
                'min_score' => $data['min_score'],
                'target_seconds' => $data['target_seconds'],
                'position' => ++$order,
            ]);
            $position = 0;

            foreach ($data['topics'] as $group => $topics) {
                foreach ($topics as $slug => $name) {
                    Topic::updateOrCreate(['slug' => $slug], [
                        'subject_id' => $subject->id, 'group' => $group ?: null, 'name' => $name, 'position' => ++$position,
                    ]);
                }
            }
        }
    }
}
