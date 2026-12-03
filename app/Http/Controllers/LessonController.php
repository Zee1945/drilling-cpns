<?php

namespace App\Http\Controllers;

use App\Models\Lesson;
use App\Models\Question;
use App\Models\SessionQuestion;
use App\Models\Subject;
use App\Models\Topic;
use App\Reports\Progress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LessonController extends Controller
{
    public function index(Request $request): Response
    {
        $current = Progress::current($request->user());
        $lessons = Lesson::all()->keyBy('topic_id');

        return Inertia::render('Lessons/Index', [
            'subjects' => Subject::with('topics')->orderBy('position')->get()->map(fn (Subject $s) => [
                'code' => $s->code, 'name' => $s->name,
                'topics' => $s->topics->map(fn (Topic $t) => [
                    'slug' => $t->slug, 'name' => $t->name, 'group' => $t->group, 'summary' => $lessons[$t->id]->summary ?? 'Materi belum diisi.',
                    'keywords' => $lessons[$t->id]->keywords ?? [], 'current' => $current[$t->id] ?? Progress::figure(0, 0),
                ]),
            ]),
        ]);
    }

    public function show(Request $request, Topic $topic): Response
    {
        $lesson = Lesson::where('topic_id', $topic->id)->first();
        $siblings = $topic->subject->topics;
        $at = $siblings->search(fn ($t) => $t->id === $topic->id);
        $example = Lesson::exampleFor($topic, $lesson);
        $link = fn (?Topic $t) => $t?->only(['slug', 'name']);

        return Inertia::render('Lessons/Show', [
            'subject' => $topic->subject->only(['code', 'name']),
            'topic' => $topic->only(['slug', 'name', 'group']),
            'number' => $at + 1, 'total' => $siblings->count(),
            'previous' => $link($siblings[$at - 1] ?? null), 'next' => $link($siblings[$at + 1] ?? null),
            'lesson' => $lesson?->only(['summary', 'points', 'steps', 'keywords', 'trap', 'trick']),
            // Contoh soal dikirim tanpa kunci dan pembahasan.
            'example' => $example ? ['id' => $example->id] + $this->item($example)->publicPart() : null,
            'current' => Progress::current($request->user())[$topic->id] ?? Progress::figure(0, 0),
        ]);
    }

    /** Periksa jawaban contoh. Tidak dicatat di riwayat atau dashboard. */
    public function check(Request $request, Topic $topic): JsonResponse
    {
        $data = $request->validate(['answer' => ['required', Rule::in(Question::LABELS)], 'id' => ['required', 'integer']]);
        $example = Lesson::exampleFor($topic, Lesson::where('topic_id', $topic->id)->first());
        // Contoh bisa saja diganti admin saat halaman masih terbuka.
        abort_unless($example?->id === (int) $data['id'], 409);

        return response()->json($this->item($example)->answerPart());
    }

    private function item(Question $question): SessionQuestion
    {
        return new SessionQuestion(['question_id' => $question->id, 'topic_id' => $question->topic_id, 'position' => 1, 'snapshot' => SessionQuestion::snapshotOf($question)]);
    }
}
