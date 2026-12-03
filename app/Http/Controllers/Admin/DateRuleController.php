<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Subject;
use App\Practice\DateRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DateRuleController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/DateRules', [
            'subjects' => Subject::with('topics')->orderBy('position')->get()->map(fn (Subject $s) => [
                'code' => $s->code, 'name' => $s->name, 'need' => $s->question_count,
                'topics' => $s->topics->map->only(['id', 'name']),
                'rule' => ['mode' => $s->date_mode, 'from' => $s->date_from ?? '', 'to' => $s->date_to ?? '', 'months' => $s->date_months ?? 6],
            ]),
            // Jumlah soal aktif per tanggal, supaya hasilnya langsung terlihat sebelum disimpan.
            'counts' => Question::where('is_active', true)->selectRaw('topic_id, question_date as date, count(*) as n')
                ->groupBy('topic_id', 'question_date')->toBase()->get()->map(fn ($r) => ['topic' => (int) $r->topic_id, 'date' => $r->date, 'n' => (int) $r->n]),
            'starts' => collect(DateRule::MONTHS)->map(fn ($m) => ['months' => $m, 'from' => DateRule::monthsAgo($m)]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $subjects = Subject::all();
        $rules = $names = [];
        foreach ($subjects as $s) {
            $at = "rules.{$s->code}";
            $mode = $request->input("$at.mode");
            $rules["$at.mode"] = ['required', Rule::in(DateRule::MODES)];
            if ($mode === 'bulan') {
                $rules["$at.months"] = ['required', 'integer', Rule::in(DateRule::MONTHS)];
            }
            if ($mode === 'sejak' || $mode === 'rentang') {
                $rules["$at.from"] = ['required', 'date_format:Y-m-d'];
            }
            if ($mode === 'rentang') {
                $rules["$at.to"] = ['required', 'date_format:Y-m-d', "after_or_equal:$at.from"];
            }
            foreach (['mode' => 'pilihan', 'months' => 'lama', 'from' => 'tanggal mulai', 'to' => 'tanggal akhir'] as $field => $name) {
                $names["$at.$field"] = "$name {$s->code}";
            }
        }
        $data = $request->validate($rules, ['after_or_equal' => ':Attribute harus sama dengan atau setelah tanggal mulai.'], $names)['rules'];

        DB::transaction(fn () => $subjects->each(fn (Subject $s) => $s->forceFill([
            'date_mode' => $data[$s->code]['mode'],
            'date_from' => $data[$s->code]['from'] ?? null,
            'date_to' => $data[$s->code]['to'] ?? null,
            'date_months' => $data[$s->code]['months'] ?? null,
        ])->save()));

        return back()->with('notice', ['text' => 'Tanggal soal disimpan.']);
    }
}
