<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 12); // latihan, simulasi
            $table->json('settings');
            $table->string('status', 10); // active, done, cancelled
            $table->dateTime('started_at', 3);
            $table->dateTime('deadline_at', 3)->nullable(); // kosong = tanpa timer mundur
            $table->dateTime('finished_at', 3)->nullable();
            $table->unsignedInteger('score')->nullable();
            $table->unsignedInteger('max_score');
            $table->foreignId('source_session_id')->nullable()->constrained('practice_sessions')->nullOnDelete();
            $table->timestamps(3);
            $table->index(['user_id', 'status']);
        });

        Schema::create('session_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->restrictOnDelete();
            $table->foreignId('topic_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->json('snapshot');
            $table->char('answer', 1)->nullable();
            $table->boolean('is_flagged')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->unsignedInteger('milliseconds')->default(0);
            $table->unsignedBigInteger('changed_at')->default(0); // waktu perubahan terakhir, milidetik
            $table->unsignedTinyInteger('score')->nullable();
            $table->unique(['practice_session_id', 'position']);
            $table->unique(['practice_session_id', 'question_id']);
        });

        Schema::create('bookmarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unique(['user_id', 'question_id']);
        });
    }

    public function down(): void
    {
        foreach (['bookmarks', 'session_questions', 'practice_sessions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
