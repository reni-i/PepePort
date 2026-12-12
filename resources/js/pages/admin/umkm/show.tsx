import { Head, Link, router, setLayoutProps } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    ExternalLink,
    Lock,
    MapPin,
    Pencil,
    Phone,
    ShieldCheck,
    ShieldOff,
    Store,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import {
    discoverySourceLabel,
    formatUmkmDateTime,
    UmkmActiveBadge,
    UmkmAreaBadge,
    UmkmContactPrivacyBadge,
    UmkmVerificationBadge,
    type UmkmDetailItem,
    type UmkmOption,
} from '@/components/admin/umkm-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    destroy as umkmDestroy,
    edit as umkmEdit,
    index as umkmIndex,
    show as umkmShow,
    unverify as umkmUnverify,
    updateStatus as umkmUpdateStatus,
    verify as umkmVerify,
} from '@/routes/admin/umkm';

interface AdminUmkmShowProps {
    umkm: UmkmDetailItem;
    verificationStatuses: UmkmOption[];
    discoverySources: UmkmOption[];
}

export default function AdminUmkmShow({
    umkm,
    verificationStatuses,
    discoverySources,
}: AdminUmkmShowProps) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Dashboard Admin', href: adminDashboard() },
            { title: 'Kelola UMKM', href: umkmIndex() },
            { title: umkm.name, href: umkmShow(umkm.id) },
        ],
    });

    const [verifyOpen, setVerifyOpen] = useState(false);
    const [unverifyOpen, setUnverifyOpen] = useState(false);
    const [statusOpen, setStatusOpen] = useState(false);
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [targetStatus, setTargetStatus] = useState(umkm.verification_status);
    const [noteInput, setNoteInput] = useState(umkm.confirmation_note ?? '');
    const [actionError, setActionError] = useState<string | null>(null);
    const [isProcessing, setIsProcessing] = useState(false);

    const hasSummary =
        (umkm.short_description !== null &&
            umkm.short_description.trim() !== '') ||
        (umkm.description !== null && umkm.description.trim() !== '');
    const hasAddress = umkm.address !== null && umkm.address.trim() !== '';
    const hasProof =
        (umkm.source_url !== null && umkm.source_url.trim() !== '') ||
        (umkm.confirmation_note !== null &&
            umkm.confirmation_note.trim() !== '') ||
        noteInput.trim() !== '';

    const canVerify =
        umkm.village_area_verified && hasAddress && hasSummary && hasProof;

    const handleVerify = () => {
        if (isProcessing) {
            return;
        }

        setActionError(null);
        router.patch(
            umkmVerify.url(umkm.id),
            { confirmation_note: noteInput, activate: true },
            {
                preserveScroll: true,
                onStart: () => setIsProcessing(true),
                onSuccess: () => setVerifyOpen(false),
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setActionError(
                        typeof first === 'string'
                            ? first
                            : 'Verifikasi gagal. Lengkapi prasyarat terlebih dahulu.',
                    );
                },
                onFinish: () => setIsProcessing(false),
            },
        );
    };

    const handleUnverify = () => {
        if (isProcessing) {
            return;
        }

        setActionError(null);
        router.patch(
            umkmUnverify.url(umkm.id),
            { confirmation_note: noteInput },
            {
                preserveScroll: true,
                onStart: () => setIsProcessing(true),
                onSuccess: () => setUnverifyOpen(false),
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setActionError(
                        typeof first === 'string'
                            ? first
                            : 'Pembatalan verifikasi gagal diproses.',
                    );
                },
                onFinish: () => setIsProcessing(false),
            },
        );
    };

    const handleUpdateStatus = () => {
        if (isProcessing) {
            return;
        }

        setActionError(null);
        router.patch(
            umkmUpdateStatus.url(umkm.id),
            {
                verification_status: targetStatus,
                confirmation_note: noteInput,
            },
            {
                preserveScroll: true,
                onStart: () => setIsProcessing(true),
                onSuccess: () => setStatusOpen(false),
                onError: (errors) => {
                    const first = Object.values(errors)[0];
                    setActionError(
                        typeof first === 'string'
                            ? first
                            : 'Perubahan status gagal diproses.',
                    );
                },
                onFinish: () => setIsProcessing(false),
            },
        );
    };

    const handleDelete = () => {
        if (isProcessing) {
            return;
        }

        router.delete(umkmDestroy.url(umkm.id), {
            onStart: () => setIsProcessing(true),
            onFinish: () => setIsProcessing(false),
        });
    };

    return (
        <>
            <Head title={`Detail UMKM — ${umkm.name}`} />

            <div className="space-y-6">
                {/* Header */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div className="space-y-2">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Store className="h-3.5 w-3.5" />
                                    {umkm.category}
                                </span>
                                <UmkmVerificationBadge
                                    status={umkm.verification_status}
                                    label={umkm.verification_label}
                                />
                                <UmkmActiveBadge
                                    isActive={umkm.is_active}
                                    deletedAt={umkm.deleted_at}
                                />
                                <UmkmAreaBadge
                                    verified={umkm.village_area_verified}
                                />
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                {umkm.name}
                            </h1>
                            <p className="font-mono text-xs text-slate-500">
                                Slug: {umkm.slug} • Urutan #{umkm.sort_order}
                            </p>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="border-slate-200 text-xs"
                            >
                                <Link href={umkmIndex()}>
                                    <ArrowLeft className="h-3.5 w-3.5" />
                                    Daftar UMKM
                                </Link>
                            </Button>
                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="border-slate-200 text-xs text-[#2750B4]"
                            >
                                <Link href={umkmEdit(umkm.id)}>
                                    <Pencil className="h-3.5 w-3.5" />
                                    Edit Data
                                </Link>
                            </Button>
                            {umkm.verification_status === 'verified' ? (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    disabled={isProcessing}
                                    onClick={() => {
                                        setActionError(null);
                                        setNoteInput(
                                            umkm.confirmation_note ?? '',
                                        );
                                        setUnverifyOpen(true);
                                    }}
                                    className="border-amber-200 text-xs text-amber-800 hover:bg-amber-50"
                                >
                                    <ShieldOff className="h-3.5 w-3.5" />
                                    Batalkan Verifikasi
                                </Button>
                            ) : (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => {
                                        setActionError(null);
                                        setNoteInput(
                                            umkm.confirmation_note ?? '',
                                        );
                                        setVerifyOpen(true);
                                    }}
                                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                                >
                                    <ShieldCheck className="h-3.5 w-3.5" />
                                    Verifikasi Resmi
                                </Button>
                            )}
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => {
                                    setActionError(null);
                                    setTargetStatus(umkm.verification_status);
                                    setNoteInput(umkm.confirmation_note ?? '');
                                    setStatusOpen(true);
                                }}
                                className="border-slate-200 text-xs"
                            >
                                Ubah Status
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() => setDeleteOpen(true)}
                                className="border-rose-200 text-xs text-rose-700 hover:bg-rose-50"
                            >
                                <Trash2 className="h-3.5 w-3.5" />
                                Hapus
                            </Button>
                        </div>
                    </div>
                </section>

                <div className="grid gap-6 lg:grid-cols-12">
                    {/* Identitas & Sumber */}
                    <div className="space-y-6 lg:col-span-8">
                        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                            <h2 className="border-b border-slate-100 pb-3 text-sm font-semibold text-[#1B2434]">
                                Profil &amp; Lokasi Usaha
                            </h2>
                            <dl className="mt-4 space-y-4 text-sm">
                                <div>
                                    <dt className="text-xs font-medium text-slate-500">
                                        Deskripsi Singkat
                                    </dt>
                                    <dd className="mt-1 text-slate-700">
                                        {umkm.short_description ??
                                            'Belum diisi'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-medium text-slate-500">
                                        Deskripsi Lengkap
                                    </dt>
                                    <dd className="mt-1 whitespace-pre-line text-slate-700">
                                        {umkm.description ?? 'Belum diisi'}
                                    </dd>
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <dt className="text-xs font-medium text-slate-500">
                                            Alamat Tercatat
                                        </dt>
                                        <dd className="mt-1 flex items-start gap-1.5 text-slate-800">
                                            <MapPin className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                                            <span>
                                                {umkm.address ??
                                                    'Belum tercatat'}
                                            </span>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs font-medium text-slate-500">
                                            Tautan Google Maps
                                        </dt>
                                        <dd className="mt-1">
                                            {umkm.google_maps_url ? (
                                                <a
                                                    href={umkm.google_maps_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center gap-1 text-xs font-semibold text-[#2750B4] hover:underline"
                                                >
                                                    Buka Tautan Google Maps
                                                    <ExternalLink className="h-3.5 w-3.5" />
                                                </a>
                                            ) : (
                                                <span className="text-xs text-slate-500">
                                                    Belum tersedia
                                                </span>
                                            )}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs font-medium text-slate-500">
                                            Media Sosial / Website Usaha
                                        </dt>
                                        <dd className="mt-1">
                                            {umkm.social_url ? (
                                                <a
                                                    href={umkm.social_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="inline-flex items-center gap-1 text-xs font-semibold break-all text-[#2750B4] hover:underline"
                                                >
                                                    {umkm.social_url}
                                                    <ExternalLink className="h-3.5 w-3.5 shrink-0" />
                                                </a>
                                            ) : (
                                                <span className="text-xs text-slate-500">
                                                    Belum tersedia
                                                </span>
                                            )}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs font-medium text-slate-500">
                                            Foto Unggahan Admin
                                        </dt>
                                        <dd className="mt-1">
                                            {umkm.image_url ? (
                                                <div className="space-y-1.5">
                                                    <img
                                                        src={umkm.image_url}
                                                        alt={umkm.name}
                                                        className="h-24 w-36 rounded-lg border border-slate-200 object-cover"
                                                    />
                                                    <p className="text-[11px] text-slate-500">
                                                        {umkm.is_image_illustration
                                                            ? 'Ilustrasi kategori produk'
                                                            : 'Foto usaha unggahan admin'}
                                                        {umkm.image_attribution
                                                            ? ` • ${umkm.image_attribution}`
                                                            : ''}
                                                    </p>
                                                </div>
                                            ) : (
                                                <span className="text-xs text-slate-500">
                                                    Menggunakan visual ilustrasi
                                                    kategori bawaan
                                                </span>
                                            )}
                                        </dd>
                                    </div>
                                </div>
                            </dl>
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                            <h2 className="border-b border-slate-100 pb-3 text-sm font-semibold text-[#1B2434]">
                                Jejak Sumber Informasi &amp; Catatan Konfirmasi
                            </h2>
                            <dl className="mt-4 space-y-4 text-sm">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <dt className="text-xs font-medium text-slate-500">
                                            Asal Penemuan
                                        </dt>
                                        <dd className="mt-1 font-medium text-[#1B2434]">
                                            {discoverySourceLabel(
                                                umkm.discovery_source,
                                                discoverySources,
                                            )}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs font-medium text-slate-500">
                                            Tanggal Pemeriksaan Sumber
                                        </dt>
                                        <dd className="mt-1 text-slate-700">
                                            {umkm.source_checked_at ??
                                                'Belum dicatat'}
                                        </dd>
                                    </div>
                                </div>

                                <div>
                                    <dt className="text-xs font-medium text-slate-500">
                                        URL Sumber
                                    </dt>
                                    <dd className="mt-1 break-all">
                                        {umkm.source_url ? (
                                            <a
                                                href={umkm.source_url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex items-center gap-1 text-xs font-medium text-[#2750B4] hover:underline"
                                            >
                                                {umkm.source_url}
                                                <ExternalLink className="h-3.5 w-3.5 shrink-0" />
                                            </a>
                                        ) : (
                                            <span className="text-xs text-slate-500">
                                                Belum tersedia
                                            </span>
                                        )}
                                    </dd>
                                </div>

                                <div>
                                    <dt className="text-xs font-medium text-slate-500">
                                        Catatan Konfirmasi Internal Admin
                                    </dt>
                                    <dd className="mt-1 rounded-lg border border-slate-200 bg-[#F7F8FA] p-3 text-xs leading-relaxed whitespace-pre-line text-slate-700">
                                        {umkm.confirmation_note ??
                                            'Belum ada catatan konfirmasi.'}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </div>

                    {/* Sidebar Kontak & Audit */}
                    <aside className="space-y-6 lg:col-span-4">
                        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                            <h2 className="border-b border-slate-100 pb-3 text-sm font-semibold text-[#1B2434]">
                                Informasi Kontak &amp; Privasi
                            </h2>

                            <div className="mt-4 space-y-4">
                                <div className="rounded-lg border border-amber-200 bg-amber-50/70 p-3.5">
                                    <p className="flex items-center gap-1.5 text-[11px] font-semibold text-amber-900">
                                        <Lock className="h-3.5 w-3.5" />
                                        Kontak Sumber / Internal Admin
                                    </p>
                                    <p className="mt-1 text-sm font-semibold text-[#1B2434]">
                                        {umkm.source_contact ??
                                            'Tidak tercatat'}
                                    </p>
                                    <p className="mt-1 text-[11px] text-amber-800">
                                        Hanya terlihat di panel admin, tidak
                                        untuk katalog publik.
                                    </p>
                                </div>

                                <div className="rounded-lg border border-slate-200 bg-[#F7F8FA] p-3.5">
                                    <div className="flex items-center justify-between gap-2">
                                        <p className="flex items-center gap-1.5 text-[11px] font-semibold text-[#1B2434]">
                                            <Phone className="h-3.5 w-3.5 text-[#2750B4]" />
                                            Kontak Publik
                                        </p>
                                    </div>
                                    <p className="mt-1 text-sm font-semibold text-[#1B2434]">
                                        {umkm.public_contact ??
                                            'Belum ditentukan'}
                                    </p>
                                    <div className="mt-2">
                                        <UmkmContactPrivacyBadge
                                            isPublic={umkm.is_contact_public}
                                        />
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                            <h2 className="border-b border-slate-100 pb-3 text-sm font-semibold text-[#1B2434]">
                                Riwayat Audit
                            </h2>
                            <dl className="mt-4 space-y-3 text-xs">
                                <div>
                                    <dt className="text-slate-500">Dibuat</dt>
                                    <dd className="font-medium text-[#1B2434]">
                                        {formatUmkmDateTime(umkm.created_at)}
                                        {umkm.creator
                                            ? ` (${umkm.creator.name})`
                                            : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">
                                        Terakhir Diperbarui
                                    </dt>
                                    <dd className="font-medium text-[#1B2434]">
                                        {formatUmkmDateTime(umkm.updated_at)}
                                        {umkm.updater
                                            ? ` (${umkm.updater.name})`
                                            : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-slate-500">
                                        Verifikasi Resmi
                                    </dt>
                                    <dd className="font-medium text-[#1B2434]">
                                        {umkm.verified_at
                                            ? `${formatUmkmDateTime(umkm.verified_at)}${umkm.verifier ? ` (${umkm.verifier.name})` : ''}`
                                            : 'Belum diverifikasi'}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </aside>
                </div>
            </div>

            {/* Dialog Verifikasi Resmi */}
            <Dialog open={verifyOpen} onOpenChange={setVerifyOpen}>
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            Verifikasi Resmi UMKM
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            Verifikasi menandakan identitas usaha, batas lokasi
                            Desa Pepe, dan sumber bukti sudah dikonfirmasi.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3 text-xs">
                        {!canVerify && (
                            <div className="flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-amber-800">
                                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" />
                                <div className="space-y-1">
                                    <p className="font-semibold">
                                        Prasyarat verifikasi belum lengkap:
                                    </p>
                                    <ul className="list-disc space-y-0.5 pl-4">
                                        {!umkm.village_area_verified && (
                                            <li>
                                                Lokasi Desa Pepe belum
                                                dikonfirmasi.
                                            </li>
                                        )}
                                        {!hasAddress && (
                                            <li>Alamat usaha belum diisi.</li>
                                        )}
                                        {!hasSummary && (
                                            <li>
                                                Ringkasan/deskripsi usaha belum
                                                diisi.
                                            </li>
                                        )}
                                        {!hasProof && (
                                            <li>
                                                Isi catatan konfirmasi atau URL
                                                sumber bukti.
                                            </li>
                                        )}
                                    </ul>
                                </div>
                            </div>
                        )}

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="verify-note"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Catatan Bukti Verifikasi
                            </Label>
                            <Textarea
                                id="verify-note"
                                rows={3}
                                value={noteInput}
                                onChange={(e) => setNoteInput(e.target.value)}
                                placeholder="Contoh: Dikonfirmasi Kasi Pelayanan & pemilik via WhatsApp."
                                className="border-slate-200 text-xs"
                            />
                        </div>

                        {actionError && (
                            <p className="text-xs font-medium text-rose-600">
                                {actionError}
                            </p>
                        )}
                    </div>

                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setVerifyOpen(false)}
                            className="border-slate-200 text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isProcessing}
                            onClick={handleVerify}
                            className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                        >
                            {isProcessing ? 'Memproses...' : 'Verifikasi Resmi'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Dialog Batalkan Verifikasi */}
            <Dialog open={unverifyOpen} onOpenChange={setUnverifyOpen}>
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            Batalkan Verifikasi UMKM
                        </DialogTitle>
                        <DialogDescription className="text-xs text-slate-600">
                            Status verifikasi akan dikembalikan ke Menunggu
                            Konfirmasi, status aktif dinonaktifkan, serta
                            metadata verifikator dibersihkan.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3 text-xs">
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="unverify-note"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Alasan Pembatalan / Catatan Konfirmasi
                            </Label>
                            <Textarea
                                id="unverify-note"
                                rows={3}
                                value={noteInput}
                                onChange={(e) => setNoteInput(e.target.value)}
                                placeholder="Contoh: Usaha tutup sementara atau perlu verifikasi ulang alamat."
                                className="border-slate-200 text-xs"
                            />
                        </div>

                        {actionError && (
                            <p className="text-xs font-medium text-rose-600">
                                {actionError}
                            </p>
                        )}
                    </div>

                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setUnverifyOpen(false)}
                            className="border-slate-200 text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isProcessing}
                            onClick={handleUnverify}
                            className="bg-amber-600 text-xs font-semibold text-white hover:bg-amber-700"
                        >
                            {isProcessing
                                ? 'Memproses...'
                                : 'Konfirmasi Batalkan'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Dialog Ubah Status */}
            <Dialog open={statusOpen} onOpenChange={setStatusOpen}>
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            Ubah Status Verifikasi UMKM
                        </DialogTitle>
                        <DialogDescription className="text-xs text-slate-600">
                            Sesuaikan status siklus konfirmasi dan catat alasan
                            perubahan.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3 text-xs">
                        <div className="space-y-1.5">
                            <Label
                                htmlFor="status-select"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Status Target
                            </Label>
                            <Select
                                value={targetStatus}
                                onValueChange={setTargetStatus}
                            >
                                <SelectTrigger
                                    id="status-select"
                                    className="border-slate-200 text-xs"
                                >
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {verificationStatuses.map((opt) => (
                                        <SelectItem
                                            key={opt.value}
                                            value={opt.value}
                                        >
                                            {opt.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1.5">
                            <Label
                                htmlFor="status-note"
                                className="text-xs font-semibold text-[#1B2434]"
                            >
                                Catatan / Alasan Perubahan
                            </Label>
                            <Textarea
                                id="status-note"
                                rows={3}
                                value={noteInput}
                                onChange={(e) => setNoteInput(e.target.value)}
                                className="border-slate-200 text-xs"
                            />
                        </div>

                        {actionError && (
                            <p className="text-xs font-medium text-rose-600">
                                {actionError}
                            </p>
                        )}
                    </div>

                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setStatusOpen(false)}
                            className="border-slate-200 text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isProcessing}
                            onClick={handleUpdateStatus}
                            className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                        >
                            {isProcessing ? 'Menyimpan...' : 'Simpan Status'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Dialog Hapus */}
            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            Hapus Data UMKM
                        </DialogTitle>
                        <DialogDescription className="text-xs text-slate-600">
                            Pindahkan &ldquo;{umkm.name}&rdquo; ke arsip
                            terhapus (soft delete)? Data masih dapat dipulihkan
                            kapan saja melalui filter Arsip Terhapus.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isProcessing}
                            onClick={() => setDeleteOpen(false)}
                            className="border-slate-200 text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={isProcessing}
                            onClick={handleDelete}
                            className="text-xs font-semibold"
                        >
                            {isProcessing
                                ? 'Memproses...'
                                : 'Pindahkan ke Arsip'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
