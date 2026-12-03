<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('Account', [
            'target' => ['exam_date' => $request->user()->exam_date?->format('Y-m-d') ?? '', 'daily_target' => $request->user()->daily_target ?? ''],
            'today' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function updateTarget(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'exam_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now('Asia/Jakarta')->toDateString()],
            'daily_target' => ['nullable', 'integer', 'between:1,500'],
        ], ['exam_date.after_or_equal' => 'Tanggal ujian sudah lewat.']);
        $request->user()->forceFill(['exam_date' => $data['exam_date'] ?? null, 'daily_target' => $data['daily_target'] ?? null])->save();

        return back()->with('notice', ['text' => 'Target disimpan.']);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|string|current_password',
            'password' => 'required|string|min:8|max:72|confirmed|different:current_password',
        ]);

        $request->user()->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $request->session()->regenerate();
        $request->user()->endSessions(except: $request->session()->getId());

        return redirect('/dashboard')->with('notice', ['text' => 'Password sudah diganti.']);
    }
}
