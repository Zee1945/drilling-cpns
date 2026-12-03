<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\DateRuleController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LessonController as AdminLessonController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SimulationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\ImageController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MistakeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\QuestionReportController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/lupa-password', [PasswordResetController::class, 'request']);
    Route::post('/lupa-password', [PasswordResetController::class, 'send']);
    Route::get('/ganti-password/{token}', [PasswordResetController::class, 'edit']);
    Route::post('/ganti-password', [PasswordResetController::class, 'update']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::middleware('account')->group(function () {
        Route::get('/akun', [AccountController::class, 'show'])->name('account.show');
        Route::put('/akun/password', [AccountController::class, 'updatePassword'])->name('account.password');
        Route::put('/akun/target', [AccountController::class, 'updateTarget'])->name('target.update');
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/gambar/{file}', ImageController::class)->where('file', '[0-9a-f-]{36}\.(png|jpg|webp)')->name('image');

        Route::get('/materi', [LessonController::class, 'index'])->name('lessons.index');
        Route::get('/materi/{topic:slug}', [LessonController::class, 'show'])->name('lessons.show');
        Route::post('/materi/{topic:slug}/contoh', [LessonController::class, 'check'])->name('lessons.check');
        Route::get('/soal-salah', [MistakeController::class, 'index'])->name('mistakes.index');
        Route::post('/simulasi', [PracticeController::class, 'simulate'])->name('practice.simulate');
        Route::post('/ulang-berkala', ReviewController::class)->name('review.start');
        Route::post('/soal/{question}/lapor', QuestionReportController::class)->name('questions.report')->whereNumber('question');
        Route::get('/riwayat/gabungan/{format}', [HistoryController::class, 'combined'])->name('history.combined')->whereIn('format', ['pdf', 'json']);
        Route::get('/riwayat', [HistoryController::class, 'index'])->name('history.index');
        Route::get('/latihan', [PracticeController::class, 'create'])->name('practice.create');
        Route::post('/latihan', [PracticeController::class, 'store'])->name('practice.store');
        Route::prefix('latihan/{session}')->name('practice.')->whereNumber(['session', 'position'])->group(function () {
            Route::get('/', [PracticeController::class, 'show'])->name('show');
            Route::post('/simpan', [PracticeController::class, 'save'])->name('save');
            Route::post('/soal/{position}/periksa', [PracticeController::class, 'check'])->name('check');
            Route::post('/soal/{position}/tandai', [PracticeController::class, 'bookmark'])->name('bookmark');
            Route::post('/soal/{position}/penyebab', [PracticeController::class, 'cause'])->name('cause');
            Route::post('/kumpul', [PracticeController::class, 'submit'])->name('submit');
            Route::post('/batal', [PracticeController::class, 'cancel'])->name('cancel');
            Route::get('/hasil', [PracticeController::class, 'result'])->name('result');
            Route::get('/pdf', [HistoryController::class, 'pdf'])->name('pdf');
            Route::get('/json', [HistoryController::class, 'json'])->name('json');
            Route::post('/ulang', [HistoryController::class, 'repeat'])->name('repeat');
            Route::delete('/', [HistoryController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
            Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
            Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
            Route::patch('/pengguna/{user}/status', [UserController::class, 'toggle'])->name('users.toggle');
            Route::post('/pengguna/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset');

            Route::get('/soal', [QuestionController::class, 'index'])->name('questions.index');
            Route::get('/soal/baru', [QuestionController::class, 'create'])->name('questions.create');
            Route::post('/soal', [QuestionController::class, 'store'])->name('questions.store');
            Route::get('/soal/{question}/ubah', [QuestionController::class, 'edit'])->name('questions.edit')->whereNumber('question');
            Route::patch('/soal/tanggal', [QuestionController::class, 'dates'])->name('questions.dates');
            Route::put('/soal/{question}', [QuestionController::class, 'update'])->name('questions.update')->whereNumber('question');
            Route::patch('/soal/{question}/status', [QuestionController::class, 'toggle'])->name('questions.toggle')->whereNumber('question');

            Route::get('/materi', [AdminLessonController::class, 'index'])->name('lessons.index');
            Route::get('/materi/{topic:slug}', [AdminLessonController::class, 'edit'])->name('lessons.edit');
            Route::put('/materi/{topic:slug}', [AdminLessonController::class, 'update'])->name('lessons.update');
            Route::get('/tanggal-soal', [DateRuleController::class, 'edit'])->name('dates.edit');
            Route::put('/tanggal-soal', [DateRuleController::class, 'update'])->name('dates.update');
            Route::get('/simulasi', [SimulationController::class, 'edit'])->name('simulation.edit');
            Route::put('/simulasi', [SimulationController::class, 'update'])->name('simulation.update');
            Route::delete('/simulasi', [SimulationController::class, 'reset'])->name('simulation.reset');

            Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
            Route::patch('/laporan/{report}', [ReportController::class, 'update'])->name('reports.update')->whereNumber('report');

            Route::get('/impor', [ImportController::class, 'index'])->name('import.index');
            Route::get('/impor/template', [ImportController::class, 'template'])->name('import.template');
            Route::post('/impor', [ImportController::class, 'upload'])->name('import.upload');
            Route::get('/impor/{import}', [ImportController::class, 'show'])->name('import.show')->whereNumber('import');
            Route::post('/impor/{import}', [ImportController::class, 'save'])->name('import.save')->whereNumber('import');
        });
    });
});
