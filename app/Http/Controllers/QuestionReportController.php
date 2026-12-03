<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionReport;
use App\Reports\Progress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class QuestionReportController extends Controller
{
    public function __invoke(Request $request, Question $question): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(QuestionReport::REASONS))],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:reason,lain'],
        ], ['note.required_if' => 'Tulis masalahnya dulu.']);
        // Hanya soal dari latihan sendiri yang sudah dikumpulkan.
        abort_unless(Progress::answers($request->user())->where('i.question_id', $question->id)->exists(), 404);

        // Laporan yang belum ditangani diperbarui, bukan digandakan.
        QuestionReport::updateOrCreate(['user_id' => $request->user()->id, 'question_id' => $question->id, 'handled_at' => null], ['reason' => $data['reason'], 'note' => $data['note'] ?? null]);

        return response()->json(['ok' => true]);
    }
}
