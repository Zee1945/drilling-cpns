<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('topic_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('summary');
            $table->json('points');
            $table->json('steps');
            $table->json('keywords');
            $table->text('trap')->nullable();
            $table->text('trick');
            // Kosong = soal aktif pertama di sub-materi itu.
            $table->foreignId('example_question_id')->nullable()->constrained('questions')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('topics', function (Blueprint $table) {
            // Jumlah soal di simulasi. Kosong = dibagi serata mungkin.
            $table->unsignedSmallInteger('simulation_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('topics', fn (Blueprint $table) => $table->dropColumn('simulation_count'));
        Schema::dropIfExists('lessons');
    }
};
