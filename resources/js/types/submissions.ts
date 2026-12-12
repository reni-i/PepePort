import type { PaginationLinkItem } from '@/components/admin/pagination';

export type SubmissionStatusValue =
    | 'submitted'
    | 'under_review'
    | 'revision_requested'
    | 'resubmitted'
    | 'approved'
    | 'rejected'
    | 'completed';

export type DocumentVerificationStatusValue =
    | 'pending'
    | 'accepted'
    | 'revision_needed';

export interface SubmissionStatusOption {
    value: SubmissionStatusValue;
    label: string;
}

export interface ResidentSubmissionListItem {
    id: number;
    submission_number: string;
    service_title_snapshot: string;
    service_slug_snapshot: string;
    service_category_snapshot: string;
    status: SubmissionStatusValue;
    status_label: string;
    documents_count: number;
    submitted_at: string;
    reviewed_at: string | null;
    completed_at: string | null;
}

export interface PaginatedResidentSubmissions {
    data: ResidentSubmissionListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

export interface ResidentSubmissionFilters {
    status: string;
}

export interface ResidentSubmissionCreateService {
    id: number;
    slug: string;
    title: string;
    category: string;
    short_description: string;
    requirements: string[];
    procedures: string[];
    estimated_duration: string | null;
    fee_information: string | null;
    additional_info: string | null;
}

export interface ResidentSubmissionApplicantDefaults {
    applicant_name: string;
}

export interface SubmissionUploadLimits {
    max_documents: number;
    max_file_size_kb: number;
    allowed_extensions: string[];
}

export interface ResidentSubmissionDetail {
    id: number;
    submission_number: string;
    service_title_snapshot: string;
    service_slug_snapshot: string;
    service_category_snapshot: string;
    service_requirements_snapshot: string[];
    service_procedures_snapshot: string[];
    applicant_name: string;
    applicant_phone: string;
    applicant_address: string;
    purpose_notes: string | null;
    form_payload: Record<string, unknown>;
    status: SubmissionStatusValue;
    status_label: string;
    can_resubmit: boolean;
    submitted_at: string;
    reviewed_at: string | null;
    completed_at: string | null;
}

export interface ResidentSubmissionDocument {
    id: number;
    document_label: string;
    requirement_key: string | null;
    original_name: string;
    mime_type: string;
    file_size: number;
    verification_status: DocumentVerificationStatusValue;
    verification_status_label: string;
    revision_note: string | null;
    created_at: string | null;
    download_url: string;
}

export interface ResidentSubmissionHistory {
    id: number;
    from_status: SubmissionStatusValue | null;
    from_status_label: string | null;
    to_status: SubmissionStatusValue;
    to_status_label: string;
    actor_role: string;
    actor_label: string;
    note: string | null;
    created_at: string;
}
