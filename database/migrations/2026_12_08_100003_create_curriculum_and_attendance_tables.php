<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Curriculum units (kana + chapters), unit items, class sessions and attendance.
 *
 * @see docs/03-skema-database.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curriculum_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20);
            $table->unsignedSmallInteger('sequence');
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('title');
            $table->string('title_ja')->nullable();
            $table->text('summary')->nullable();
            $table->text('can_do')->nullable();
            $table->string('target_cefr', 10)->nullable();
            $table->boolean('is_selection_critical')->default(false);
            $table->unsignedTinyInteger('estimated_sessions')->default(1);
            $table->boolean('is_sample')->default(true);
            $table->timestamps();

            $table->unique(['program_id', 'code']);
        });

        Schema::create('unit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curriculum_unit_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('term_ja');
            $table->string('reading')->nullable();
            $table->string('romaji')->nullable();
            $table->string('meaning_id');
            $table->string('example_ja')->nullable();
            $table->string('example_id')->nullable();
            $table->string('audio_path')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('classroom_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->date('session_date')->index();
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('session_type', 30);
            $table->string('audience', 20)->default('kelas');
            $table->foreignId('curriculum_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('topic')->nullable();
            $table->string('status', 20)->default('terjadwal');
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('recorded_at')->nullable();
            $table->timestamps();

            $table->unique(['class_session_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('class_sessions');
        Schema::dropIfExists('unit_items');
        Schema::dropIfExists('curriculum_units');
    }
};
