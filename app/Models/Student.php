<?php

namespace App\Models;

use App\Enums\LifecycleStatus;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Unguarded]
class Student extends Model
{
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'joined_on' => 'date',
            'lives_in_dorm' => 'boolean',
            'lifecycle_status' => LifecycleStatus::class,
            'initial_height_cm' => 'decimal:1',
            'initial_weight_kg' => 'decimal:1',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Guardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    /**
     * @return HasMany<Consent, $this>
     */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class)->latest('enrolled_on');
    }

    /**
     * @return HasMany<StudentStatusLog, $this>
     */
    public function statusLogs(): HasMany
    {
        return $this->hasMany(StudentStatusLog::class)->latest('changed_at');
    }

    /**
     * @return HasMany<StudentDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    /**
     * @return HasMany<MedicalCheck, $this>
     */
    public function medicalChecks(): HasMany
    {
        return $this->hasMany(MedicalCheck::class)->latest('checked_on');
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * @return HasMany<FitnessTest, $this>
     */
    public function fitnessTests(): HasMany
    {
        return $this->hasMany(FitnessTest::class)->orderBy('tested_on');
    }

    /**
     * @return HasMany<InterviewSession, $this>
     */
    public function interviewSessions(): HasMany
    {
        return $this->hasMany(InterviewSession::class)->latest('conducted_on');
    }

    /**
     * @return HasMany<DisciplineRecord, $this>
     */
    public function disciplineRecords(): HasMany
    {
        return $this->hasMany(DisciplineRecord::class)->latest('occurred_on');
    }

    /**
     * @return HasMany<WarningLetter, $this>
     */
    public function warningLetters(): HasMany
    {
        return $this->hasMany(WarningLetter::class);
    }

    /**
     * @return HasMany<ReadinessReview, $this>
     */
    public function readinessReviews(): HasMany
    {
        return $this->hasMany(ReadinessReview::class)->latest('reviewed_at');
    }

    /**
     * @return HasMany<SelectionParticipation, $this>
     */
    public function selectionParticipations(): HasMany
    {
        return $this->hasMany(SelectionParticipation::class);
    }

    /**
     * @return HasMany<JourneyMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(JourneyMilestone::class)->orderBy('occurred_on');
    }

    /**
     * @return HasMany<LanguageCertificate, $this>
     */
    public function languageCertificates(): HasMany
    {
        return $this->hasMany(LanguageCertificate::class);
    }

    /**
     * @return HasMany<ReportCard, $this>
     */
    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class)->latest('period');
    }

    /**
     * The student's current (latest) enrollment.
     *
     * @return HasOne<Enrollment, $this>
     */
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)->latestOfMany('enrolled_on');
    }

    /**
     * Human label for education_level (SMA, SMK_TEKNIS, ...).
     */
    public function educationLabel(): ?string
    {
        return match ($this->education_level) {
            null => null,
            'SMK_TEKNIS' => 'SMK teknik',
            'SMK_NONTEKNIS' => 'SMK non-teknik',
            'LAINNYA' => 'Lainnya',
            default => $this->education_level,
        };
    }

    /**
     * Age in whole years, or null when the birth date is unknown.
     */
    public function age(): ?int
    {
        return $this->birth_date?->age;
    }

    /**
     * Students under 18 need guardian consent before their account is active (K-042).
     */
    public function isMinor(): bool
    {
        return $this->age() !== null && $this->age() < 18;
    }

    /**
     * Remaining discipline points: start points from the rule set plus all records.
     */
    public function disciplinePoints(int $startPoints = 30): int
    {
        return $startPoints + (int) $this->disciplineRecords()->sum('points');
    }
}
