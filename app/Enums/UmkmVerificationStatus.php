<?php

namespace App\Enums;

enum UmkmVerificationStatus: string
{
    case Candidate = 'candidate';
    case PendingConfirmation = 'pending_confirmation';
    case Verified = 'verified';
    case InactiveOrInvalid = 'inactive_or_invalid';

    /**
     * Label status verifikasi UMKM dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::Candidate => 'Kandidat',
            self::PendingConfirmation => 'Menunggu Konfirmasi',
            self::Verified => 'Terverifikasi',
            self::InactiveOrInvalid => 'Tidak Aktif / Tidak Valid',
        };
    }

    /**
     * Apakah status ini layak tampil pada katalog publik (tetap harus disertai syarat aktif & lokasi).
     */
    public function isPubliclyEligible(): bool
    {
        return $this === self::Verified;
    }

    /**
     * Daftar nilai string valid untuk validasi dan constraint database.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
