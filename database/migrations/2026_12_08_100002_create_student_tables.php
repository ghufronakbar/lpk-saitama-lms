<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Students, guardians, consents, enrollments, status history, documents and medical status.
 *
 * Health data is stored as status only (K-040); documents as a checklist (K-041).
 *
 * @see docs/03-skema-database.md
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nis', 30)->unique();
            $table->string('full_name');
            $table->string('nickname')->nullable();
            $table->string('gender', 1);
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('province')->nullable();
            $table->string('regency')->nullable();
            $table->string('education_level', 30);
            $table->string('education_major')->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->decimal('initial_height_cm', 5, 1)->nullable();
            $table->decimal('initial_weight_kg', 5, 1)->nullable();
            $table->boolean('lives_in_dorm')->default(false);
            $table->string('lifecycle_status', 30)->default('aktif')->index();
            $table->string('target_level', 20)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('crm_lead_id')->nullable()->index();
            $table->string('lead_source')->nullable();
            $table->date('joined_on')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('guardians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship', 20);
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('version', 20);
            $table->boolean('granted')->default(false);
            $table->string('granted_by_name')->nullable();
            $table->string('granted_by_relationship', 20)->nullable();
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'type']);
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->date('enrolled_on');
            $table->string('status', 20)->default('aktif')->index();
            $table->boolean('is_repeat')->default(false);
            $table->date('ended_on')->nullable();
            $table->string('end_reason')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'batch_id']);
        });

        Schema::create('student_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 30);
            $table->string('status', 20)->default('belum');
            $table->string('file_path')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'document_type']);
        });

        Schema::create('medical_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->date('checked_on');
            $table->string('result', 20);
            $table->string('summary')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_checks');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_status_logs');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('consents');
        Schema::dropIfExists('guardians');
        Schema::dropIfExists('students');
    }
};
