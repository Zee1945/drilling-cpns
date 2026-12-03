<?php

namespace App\Http\Controllers;

use App\Models\QuestionReport;
use App\Models\SessionQuestion;
use App\Models\Subject;
use App\Practice\QuestionPool;
use App\Practice\Review;
use App\Reports\Progress;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Bank soal salah: soal yang pernah dijawab salah, kosong, atau TKP dengan skor di bawah 5. */
class MistakeController extends Controller
{
    public function index(Request $request): Response
    {
        $f = $request->validate([
            'tes' => ['nullable', Rule::exists('subjects', 'code')], 'topik' => ['nullable', 'string', 'max:60'], 'status' => ['nullable', Rule::in(['masih', 'semua'])],
        ]);
        $user = $request->user();
        $subjects = Subject::with('topics')->orderBy('position')->get();
        $subject = $subjects->firstWhere('code', $f['tes'] ?? '') ?? $subjects->first();
        $topics = $subject->topics->when($f['topik'] ?? null, fn ($all, $slug) => $all->where('slug', $slug));
        $full = config('cpns.max_points_per_question');

        $page = Progress::mistakes($user)->whereIn('l.topic_id', $topics->pluck('id'))
            ->when(($f['status'] ?? 'masih') === 'masih', fn ($q) => $q->where('l.score', '<', $full))
            ->orderBy('l.topic_id')->orderByDesc('l.started_at')->orderBy('l.id')->paginate(20)->withQueryString();
        $items = SessionQuestion::findMany(collect($page->items())->pluck('id'))->keyBy('id');

        $reported = QuestionReport::openFor($user, $items->pluck('question_id'));

        return Inertia::render('Mistakes', [
            'review' => Review::status($user),
            'filters' => ['tes' => $subject->code, 'topik' => $topics->count() === 1 ? $topics->first()->slug : '', 'status' => $f['status'] ?? 'masih'],
            'subjects' => $subjects->map(fn (Subject $s) => [
                'code' => $s->code, 'topics' => $s->topics->map->only(['slug', 'name']),
                'count' => Progress::mistakes($user)->whereIn('l.topic_id', $s->topics->pluck('id'))->where('l.score', '<', $full)->count(),
            ]),
            // Soal yang dinonaktifkan tetap terlihat, tetapi tidak bisa dilatih.
            'trainable' => QuestionPool::query($user, $topics->pluck('id')->all(), ($f['status'] ?? 'masih') === 'masih' ? 'masih' : 'salah', 'campur')->count(),
            'mistakes' => $page->through(fn ($row) => $items[$row->id]->publicPart() + [
                'score' => (int) $row->score, 'session_id' => $items[$row->id]->practice_session_id, 'cause' => $items[$row->id]->cause, 'reported' => $reported->contains($row->question_id),
                'wrong_count' => (int) $row->wrong_count, 'result' => $items[$row->id]->answerPart(),
            ]),
        ]);
    }
}
