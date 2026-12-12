<?php

namespace App\Enums;

enum PotentialActivityStatus: string
{
    case ActiveConfirmed = 'active_confirmed';
    case Historical = 'historical';
    case PendingConfirmation = 'pending_confirmation';
    case Inactive = 'inactive';
    case NotApplicable = 'not_applicable';

    /**
     * Label status aktivitas terkini potensi desa dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::ActiveConfirmed => 'Aktif Terkonfirmasi',
            self::Historical => 'Data Historis',
            self::PendingConfirmation => 'Menunggu Konfirmasi',
            self::Inactive => 'Tidak Aktif',
            self::NotApplicable => 'Tidak Berlaku / Umum',
        };
    }

    /**
     * Daftar nilai string valid untuk status aktivitas potensi desa.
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
