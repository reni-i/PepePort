<?php

namespace App\Enums;

enum SubmissionDocumentStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case RevisionNeeded = 'revision_needed';

    /**
     * Label status pemeriksaan dokumen dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Accepted => 'Diterima',
            self::RevisionNeeded => 'Perlu Perbaikan',
        };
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
