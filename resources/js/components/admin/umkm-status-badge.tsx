import {
    CheckCircle2,
    Clock,
    Eye,
    EyeOff,
    MapPin,
    ShieldAlert,
    XCircle,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';

export interface UmkmOption {
    value: string;
    label: string;
}

export interface UmkmAuditUser {
    id: number;
    name: string;
}

export interface UmkmListItem {
    id: number;
    name: string;
    slug: string;
    category: string;
    short_description?: string | null;
    address: string | null;
    image_url?: string | null;
    is_image_illustration?: boolean;
    discovery_source: string;
    verification_status: string;
    verification_label: string;
    village_area_verified: boolean;
    has_complete_data?: boolean;
    is_contact_public: boolean;
    is_active: boolean;
    is_featured?: boolean;
    sort_order: number;
    verified_at: string | null;
    updated_at: string | null;
    deleted_at: string | null;
    verifier: UmkmAuditUser | null;
}

export interface UmkmDetailItem extends UmkmListItem {
    short_description: string | null;
    description: string | null;
    google_maps_url: string | null;
    image_url: string | null;
    image_attribution: string | null;
    image_source_url: string | null;
    is_image_illustration: boolean;
    source_contact: string | null;
    public_contact: string | null;
    social_url: string | null;
    source_url: string | null;
    confirmation_note: string | null;
    source_checked_at: string | null;
    is_featured: boolean;
    created_at: string | null;
    creator: UmkmAuditUser | null;
    updater: UmkmAuditUser | null;
}

export function formatUmkmDateTime(isoDate: string | null): string {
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

export function discoverySourceLabel(
    source: string,
    options?: UmkmOption[],
): string {
    const match = options?.find((item) => item.value === source);

    if (match) {
        return match.label;
    }

    switch (source) {
        case 'google_maps':
            return 'Google Maps';
        case 'public_web_index':
            return 'Indeks Web / Direktori Publik';
        case 'academic_publication':
            return 'Jurnal / Publikasi Akademik';
        case 'village_government':
            return 'Pendataan Pemerintah Desa';
        case 'manual_admin':
            return 'Input Langsung Admin';
        default:
            return source;
    }
}

export function UmkmVerificationBadge({
    status,
    label,
}: {
    status: string;
    label?: string;
}) {
    switch (status) {
        case 'verified':
            return (
                <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                    <CheckCircle2 className="h-3 w-3" />
                    {label ?? 'Terverifikasi'}
                </Badge>
            );
        case 'pending_confirmation':
            return (
                <Badge className="border-[#2750B4]/25 bg-[#EAF0FF] text-[#2750B4]">
                    <Clock className="h-3 w-3" />
                    {label ?? 'Menunggu Konfirmasi'}
                </Badge>
            );
        case 'inactive_or_invalid':
            return (
                <Badge className="border-rose-200 bg-rose-50 text-rose-700">
                    <XCircle className="h-3 w-3" />
                    {label ?? 'Tidak Aktif / Tidak Valid'}
                </Badge>
            );
        default:
            return (
                <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                    <ShieldAlert className="h-3 w-3" />
                    {label ?? 'Kandidat'}
                </Badge>
            );
    }
}

export function UmkmActiveBadge({
    isActive,
    deletedAt,
}: {
    isActive: boolean;
    deletedAt: string | null;
}) {
    if (deletedAt !== null) {
        return (
            <Badge className="border-rose-200 bg-rose-50 text-rose-700">
                Terhapus
            </Badge>
        );
    }

    return isActive ? (
        <Badge className="border-[#2750B4]/20 bg-[#EAF0FF] text-[#2750B4]">
            Aktif
        </Badge>
    ) : (
        <Badge className="border-slate-200 bg-slate-100 text-slate-600">
            Nonaktif
        </Badge>
    );
}

export function UmkmAreaBadge({ verified }: { verified: boolean }) {
    return verified ? (
        <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
            <MapPin className="h-3 w-3" />
            Wilayah Desa Pepe
        </Badge>
    ) : (
        <Badge className="border-slate-200 bg-slate-100 text-slate-600">
            <MapPin className="h-3 w-3" />
            Lokasi Belum Pasti
        </Badge>
    );
}

export function UmkmContactPrivacyBadge({ isPublic }: { isPublic: boolean }) {
    return isPublic ? (
        <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
            <Eye className="h-3 w-3" />
            Kontak Publik Diizinkan
        </Badge>
    ) : (
        <Badge className="border-slate-200 bg-slate-100 text-slate-600">
            <EyeOff className="h-3 w-3" />
            Kontak Internal Saja
        </Badge>
    );
}
