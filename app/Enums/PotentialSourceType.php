<?php

namespace App\Enums;

enum PotentialSourceType: string
{
    case OfficialStatistics = 'official_statistics';
    case AcademicResearch = 'academic_research';
    case CommunityServicePublication = 'community_service_publication';
    case OfficialVillageProfile = 'official_village_profile';
    case DirectVillageConfirmation = 'direct_village_confirmation';
    case Other = 'other';

    /**
     * Label jenis sumber potensi desa dalam bahasa Indonesia.
     */
    public function label(): string
    {
        return match ($this) {
            self::OfficialStatistics => 'Statistik Resmi Pemerintah',
            self::AcademicResearch => 'Penelitian Akademik',
            self::CommunityServicePublication => 'Publikasi Pengabdian Masyarakat',
            self::OfficialVillageProfile => 'Profil / Website Resmi Desa',
            self::DirectVillageConfirmation => 'Konfirmasi Langsung Pemerintah Desa',
            self::Other => 'Sumber Lainnya',
        };
    }

    /**
     * Daftar nilai string valid untuk validasi metadata potensi desa.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $type): string => $type->value,
            self::cases(),
        );
    }
}
