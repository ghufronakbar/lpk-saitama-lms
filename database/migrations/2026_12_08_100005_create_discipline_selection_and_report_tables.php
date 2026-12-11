<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Discipline points and warning letters, readiness reviews, official selection
 * tracking, post-selection journey up to alumni, language certificates,
 * monthly report cards and the audit log.
 *
 * @see docs/03-skema-database.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discipline_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->smallInteger('points');
            $table->string('severity', 20)->nullable();
            $table->string('applies_to', 20)->default('umum');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('discipline_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('discipline_rule_id')->constrained()->restrictOnDelete();
            $table->date('occurred_on');
            $table->smallInteger('points');
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('warning_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('level', 5);
            $table->smallInteger('points_at_issue');
            $table->text('reason');
            $table->string('status', 20)->default('diajukan')->index();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->date('issued_on')->nullable();
            $table->timestamps();
        });

        Schema::create('readiness_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('indicator', 10);
            $table->json('indicator_snapshot')->nullable();
            $table->string('decision', 20);
            $table->text('reason')->nullable();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at');
            $table->timestamps();
        });

        Schema::create('recruitment_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('organizer')->nullable();
            $table->date('registration_deadline')->nullable();
            $table->date('test_starts_on')->nullable();
            $table->foreignId('rule_set_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('dibuka');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('selection_participations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recruitment_round_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('terdaftar')->index();
            $table->string('failed_stage', 30)->nullable();
            $table->date('registered_on')->nullable();
            $table->date('finished_on')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'recruitment_round_id']);
        });

        Schema::create('selection_stage_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('selection_participation_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 30);
            $table->unsignedTinyInteger('attempt_no')->default(1);
            $table->date('held_on')->nullable();
            $table->string('result', 20)->default('menunggu');
            $table->decimal('score', 6, 2)->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('journey_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->date('occurred_on')->nullable();
            $table->json('details')->nullable();
            $table->string('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('language_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('test', 20);
            $table->string('level', 10);
            $table->unsignedSmallInteger('score')->nullable();
            $table->date('test_date')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period');
            $table->string('status', 20)->default('draf');
            $table->json('data')->nullable();
            $table->text('teacher_note')->nullable();
            $table->text('next_target')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'period']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('language_certificates');
        Schema::dropIfExists('journey_milestones');
        Schema::dropIfExists('selection_stage_results');
        Schema::dropIfExists('selection_participations');
        Schema::dropIfExists('recruitment_rounds');
        Schema::dropIfExists('readiness_reviews');
        Schema::dropIfExists('warning_letters');
        Schema::dropIfExists('discipline_records');
        Schema::dropIfExists('discipline_rules');
    }
};
