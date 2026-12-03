<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->foreignId('topic_id')->constrained()->restrictOnDelete();
            $table->string('difficulty', 10);
            $table->text('body');
            $table->text('explanation');
            $table->string('source')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->char('label', 1);
            $table->text('body')->nullable();
            $table->unsignedTinyInteger('score');
            $table->unique(['question_id', 'label']);
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('slot', 12); // soal, a..e, pembahasan
            $table->string('path');
            $table->text('description');
            $table->unique(['question_id', 'slot']);
        });

        Schema::create('question_seed_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->char('checksum', 64);
            $table->unsignedInteger('question_count');
            $table->timestamp('ran_at');
        });

        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('filename');
            $table->string('path')->nullable(); // terisi selama menunggu disimpan
            $table->unsignedInteger('row_count')->default(0);
            $table->string('status', 10); // preview, saved, failed
            $table->text('message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['import_logs', 'question_seed_batches', 'media', 'question_options', 'questions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
