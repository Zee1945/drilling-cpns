<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\QuestionReport;
use App\Models\SessionQuestion;
use App\Models\Subject;
use App\Models\Topic;
use App\Practice\AnswerSaver;
use App\Practice\DateRule;
use App\Practice\QuestionPool;
use App\Practice\Review;
use App\Practice\SessionStarter;
use App\Practice\Simulation;
use App\Practice\TimeLimit;
use App\Reports\SessionReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PracticeController extends Controller
{
    private const MAX_QUESTIONS = 110;

    public function create(Request $request): Response
    {
        return Inertia::render('Practice/Start', [
            'unfinished' => PracticeSession::unfinished($request->user()),
            'subjects' => Subject::with('topics')->orderBy('position')->get()->map(fn (Subject $s) => [
                ...$s->only(['code', 'name', 'target_seconds']), 'dates' => DateRule::text($s), 'topics' => $s->topics->map->only(['slug', 'group', 'name']),
            ]),
            'counts' => (object) QuestionPool::counts($request->user(), Topic::all()),
            'simulation' => Simulation::status(),
            'review' => Review::status($request->user()),
            'examSeconds' => config('cpns.exam_minutes') * 60,
            'examQuestions' => array_sum(array_column(config('cpns.subjects'), 'question_count')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', Rule::exists('subjects', 'code')],
            'topics' => ['required', 'array', 'max:30'],
            'topics.*' => ['string', 'distinct'],
            'count' => ['required', 'integer', 'between:1,'.self::MAX_QUESTIONS],
            'source' => ['required', Rule::in(QuestionPool::SOURCES)],
            'difficulty' => ['required', Rule::in(['campur', ...Question::DIFFICULTIES])],
            'timer' => ['required', Rule::in(['mundur', 'tanpa'])],
            'basis' => ['required', Rule::in(['resmi', 'strategi'])],
            'minutes' => ['nullable', 'integer', 'between:1,300'],
            'feedback' => ['required', Rule::in(['akhir', 'langsung'])],
        ]);

        $subject = Subject::where('code', $data['subject'])->firstOrFail();
        $topics = $subject->topics()->whereIn('slug', $data['topics'])->get();
        if ($topics->count() !== count($data['topics'])) {
            throw ValidationException::withMessages(['topics' => 'Ada sub-materi yang tidak ditemukan.']);
        }

        $ids = QuestionPool::query($request->user(), $topics->pluck('id')->all(), $data['source'], $data['difficulty'])
            ->inRandomOrder()->limit($data['count'])->pluck('id');
        if ($ids->count() < $data['count']) {
            $n = $ids->count();
            throw ValidationException::withMessages(['count' => $n ? "Hanya tersedia {$n} soal. Kamu bisa lanjut dengan {$n} soal." : 'Tidak ada soal yang cocok. Ubah pilihanmu.']);
        }

        $limit = match (true) {
            $data['timer'] === 'tanpa' => null,
            ! empty($data['minutes']) => $data['minutes'] * 60,
            $data['basis'] === 'strategi' => TimeLimit::strategy($subject, $ids->count()),
            default => TimeLimit::official($ids->count()),
        };
        $settings = [
            'title' => $subject->code.' · '.($topics->count() === 1 ? $topics[0]->name : $topics->count().' sub-materi'),
            'topics' => $topics->pluck('slug')->all(),
            ...collect($data)->only(['subject', 'source', 'difficulty', 'timer', 'basis', 'feedback'])->all(),
        ];

        return redirect()->route('practice.show', SessionStarter::start($request->user(), $ids, $settings, $limit));
    }

    public function simulate(Request $request): RedirectResponse
    {
        $ids = Simulation::pick();
        if (! $ids) {
            return back()->with('notice', ['text' => 'Soal belum cukup untuk simulasi.']);
        }
        $settings = ['title' => 'Simulasi penuh', 'source' => 'acak', 'difficulty' => 'campur', 'timer' => 'mundur', 'basis' => 'resmi', 'feedback' => 'akhir'];

        return redirect()->route('practice.show', SessionStarter::start($request->user(), $ids, $settings, config('cpns.exam_minutes') * 60, 'simulasi'));
    }

    public function show(Request $request, PracticeSession $session): Response|RedirectResponse
    {
        $this->own($request, $session);
        if (! $session->whileActive()) {
            return $session->status === 'done' ? redirect()->route('practice.result', $session) : redirect()->route('practice.create');
        }

        return Inertia::render('Practice/Work', [
            'id' => $session->id,
            'title' => $session->settings['title'],
            'feedback' => $session->settings['feedback'],
            'limit' => $session->settings['limit_seconds'],
            'deadline' => $session->deadline_at?->getTimestampMs(),
            'now' => now()->getTimestampMs(),
            'bookmarks' => DB::table('bookmarks')->where('user_id', $request->user()->id)
                ->whereIn('question_id', $session->items()->reorder()->select('question_id'))->pluck('question_id'),
            'items' => $session->items()->get()->map(fn (SessionQuestion $i) => $i->publicPart() + ['result' => $i->is_locked ? $i->answerPart() : null]),
        ]);
    }

    /** Simpan otomatis. */
    public function save(Request $request, PracticeSession $session): JsonResponse
    {
        $this->own($request, $session);
        $changes = $this->changes($request);

        return $this->answer($session, $session->whileActive(fn ($s) => AnswerSaver::save($s, $changes)));
    }

    /** Kunci jawaban lalu kirim pembahasan. Hanya untuk mode pembahasan langsung. */
    public function check(Request $request, PracticeSession $session, int $position): JsonResponse
    {
        $this->own($request, $session);
        abort_unless($session->settings['feedback'] === 'langsung', 403);
        $changes = $this->changes($request);
        $item = $session->items()->where('position', $position)->firstOrFail();

        $active = $session->whileActive(function ($s) use ($changes, $item) {
            AnswerSaver::save($s, $changes);
            $item->refresh();
            if ($item->answer === null) {
                throw ValidationException::withMessages(['answer' => 'Pilih jawaban dulu.']);
            }
            $item->forceFill(['is_locked' => true])->save();
        });

        return $this->answer($session, $active, $active ? ['answer' => $item->answer, 'result' => $item->answerPart()] : []);
    }

    public function bookmark(Request $request, PracticeSession $session, int $position): JsonResponse
    {
        $this->own($request, $session);
        $on = $request->validate(['on' => ['required', 'boolean']])['on'];
        $row = ['user_id' => $request->user()->id, 'question_id' => $session->items()->where('position', $position)->firstOrFail()->question_id];
        $on ? DB::table('bookmarks')->insertOrIgnore($row) : DB::table('bookmarks')->where($row)->delete();

        return response()->json(['on' => (bool) $on]);
    }

    public function submit(Request $request, PracticeSession $session): JsonResponse
    {
        $this->own($request, $session);
        $changes = $this->changes($request);
        $session->whileActive(function ($s) use ($changes) {
            AnswerSaver::save($s, $changes);
            $s->finish();
        });

        return response()->json(['status' => $session->status]);
    }

    public function cancel(Request $request, PracticeSession $session): RedirectResponse
    {
        $this->own($request, $session);
        $active = $session->whileActive(fn ($s) => $s->update(['status' => 'cancelled', 'finished_at' => now()]));
        if (! $active && $session->status === 'done') {
            return redirect()->route('practice.result', $session);
        }

        return redirect()->route('practice.create')->with('notice', ['text' => 'Latihan dibatalkan dan tidak dihitung.']);
    }

    public function result(Request $request, PracticeSession $session): Response|RedirectResponse
    {
        $this->own($request, $session);
        $session->whileActive();
        if ($session->status !== 'done') {
            return $session->status === 'active' ? redirect()->route('practice.show', $session) : redirect()->route('practice.create');
        }

        $items = $session->items()->get();
        $reported = QuestionReport::openFor($request->user(), $items->pluck('question_id'));

        return Inertia::render('Practice/Result', [
            'title' => $session->settings['title'],
            'id' => $session->id,
            'report' => SessionReport::make($session),
            'expired' => $session->deadline_at !== null && $session->finished_at->gte($session->deadline_at),
            'items' => $items->map(fn (SessionQuestion $i) => $i->publicPart() + ['score' => $i->score, 'cause' => $i->cause, 'reported' => $reported->contains($i->question_id), 'result' => $i->answerPart()]),
        ]);
    }

    /** Penyebab salah. Kosong = hapus pilihan. */
    public function cause(Request $request, PracticeSession $session, int $position): JsonResponse
    {
        $this->own($request, $session);
        $cause = $request->validate(['cause' => ['present', 'nullable', Rule::in(array_keys(SessionQuestion::CAUSES))]])['cause'];
        abort_unless($session->status === 'done', 404);
        $session->items()->where('position', $position)->where('score', '<', config('cpns.max_points_per_question'))->firstOrFail()->forceFill(['cause' => $cause])->save();

        return response()->json(['cause' => $cause]);
    }

    private function own(Request $request, PracticeSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 404);
    }

    /** @return list<array<string, mixed>> */
    private function changes(Request $request): array
    {
        return $request->validate([
            'items' => ['present', 'array', 'max:'.self::MAX_QUESTIONS],
            'items.*.position' => ['required', 'integer', 'min:1'],
            'items.*.answer' => ['present', 'nullable', Rule::in(Question::LABELS)],
            'items.*.flagged' => ['required', 'boolean'],
            'items.*.ms' => ['required', 'integer', 'min:0'],
            'items.*.at' => ['required', 'integer', 'min:0'],
        ])['items'];
    }

    /** @param  array<string, mixed>  $data */
    private function answer(PracticeSession $session, bool $active, array $data = []): JsonResponse
    {
        return response()->json(['status' => $session->status] + $data, $active ? 200 : 409);
    }
}
