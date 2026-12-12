export interface PublicUmkmItem {
    id: number;
    name: string;
    slug: string;
    category: string;
    short_description: string | null;
    description: string | null;
    address: string | null;
    google_maps_url: string | null;
    social_url?: string | null;
    image_url?: string | null;
    image_attribution?: string | null;
    image_source_url?: string | null;
    is_image_illustration?: boolean;
    is_featured?: boolean;
    public_contact: string | null;
    is_contact_public: boolean;
}

export interface PublicUmkmPaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PublicUmkmPaginated {
    data: PublicUmkmItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PublicUmkmPaginationLink[];
}

export interface PublicUmkmFilters {
    search: string;
    category: string;
}

export interface PublicUmkmIndexProps {
    umkms: PublicUmkmPaginated;
    categories: string[];
    categoryCounts: Record<string, number>;
    filters: PublicUmkmFilters;
}

export interface PublicUmkmShowProps {
    umkm: PublicUmkmItem;
    relatedUmkms: PublicUmkmItem[];
}
