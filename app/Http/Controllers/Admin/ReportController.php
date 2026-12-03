<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuestionReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Soal yang dilaporkan bermasalah. */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $done = ($request->validate(['status' => 'nullable|in:baru,selesai'])['status'] ?? 'baru') === 'selesai';

        return Inertia::render('Admin/Reports', [
            'status' => $done ? 'selesai' : 'baru',
            'reports' => QuestionReport::with('user:id,name', 'question.topic.subject')
                ->when($done, fn ($q) => $q->whereNotNull('handled_at')->latest('handled_at'), fn ($q) => $q->whereNull('handled_at')->oldest())
                ->orderBy('id')->paginate(20)->withQueryString()->through(fn (QuestionReport $r) => [
                    'id' => $r->id, 'reason' => QuestionReport::REASONS[$r->reason], 'note' => $r->note, 'user' => $r->user->name,
                    'date' => $r->created_at->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i'),
                    'question' => ['id' => $r->question->id, 'code' => $r->question->code, 'body' => $r->question->body, 'is_active' => $r->question->is_active,
                        'topic' => $r->question->topic->subject->code.' · '.$r->question->topic->name],
                ]),
        ]);
    }

    public function update(Request $request, QuestionReport $report): RedirectResponse
    {
        $done = $request->validate(['done' => 'required|boolean'])['done'];
        $report->update(['handled_at' => $done ? now() : null]);

        return back()->with('notice', ['text' => $done ? 'Laporan ditandai selesai.' : 'Laporan dibuka lagi.']);
    }
}
