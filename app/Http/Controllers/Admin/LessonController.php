<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LessonController extends Controller
{
    public function index(): Response
    {
        $filled = Lesson::pluck('updated_at', 'topic_id');

        return Inertia::render('Admin/Lessons', [
            'subjects' => Subject::with('topics')->orderBy('position')->get()->map(fn (Subject $s) => [
                'code' => $s->code, 'topics' => $s->topics->map(fn (Topic $t) => ['slug' => $t->slug, 'name' => $t->name, 'filled' => $filled->has($t->id)]),
            ]),
        ]);
    }

    public function edit(Topic $topic): Response
    {
        $lesson = Lesson::where('topic_id', $topic->id)->first();

        return Inertia::render('Admin/LessonForm', [
            'topic' => $topic->only(['slug', 'name']), 'subject' => $topic->subject->code,
            'lesson' => $lesson?->only(['summary', 'points', 'steps', 'keywords', 'trap', 'trick', 'example_question_id']),
            'questions' => Question::where('topic_id', $topic->id)->where('is_active', true)->orderBy('id')->get(['id', 'code', 'body'])
                ->map(fn ($q) => ['id' => $q->id, 'label' => $q->code.' · '.mb_strimwidth($q->body, 0, 80, '…')]),
        ]);
    }

    public function update(Request $request, Topic $topic): RedirectResponse
    {
        $lines = ['required', 'array', 'min:1', 'max:30'];
        $data = $request->validate([
            'summary' => ['required', 'string', 'max:5000'], 'trap' => ['nullable', 'string', 'max:5000'], 'trick' => ['required', 'string', 'max:5000'],
            'points' => $lines, 'points.*' => ['required', 'string', 'max:1000'],
            'steps' => $lines, 'steps.*' => ['required', 'string', 'max:1000'],
            'keywords' => $lines, 'keywords.*' => ['required', 'string', 'max:100'],
            'example_question_id' => ['nullable', 'integer', Rule::exists('questions', 'id')->where('topic_id', $topic->id)->where('is_active', true)],
        ], ['summary.required' => 'Penjelasan wajib diisi.', 'points.required' => 'Poin inti wajib diisi.', 'steps.required' => 'Langkah wajib diisi.', 'keywords.required' => 'Kata kunci wajib diisi.', 'trick.required' => 'Trik wajib diisi.']);
        Lesson::updateOrCreate(['topic_id' => $topic->id], $data);

        return redirect()->route('admin.lessons.index')->with('notice', ['text' => "Materi {$topic->name} disimpan."]);
    }
}
