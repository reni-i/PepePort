export type ServiceChannel = 'kantor_desa' | 'plavon';

export type ServiceRequirementType = 'wajib' | 'opsional' | 'bersyarat';

export interface StructuredRequirementItem {
    label: string;
    requirement_type: ServiceRequirementType;
    condition_note: string | null;
}

export interface PublicSubService {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    action_note: string | null;
    requirements: StructuredRequirementItem[];
    procedures: string[];
    special_notes: string[];
}

export interface PublicServiceSummary {
    id: number;
    code: string;
    slug: string;
    title: string;
    category: string;
    service_channel: ServiceChannel;
    external_url: string | null;
    short_description: string;
    requirements_count: number;
    sub_services_count: number;
    estimated_duration: string | null;
    is_featured: boolean;
    sort_order: number;
}

export interface PublicServiceDetail {
    id: number;
    slug: string;
    title: string;
    category: string;
    service_channel: ServiceChannel;
    external_url: string | null;
    short_description: string;
    paragraphs: string[];
    requirements: string[];
    requirement_items: StructuredRequirementItem[];
    procedures: string[];
    estimated_duration: string | null;
    fee_information: string | null;
    additional_info: string | null;
    special_notes: string[];
    sub_services: PublicSubService[];
    is_featured: boolean;
    sort_order: number;
}

export interface PublicRelatedService {
    id: number;
    slug: string;
    title: string;
    category: string;
    service_channel: ServiceChannel;
    short_description: string;
}
