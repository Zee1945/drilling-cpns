<?php

namespace App\Http\Controllers;

use App\Models\PracticeSession;
use App\Practice\Review;
use App\Reports\Progress;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $f = $request->validate(['hari' => ['nullable', Rule::in(['7', '30', '0'])], 'tes' => ['nullable', Rule::exists('subjects', 'code')]]);
        $days = (int) ($f['hari'] ?? 30);

        return Inertia::render('Dashboard', [
            'filters' => ['hari' => (string) $days, 'tes' => $f['tes'] ?? ''],
            'unfinished' => PracticeSession::unfinished($request->user()),
            'review' => fn () => Review::status($request->user()),
            'target' => fn () => Progress::target($request->user()),
            'progress' => fn () => Progress::dashboard($request->user(), $days, $f['tes'] ?? ''),
        ]);
    }
}
