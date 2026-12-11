<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Question bank, exam engine (blueprints, exams, attempts, answers),
 * fitness tests and mock interviews.
 *
 * One exam engine serves chapter quizzes, IM Japan tryouts, math simulations
 * and JFT-Basic/JLPT mocks (K-020).
 *
 * @see docs/03-skema-database.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('curriculum_unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 30)->index();
            $table->string('type', 20)->default('pilihan_ganda');
            $table->text('prompt');
            $table->string('prompt_audio_path')->nullable();
            $table->string('audio_source', 10)->nullable(); // berkas | tts (K-013)
            $table->text('audio_script')->nullable(); // Japanese script read by TTS / transcript
            $table->string('image_path')->nullable();
            $table->json('options')->nullable();
            $table->string('answer_key'); // shown on the answer sheet, e.g. "6.016,2"
            $table->json('accepted_answers')->nullable(); // other accepted forms, e.g. ["21/50"]
            $table->decimal('numeric_tolerance', 12, 4)->nullable(); // set => compare as number
            $table->string('answer_unit', 20)->nullable(); // printed next to the answer box
            $table->text('explanation')->nullable();
            $table->unsignedTinyInteger('difficulty')->default(1);
            $table->json('tags')->nullable();
            $table->boolean('is_sample')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_blueprints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('kind', 30);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedTinyInteger('pass_percent')->nullable();
            $table->string('scoring_mode', 20)->default('persentase');
            $table->string('navigation', 30)->default('bebas');
            $table->unsignedTinyInteger('audio_play_limit')->default(1);
            $table->boolean('shuffle_questions')->default(true);
            $table->boolean('shuffle_options')->default(true);
            $table->json('sections');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_blueprint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('mode', 20)->default('cbt');
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('status', 20)->default('draf');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('section_index')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->decimal('points', 5, 2)->default(1);
            $table->timestamps();

            $table->unique(['exam_id', 'question_id']);
        });

        Schema::create('exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('attempt_no')->default(1);
            $table->string('mode', 20)->default('cbt');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->string('status', 20)->default('berlangsung');
            $table->decimal('score_raw', 6, 2)->nullable();
            $table->decimal('score_max', 6, 2)->nullable();
            $table->decimal('score_percent', 5, 2)->nullable();
            $table->unsignedSmallInteger('score_scaled')->nullable();
            $table->boolean('passed')->nullable();
            $table->json('section_scores')->nullable();
            $table->unsignedSmallInteger('tab_switch_count')->default(0);
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['exam_id', 'student_id', 'attempt_no']);
        });

        Schema::create('exam_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->string('answer')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->unsignedTinyInteger('audio_plays')->default(0);
            $table->timestamp('answered_at')->nullable();
            $table->timestamps();

            $table->unique(['exam_attempt_id', 'question_id']);
        });

        Schema::create('fitness_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('tested_on');
            $table->string('test_type', 30);
            $table->decimal('value', 8, 2);
            $table->string('unit', 10);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'test_type', 'tested_on']);
        });

        Schema::create('interview_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('interviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('conducted_on');
            $table->json('scores');
            $table->decimal('total_score', 4, 2)->nullable();
            $table->string('result', 20);
            $table->text('feedback')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_sessions');
        Schema::dropIfExists('fitness_tests');
        Schema::dropIfExists('exam_answers');
        Schema::dropIfExists('exam_attempts');
        Schema::dropIfExists('exam_questions');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('exam_blueprints');
        Schema::dropIfExists('questions');
    }
};
