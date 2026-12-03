<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('questions', fn (Blueprint $table) => $table->date('question_date')->nullable()->index());
        // Soal lama memakai tanggal masuknya. Waktu disimpan dalam UTC, jadi ditambah 7 jam untuk WIB.
        DB::table('questions')->update(['question_date' => DB::raw('DATE(DATE_ADD(COALESCE(created_at, UTC_TIMESTAMP()), INTERVAL 7 HOUR))')]);
        Schema::table('questions', fn (Blueprint $table) => $table->date('question_date')->nullable(false)->change());

        Schema::table('subjects', function (Blueprint $table) {
            $table->string('date_mode', 10)->default('semua'); // semua, bulan, sejak, rentang
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->unsignedTinyInteger('date_months')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subjects', fn (Blueprint $table) => $table->dropColumn(['date_mode', 'date_from', 'date_to', 'date_months']));
        Schema::table('questions', fn (Blueprint $table) => $table->dropColumn('question_date'));
    }
};
