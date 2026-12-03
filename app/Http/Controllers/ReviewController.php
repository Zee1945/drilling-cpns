<?php

namespace App\Http\Controllers;

use App\Practice\Review;
use App\Practice\SessionStarter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($running = Review::unfinished($user)) {
            return redirect()->route('practice.show', $running);
        }
        $ids = Review::due($user)->take(Review::PER_SESSION)->values();
        if ($ids->isEmpty()) {
            return back()->with('notice', ['text' => 'Tidak ada soal yang perlu diulang hari ini.']);
        }
        $settings = ['title' => 'Ulang berkala', 'source' => Review::SOURCE, 'difficulty' => 'campur', 'timer' => 'tanpa', 'basis' => 'resmi', 'feedback' => 'langsung'];

        return redirect()->route('practice.show', SessionStarter::start($user, $ids, $settings, null));
    }
}
