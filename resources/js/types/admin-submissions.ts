import type { PaginationLinkItem } from '@/components/admin/pagination';
import type {
    DocumentVerificationStatusValue,
    SubmissionStatusOption,
    SubmissionStatusValue,
} from '@/types/submissions';

export interface AdminUserSummary {
    id: number;
    name: string;
    email?: string;
}

export interface AdminSubmissionListItem {
    id: number;
    submission_number: string;
    service_title_snapshot: string;
    service_category_snapshot: string;
    applicant_name: string;
    status: SubmissionStatusValue;
    status_label: string;
    documents_count: number;
    reviewer: AdminUserSummary | null;
    submitted_at: string;
    reviewed_at: string | null;
    completed_at: string | null;
    deleted_at: string | null;
}

export interface PaginatedAdminSubmissions {
    data: AdminSubmissionListItem[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLinkItem[];
}

export interface AdminSubmissionFilters {
    search: string;
    status: string;
    archive: string;
    date_from: string;
    date_to: string;
}

export interface AdminArchiveOption {
    value: 'active' | 'trashed' | 'all';
    label: string;
}

export interface AdminSubmissionDetail {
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
    applicant: AdminUserSummary | null;
    status: SubmissionStatusValue;
    status_label: string;
    is_terminal: boolean;
    allowed_transitions: SubmissionStatusOption[];
    admin_notes: string | null;
    reviewer: AdminUserSummary | null;
    submitted_at: string;
    reviewed_at: string | null;
    completed_at: string | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface AdminSubmissionDocument {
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
    verified_at: string | null;
    verifier: AdminUserSummary | null;
    download_url: string;
}

export interface AdminSubmissionHistory {
    id: number;
    from_status: SubmissionStatusValue | null;
    from_status_label: string | null;
    to_status: SubmissionStatusValue;
    to_status_label: string;
    actor_role: string;
    actor_name: string | null;
    note: string | null;
    created_at: string;
}

export interface DocumentStatusOption {
    value: 'accepted' | 'revision_needed';
    label: string;
}
