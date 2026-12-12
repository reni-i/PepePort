export interface AuditUserSummary {
    id: number;
    name: string;
}

export interface MissionItem {
    code: string;
    title: string;
    description: string;
}

export interface PublicFacilityItem {
    name: string;
    status: string;
}

export interface PortalProfileData {
    id: number;
    portal_name: string;
    portal_tagline: string;
    logo_url: string | null;
    hero_subtitle: string;
    hero_title: string;
    hero_description: string;
    hero_image_url: string | null;
    hero_image_caption: string | null;
    village_name: string;
    district_name: string | null;
    regency_name: string | null;
    province_name: string | null;
    region_code: string | null;
    postal_code: string | null;
    area_size: string | null;
    population_summary: string | null;
    territory_divisions: string | null;
    profile_hero_subtitle: string | null;
    profile_hero_title: string | null;
    profile_hero_description: string | null;
    history_title: string | null;
    history_paragraphs: string[];
    history_image_url: string | null;
    vision_text: string | null;
    missions: MissionItem[];
    public_facilities: PublicFacilityItem[];
    office_address: string | null;
    service_hours: string | null;
    official_phone: string | null;
    official_email: string | null;
    official_instagram?: string | null;
    map_latitude: string | null;
    map_longitude: string | null;
    is_verified: boolean;
    verified_at: string | null;
    updated_at: string | null;
    verifier: AuditUserSummary | null;
    updater: AuditUserSummary | null;
}

export interface OfficialItem {
    id: number;
    name: string | null;
    role_title: string;
    category: string;
    scope: string | null;
    photo_url: string | null;
    sort_order: number;
    is_active: boolean;
    is_verified: boolean;
    verified_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
    verifier: AuditUserSummary | null;
}

export interface PotentialItem {
    id: number;
    title: string;
    tag: string;
    description: string;
    image_url: string | null;
    link_url: string | null;
    link_label: string | null;
    data_year: number | null;
    publication_year: number | null;
    source_name: string | null;
    source_type: string | null;
    source_type_label?: string | null;
    source_url: string | null;
    activity_status: string;
    activity_status_label?: string;
    confirmation_note: string | null;
    sort_order: number;
    is_active: boolean;
    is_verified: boolean;
    verified_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
    verifier: AuditUserSummary | null;
}

export interface OfficialCategoryOption {
    value: string;
    label: string;
}

export interface SelectOptionItem {
    value: string;
    label: string;
}

export function formatPortalDateTime(isoDate: string | null): string {
    if (!isoDate) {
        return 'Belum tercatat';
    }

    const parsed = new Date(isoDate);

    if (Number.isNaN(parsed.getTime())) {
        return 'Belum tercatat';
    }

    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    }).format(parsed);
}
