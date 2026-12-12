export interface SharedPortalContact {
    office_address: string | null;
    service_hours: string | null;
    official_phone: string | null;
    official_email: string | null;
    official_instagram?: string | null;
}

export interface SharedPortalProps {
    portal_name: string;
    portal_tagline: string;
    logo_url: string | null;
    village_name: string;
    is_verified: boolean;
    submissions_enabled?: boolean;
    contact: SharedPortalContact;
}

export interface HomeProfileProps {
    portal_name: string;
    portal_tagline: string;
    village_name: string;
    hero_subtitle: string;
    hero_title: string;
    hero_description: string;
    hero_image_url: string | null;
    hero_image_caption: string | null;
    is_verified: boolean;
    district_name: string | null;
    regency_name: string | null;
    province_name: string | null;
    area_size: string | null;
    population_summary: string | null;
    territory_divisions: string | null;
    service_hours: string | null;
    office_address: string | null;
}

export interface PublicMissionItem {
    code: string;
    title: string;
    description: string;
}

export interface PublicFacilityItem {
    name: string;
    status: string;
}

export interface PublicVillageProfileProps {
    portal_name: string;
    village_name: string;
    profile_hero_subtitle: string;
    profile_hero_title: string;
    profile_hero_description: string;
    hero_image_url: string | null;
    hero_image_caption: string | null;
    is_verified: boolean;
    district_name: string | null;
    regency_name: string | null;
    province_name: string | null;
    region_code: string | null;
    postal_code: string | null;
    area_size: string | null;
    population_summary: string | null;
    territory_divisions: string | null;
    history_title: string | null;
    history_paragraphs: string[];
    history_image_url: string | null;
    vision_text: string | null;
    missions: PublicMissionItem[];
    public_facilities: PublicFacilityItem[];
    office_address: string | null;
    service_hours: string | null;
    official_phone: string | null;
    official_email: string | null;
    official_instagram?: string | null;
    map_latitude: string | null;
    map_longitude: string | null;
}

export interface PublicVillageOfficial {
    id: number;
    name: string | null;
    role_title: string;
    category: string;
    scope: string | null;
    photo_url: string | null;
    sort_order: number;
}

export interface PublicVillagePotential {
    id: number;
    title: string;
    tag: string;
    description: string;
    image_url: string | null;
    link_url: string | null;
    link_label: string | null;
    activity_status?: string;
    activity_status_label?: string;
    is_historical?: boolean;
    data_year?: number | null;
    publication_year?: number | null;
    source_name?: string | null;
    source_type?: string | null;
    source_type_label?: string | null;
    source_url?: string | null;
    sort_order: number;
}
