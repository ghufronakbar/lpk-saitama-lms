<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1B: how many times a student may take an exam (tryout IM Japan
 * follows the rule set, K-023) and where a student is in an exam whose
 * sections are locked one after another (JFT-Basic/JLPT style).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_attempts')->default(1);
        });

        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->unsignedTinyInteger('current_section')->default(0);
            $table->timestamp('section_started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('exam_attempts', function (Blueprint $table) {
            $table->dropColumn(['current_section', 'section_started_at']);
        });

        Schema::table('exams', function (Blueprint $table) {
            $table->dropColumn('max_attempts');
        });
    }
};
