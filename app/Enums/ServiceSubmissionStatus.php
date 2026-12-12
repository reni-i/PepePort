<?php

namespace App\Enums;

enum ServiceSubmissionStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case RevisionRequested = 'revision_requested';
    case Resubmitted = 'resubmitted';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';

    /**
     * Label status pengajuan dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Sedang Diperiksa',
            self::RevisionRequested => 'Perlu Perbaikan',
            self::Resubmitted => 'Diajukan Ulang',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Completed => 'Selesai',
        };
    }

    /**
     * Daftar status tujuan yang sah dari status saat ini.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview],
            self::UnderReview => [self::RevisionRequested, self::Approved, self::Rejected],
            self::RevisionRequested => [self::Resubmitted],
            self::Resubmitted => [self::UnderReview],
            self::Approved => [self::Completed],
            self::Rejected, self::Completed => [],
        };
    }

    /**
     * Periksa apakah transisi menuju status target diperbolehkan.
     */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Menandai apakah status bersifat final dan tidak dapat dilanjutkan.
     */
    public function isTerminal(): bool
    {
        return $this === self::Rejected || $this === self::Completed;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases(),
        );
    }
}
