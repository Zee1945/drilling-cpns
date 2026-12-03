<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('session_questions', function (Blueprint $table) {
            $table->string('cause', 10)->nullable(); // penyebab salah, diisi pengguna
        });

        Schema::table('users', function (Blueprint $table) {
            $table->date('exam_date')->nullable();
            $table->unsignedSmallInteger('daily_target')->nullable(); // jumlah soal per hari
        });

        Schema::create('question_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 12);
            $table->text('note')->nullable();
            $table->timestamp('handled_at')->nullable()->index(); // kosong = belum ditangani
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_reports');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['exam_date', 'daily_target']));
        Schema::table('session_questions', fn (Blueprint $table) => $table->dropColumn('cause'));
    }
};
