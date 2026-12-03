<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Subject;
use App\Questions\QuestionDraft;
use App\Questions\QuestionImporter;
use App\Questions\QuestionsInvalid;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class QuestionController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'cari' => 'nullable|string|max:100', 'topik' => 'nullable|string|max:100',
            'kesulitan' => 'nullable|string|max:10', 'status' => 'nullable|in:aktif,nonaktif',
        ]);

        $questions = Question::with('topic.subject')
            ->when($filters['topik'] ?? null, fn ($q, $slug) => $q->whereRelation('topic', 'slug', $slug))
            ->when($filters['kesulitan'] ?? null, fn ($q, $level) => $q->where('difficulty', $level))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('is_active', $status === 'aktif'))
            ->when($filters['cari'] ?? null, function ($q, $text) {
                $like = '%'.addcslashes($text, '%_\\').'%';
                $q->where(fn ($q) => $q->where('code', 'like', $like)->orWhere('body', 'like', $like));
            })
            ->latest('id')->paginate(20)->withQueryString()
            ->through(fn (Question $q) => [
                'id' => $q->id, 'code' => $q->code, 'body' => $q->body, 'difficulty' => $q->difficulty, 'is_active' => $q->is_active,
                'topic' => $q->topic->name, 'subject' => $q->topic->subject->code,
            ]);

        return Inertia::render('Admin/Questions', ['questions' => $questions, 'filters' => (object) $filters, 'subjects' => $this->subjects()]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/QuestionForm', ['subjects' => $this->subjects(), 'question' => null]);
    }

    public function edit(Question $question): Response
    {
        $question->load('topic.subject', 'options', 'media');

        return Inertia::render('Admin/QuestionForm', [
            'subjects' => $this->subjects(),
            'question' => [
                'id' => $question->id, 'code' => $question->code, 'topic' => $question->topic->slug, 'difficulty' => $question->difficulty,
                'body' => $question->body, 'explanation' => $question->explanation, 'source' => $question->source ?? '',
                'options' => $question->options->mapWithKeys(fn ($o) => [$o->label => ['body' => $o->body ?? '', 'score' => $o->score]]),
                'images' => (object) $question->media->mapWithKeys(fn ($m) => [$m->slot => ['url' => $m->url(), 'description' => $m->description]])->all(),
            ],
        ]);
    }

    public function store(Request $request, QuestionImporter $importer): RedirectResponse
    {
        $question = $this->saveFrom($request, $importer);

        return redirect()->route('admin.questions.index')->with('notice', ['text' => "Soal {$question->code} disimpan."]);
    }

    public function update(Request $request, Question $question, QuestionImporter $importer): RedirectResponse
    {
        $this->saveFrom($request, $importer, $question);

        return redirect()->route('admin.questions.index')->with('notice', ['text' => "Soal {$question->code} diperbarui."]);
    }

    public function toggle(Question $question): RedirectResponse
    {
        $question->update(['is_active' => ! $question->is_active]);

        return back()->with('notice', ['text' => "Soal {$question->code} ".($question->is_active ? 'diaktifkan.' : 'dinonaktifkan.')]);
    }

    private function saveFrom(Request $request, QuestionImporter $importer, ?Question $editing = null): Question
    {
        // Hanya bentuk datanya. Aturan isi soal ada di QuestionImporter.
        $request->validate([
            'options' => 'required|array', 'options.*' => 'array', 'options.*.body' => 'nullable|string', 'options.*.score' => 'nullable|integer',
            'images' => 'nullable|array', 'images.*' => 'array', 'images.*.file' => 'nullable|file', 'images.*.description' => 'nullable|string',
        ] + array_fill_keys(['code', 'topic', 'difficulty', 'body', 'key', 'explanation', 'source'], 'nullable|string'));

        $text = fn (string $field) => trim((string) $request->input($field));
        $options = $images = [];
        foreach (Question::LABELS as $l) {
            $score = $request->input("options.$l.score");
            $options[$l] = ['body' => $text("options.$l.body"), 'score' => is_numeric($score) ? (int) $score : null];
        }
        foreach (Question::SLOTS as $slot) {
            if ($request->has("images.$slot") || $request->hasFile("images.$slot.file")) {
                $images[$slot] = ['file' => $request->file("images.$slot.file")?->getRealPath(), 'description' => $text("images.$slot.description")];
            }
        }

        $draft = new QuestionDraft($text('code'), $text('topic'), $text('difficulty'), $text('body'), $options,
            strtolower($text('key')), $text('explanation'), $text('source'), $images);

        try {
            return $importer->save([$draft], $editing)[0];
        } catch (QuestionsInvalid $e) {
            throw ValidationException::withMessages($e->errors[0]);
        }
    }

    private function subjects(): mixed
    {
        return Subject::with('topics')->orderBy('position')->get()->map(fn (Subject $s) => [
            'code' => $s->code, 'name' => $s->name, 'topics' => $s->topics->map->only(['slug', 'name']),
        ]);
    }
}
