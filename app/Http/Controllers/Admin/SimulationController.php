<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Subject;
use App\Models\Topic;
use App\Practice\Simulation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SimulationController extends Controller
{
    public function edit(): Response
    {
        $have = Question::where('is_active', true)->inDate()->selectRaw('topic_id, count(*) as n')->groupBy('topic_id')->pluck('n', 'topic_id');

        return Inertia::render('Admin/Simulation', [
            'subjects' => Subject::with('topics')->orderBy('position')->get()->map(function (Subject $s) use ($have) {
                $plan = Simulation::plan($s);

                return ['code' => $s->code, 'total' => $s->question_count, 'topics' => $s->topics->map(fn (Topic $t) => ['id' => $t->id, 'name' => $t->name, 'count' => $plan[$t->id], 'have' => (int) ($have[$t->id] ?? 0)])];
            }),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $counts = $request->validate(['counts' => ['required', 'array'], 'counts.*' => ['required', 'integer', 'between:0,110']])['counts'];
        $subjects = Subject::with('topics')->get();
        foreach ($subjects as $s) {
            $sum = $s->topics->sum(fn ($t) => (int) ($counts[$t->id] ?? 0));
            if ($sum !== $s->question_count) {
                throw ValidationException::withMessages([$s->code => "Jumlah {$s->code} harus {$s->question_count} soal, sekarang {$sum}."]);
            }
        }
        DB::transaction(fn () => $subjects->flatMap->topics->each(fn (Topic $t) => $t->forceFill(['simulation_count' => (int) $counts[$t->id]])->save()));

        return back()->with('notice', ['text' => 'Pembagian simulasi disimpan.']);
    }

    /** Kembali ke pembagian serata mungkin. */
    public function reset(): RedirectResponse
    {
        Topic::query()->update(['simulation_count' => null]);

        return back()->with('notice', ['text' => 'Pembagian simulasi dikembalikan serata mungkin.']);
    }
}
