<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Models\Question;
use App\Models\SessionQuestion;
use App\Models\Subject;
use App\Practice\SessionStarter;
use App\Reports\CombinedReport;
use App\Reports\SessionJson;
use App\Reports\SessionPdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HistoryController extends Controller
{
    private const ZONE = 'Asia/Jakarta';

    public function index(Request $request): Response
    {
        [$query, $f] = $this->filtered($request);
        $page = $query
            ->withCount('items')->withSum('items', 'milliseconds')
            ->with(['items' => fn ($q) => $q->select('id', 'practice_session_id', 'position', 'topic_id', 'score'), 'items.topic:id,name'])
            ->orderByDesc('started_at')->orderByDesc('id')->paginate(20)->withQueryString();

        return Inertia::render('History', [
            'filters' => $f,
            'subjects' => Subject::with('topics')->orderBy('position')->get()->map(fn (Subject $s) => ['code' => $s->code, 'topics' => $s->topics->map->only(['slug', 'name'])]),
            'sessions' => $page->through(fn (PracticeSession $s) => [
                'id' => $s->id, 'title' => $s->settings['title'], 'kind' => $s->kind, 'status' => $s->status, 'repeat' => $s->isRepeat(),
                'date' => $s->started_at->copy()->setTimezone(self::ZONE)->locale('id')->translatedFormat('j F Y, H.i'),
                'topics' => $s->items->pluck('topic.name')->unique()->values(),
                'count' => $s->items_count, 'seconds' => (int) round($s->items_sum_milliseconds / 1000),
                'score' => $s->score, 'max' => $s->max_score,
                'percent' => $s->status === 'done' ? round($s->score / $s->max_score * 100, 1) : null,
                'wrong' => $s->status === 'done' ? $s->items->where('score', '<', config('cpns.max_points_per_question'))->count() : 0,
            ]),
        ]);
    }

    public function pdf(Request $request, PracticeSession $session): HttpResponse
    {
        $this->own($request, $session);
        $session->whileActive();
        abort_unless($session->status === 'done', 404);

        return $this->asPdf(SessionPdf::make($session, $request->user()), $this->fileName($session).'.pdf');
    }

    public function json(Request $request, PracticeSession $session): JsonResponse
    {
        $this->own($request, $session);
        $session->whileActive();
        abort_unless($session->status === 'done', 404);

        return $this->asJson(SessionJson::make($session), $this->fileName($session).'.json');
    }

    /** Gabungan latihan selesai: yang dicentang, atau semua yang cocok dengan saringan. */
    public function combined(Request $request, string $format): HttpResponse|JsonResponse|RedirectResponse
    {
        $ids = $request->validate(['id' => ['nullable', 'array', 'max:'.CombinedReport::MAX_SESSIONS], 'id.*' => ['integer']])['id'] ?? [];
        $query = $this->filtered($request)[0]->where('status', 'done')->when($ids, fn ($q) => $q->whereIn('id', $ids));
        $total = $query->count();
        if (! $total) {
            return redirect()->route('history.index')->with('notice', ['text' => 'Tidak ada latihan selesai yang cocok.']);
        }
        $sessions = $query->with('items')->orderByDesc('started_at')->orderByDesc('id')->limit(CombinedReport::MAX_SESSIONS)->get()->reverse()->values();
        $skipped = $total - $sessions->count();
        $name = 'laporan-gabungan-cpns-'.now(self::ZONE)->format('Y-m-d-Hi');

        return $format === 'json'
            ? $this->asJson(SessionJson::combined($sessions, $skipped), "{$name}.json")
            : $this->asPdf(SessionPdf::combined(CombinedReport::make($sessions, $skipped), $request->user()), "{$name}.pdf");
    }

    private function fileName(PracticeSession $session): string
    {
        return 'laporan-cpns-'.$session->started_at->copy()->setTimezone(self::ZONE)->format('Y-m-d-Hi')."-{$session->id}";
    }

    private function asPdf(string $pdf, string $name): HttpResponse
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf', 'Content-Length' => strlen($pdf), 'Content-Disposition' => "attachment; filename=\"{$name}\"", 'Cache-Control' => 'private, no-store',
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function asJson(array $data, string $name): JsonResponse
    {
        return response()->json($data, 200, ['Content-Disposition' => "attachment; filename=\"{$name}\"", 'Cache-Control' => 'private, no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /** Ulangi soal yang sama, atau hanya yang salah (TKP: skor di bawah 5). Riwayat lama tidak berubah. */
    public function repeat(Request $request, PracticeSession $session): RedirectResponse
    {
        $this->own($request, $session);
        $part = $request->validate(['soal' => ['required', Rule::in(['semua', 'salah'])]])['soal'];
        $session->whileActive();
        abort_unless($session->status === 'done', 404);

        $items = $session->items()->get();
        $wanted = $items->when($part === 'salah', fn ($all) => $all->filter(fn (SessionQuestion $i) => $i->score < config('cpns.max_points_per_question')));
        $active = Question::where('is_active', true)->whereIn('id', $wanted->pluck('question_id'))->pluck('id')->flip();
        $ids = $wanted->pluck('question_id')->filter(fn ($id) => $active->has($id))->values();
        if ($ids->isEmpty()) {
            return back()->with('notice', ['text' => 'Tidak ada soal yang bisa diulang.']);
        }

        // Batas waktu mengikuti latihan asal, sebanding dengan jumlah soalnya.
        $limit = $session->settings['limit_seconds'] ?? null;
        $limit = $limit ? (int) ceil($limit * $ids->count() / $items->count()) : null;
        $kind = $ids->count() === $items->count() ? $session->kind : 'latihan';
        $new = SessionStarter::start($request->user(), $ids, ['repeat' => true] + $session->settings, $limit, $kind, $session->id);

        return redirect()->route('practice.show', $new);
    }

    public function destroy(Request $request, PracticeSession $session): RedirectResponse
    {
        $this->own($request, $session);
        $session->delete();

        return redirect()->back(fallback: route('history.index'))->with('notice', ['text' => 'Riwayat dihapus.']);
    }

    /**
     * Riwayat milik pengguna sesuai saringan.
     *
     * @return array{0: Builder<PracticeSession>, 1: array<string, mixed>}
     */
    private function filtered(Request $request): array
    {
        $f = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
            'tes' => ['nullable', 'string', 'max:10'],
            'topik' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', Rule::in(['active', 'done', 'cancelled'])],
        ]);
        PracticeSession::closeExpired($request->user());
        $utc = fn (string $date, int $addDays = 0) => Carbon::createFromFormat('!Y-m-d', $date, self::ZONE)->addDays($addDays)->utc()->format('Y-m-d H:i:s');
        $topic = fn ($q) => $q->whereHas('topic', fn ($t) => $t
            ->when($f['topik'] ?? null, fn ($x, $slug) => $x->where('slug', $slug))
            ->when($f['tes'] ?? null, fn ($x, $code) => $x->whereHas('subject', fn ($s) => $s->where('code', $code))));

        $query = PracticeSession::where('user_id', $request->user()->id)
            ->when($f['dari'] ?? null, fn ($q, $d) => $q->where('started_at', '>=', $utc($d)))
            ->when($f['sampai'] ?? null, fn ($q, $d) => $q->where('started_at', '<', $utc($d, 1)))
            ->when($f['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when(($f['tes'] ?? null) || ($f['topik'] ?? null), fn ($q) => $q->whereHas('items', $topic));

        return [$query, $f];
    }

    private function own(Request $request, PracticeSession $session): void
    {
        abort_unless($session->user_id === $request->user()->id, 404);
    }
}
