import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    Bot,
    CalendarDays,
    CheckCircle2,
    Clock,
    Database,
    ExternalLink,
    Landmark,
    Newspaper,
    Plus,
    ShieldCheck,
    Store,
    UserCheck,
    UserCog,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { home } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as activitiesCreate,
    edit as activitiesEdit,
    index as activitiesIndex,
} from '@/routes/admin/activities';
import { index as knowledgeIndex } from '@/routes/admin/knowledge';
import {
    create as newsCreate,
    edit as newsEdit,
    index as newsIndex,
} from '@/routes/admin/news';
import { edit as portalSettingsEdit } from '@/routes/admin/portal-settings';
import {
    index as adminUmkmIndex,
    show as adminUmkmShow,
} from '@/routes/admin/umkm';
import { edit as profileEdit } from '@/routes/profile';

interface UserStats {
    total: number;
    admin: number;
    warga: number;
}

interface KnowledgeStats {
    active: number;
    verified: number;
    unverified: number;
    inactive: number;
    trashed: number;
}

interface PublicationStats {
    total: number;
    published: number;
    draft: number;
}

interface UmkmStats {
    total: number;
    verified_active: number;
    pending_confirmation: number;
    inactive_or_invalid: number;
    candidate: number;
}

interface RecentNewsItem {
    id: number;
    slug: string;
    title: string;
    category: string;
    status: 'draft' | 'published';
    date_label: string;
    updated_at: string | null;
}

interface RecentActivityItem {
    id: number;
    slug: string;
    title: string;
    category: string;
    publication_status: 'draft' | 'published';
    time_status: 'akan_datang' | 'selesai';
    date_label: string;
    updated_at: string | null;
}

interface RecentUmkmItem {
    id: number;
    slug: string;
    name: string;
    category: string;
    verification_status: string;
    verification_label: string;
    is_publicly_visible: boolean;
    is_active: boolean;
    updated_at: string | null;
}

interface RecentKnowledgeItem {
    id: number;
    slug: string;
    title: string;
    category: string;
    is_verified: boolean;
    is_active: boolean;
    updated_at: string | null;
}

interface AdminDashboardProps {
    userStats: UserStats;
    knowledgeStats: KnowledgeStats;
    newsStats: PublicationStats;
    activityStats: PublicationStats;
    umkmStats: UmkmStats;
    recentNews: RecentNewsItem[];
    recentActivities: RecentActivityItem[];
    recentUmkms: RecentUmkmItem[];
    recentKnowledges: RecentKnowledgeItem[];
}

type RecentFilterTab = 'semua' | 'berita' | 'kegiatan' | 'umkm';

function formatUpdatedAt(isoDate: string | null): string {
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
    }).format(parsed);
}

export default function AdminDashboard({
    userStats,
    knowledgeStats,
    newsStats,
    activityStats,
    umkmStats,
    recentNews,
    recentActivities,
    recentUmkms,
    recentKnowledges,
}: AdminDashboardProps) {
    const { auth } = usePage().props;
    const adminName = auth.user?.name ?? 'Administrator';
    const [recentTab, setRecentTab] = useState<RecentFilterTab>('semua');

    const totalPublicContents =
        newsStats.published +
        activityStats.published +
        umkmStats.verified_active;

    const verifiedKnowledgePercentage =
        knowledgeStats.active > 0
            ? Math.round(
                  (knowledgeStats.verified / knowledgeStats.active) * 100,
              )
            : 0;

    return (
        <>
            <Head title="Dashboard Admin" />

            <div className="space-y-6">
                {/* 1. Welcome Header */}
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs sm:p-7">
                    <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <ShieldCheck className="h-3.5 w-3.5" />
                                Panel Admin PepePort
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Selamat datang, {adminName}
                            </h1>
                            <p className="max-w-2xl text-sm leading-relaxed text-slate-600">
                                Ringkasan konten portal desa, status verifikasi
                                UMKM, dan kesiapan data PepeBot secara real-time
                                dari database.
                            </p>
                        </div>

                        <div className="flex shrink-0 items-center gap-3 rounded-xl border border-slate-200 bg-[#F7F8FA] px-4 py-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#0F1D3D] text-white">
                                <Database className="h-4.5 w-4.5" />
                            </div>
                            <div>
                                <p className="text-[11px] font-medium text-slate-500">
                                    Konten Aktif di Portal Publik
                                </p>
                                <p className="text-sm font-bold text-[#0F1D3D]">
                                    {totalPublicContents} konten tayang
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                {/* 2. Statistik Utama Portal */}
                <section
                    aria-labelledby="heading-portal-stats"
                    className="space-y-3"
                >
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <h2
                            id="heading-portal-stats"
                            className="text-sm font-semibold text-[#0F1D3D]"
                        >
                            Statistik Konten Portal
                        </h2>
                        <span className="text-xs text-slate-500">
                            Data aktual non-arsip dari database PepePort
                        </span>
                    </div>

                    <div className="grid gap-4 md:grid-cols-3">
                        {/* Berita & Pengumuman */}
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <p className="text-xs font-semibold text-slate-500">
                                            Berita &amp; Pengumuman
                                        </p>
                                        <p className="mt-1.5 text-3xl font-bold tracking-tight text-[#0F1D3D]">
                                            {newsStats.total}
                                        </p>
                                    </div>
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EAF0FF] text-[#2750B4]">
                                        <Newspaper className="h-5 w-5" />
                                    </span>
                                </div>

                                <dl className="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] md:grid-cols-1 xl:grid-cols-2 xl:text-xs">
                                    <div className="min-w-0 rounded-lg bg-[#F7F8FA] px-2.5 py-2">
                                        <dt className="truncate text-slate-500">
                                            Dipublikasikan
                                        </dt>
                                        <dd className="mt-0.5 font-bold text-emerald-700">
                                            {newsStats.published}
                                        </dd>
                                    </div>
                                    <div className="min-w-0 rounded-lg bg-[#F7F8FA] px-2.5 py-2">
                                        <dt className="truncate text-slate-500">
                                            Draft
                                        </dt>
                                        <dd className="mt-0.5 font-bold text-amber-700">
                                            {newsStats.draft}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div className="mt-4 border-t border-slate-100 pt-3">
                                <Link
                                    href={newsIndex()}
                                    prefetch
                                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                >
                                    Kelola Berita
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>

                        {/* Kegiatan Desa */}
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <p className="text-xs font-semibold text-slate-500">
                                            Kegiatan Desa
                                        </p>
                                        <p className="mt-1.5 text-3xl font-bold tracking-tight text-[#0F1D3D]">
                                            {activityStats.total}
                                        </p>
                                    </div>
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EAF0FF] text-[#2750B4]">
                                        <CalendarDays className="h-5 w-5" />
                                    </span>
                                </div>

                                <dl className="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] md:grid-cols-1 xl:grid-cols-2 xl:text-xs">
                                    <div className="min-w-0 rounded-lg bg-[#F7F8FA] px-2.5 py-2">
                                        <dt className="truncate text-slate-500">
                                            Dipublikasikan
                                        </dt>
                                        <dd className="mt-0.5 font-bold text-emerald-700">
                                            {activityStats.published}
                                        </dd>
                                    </div>
                                    <div className="min-w-0 rounded-lg bg-[#F7F8FA] px-2.5 py-2">
                                        <dt className="truncate text-slate-500">
                                            Draft
                                        </dt>
                                        <dd className="mt-0.5 font-bold text-amber-700">
                                            {activityStats.draft}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div className="mt-4 border-t border-slate-100 pt-3">
                                <Link
                                    href={activitiesIndex()}
                                    prefetch
                                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                >
                                    Kelola Kegiatan
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                            </div>
                        </div>

                        {/* Katalog UMKM */}
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex items-center justify-between gap-3">
                                    <div>
                                        <p className="text-xs font-semibold text-slate-500">
                                            Katalog UMKM
                                        </p>
                                        <p className="mt-1.5 text-3xl font-bold tracking-tight text-[#0F1D3D]">
                                            {umkmStats.verified_active}
                                            <span className="ml-1.5 text-xs font-medium text-slate-400">
                                                aktif tayang / {umkmStats.total}{' '}
                                                terdata
                                            </span>
                                        </p>
                                    </div>
                                    <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-[#EAF0FF] text-[#2750B4]">
                                        <Store className="h-5 w-5" />
                                    </span>
                                </div>

                                <dl className="mt-4 grid grid-cols-2 gap-2 border-t border-slate-100 pt-4 text-[11px] md:grid-cols-1 xl:grid-cols-2 xl:text-xs">
                                    <div className="min-w-0 rounded-lg bg-[#F7F8FA] px-2.5 py-2">
                                        <dt className="text-slate-500">
                                            Menunggu Konfirmasi
                                        </dt>
                                        <dd className="mt-0.5 font-bold text-[#2750B4]">
                                            {umkmStats.pending_confirmation}
                                        </dd>
                                    </div>
                                    <div className="min-w-0 rounded-lg bg-[#F7F8FA] px-2.5 py-2">
                                        <dt className="text-slate-500">
                                            Nonaktif / Tdk Valid
                                        </dt>
                                        <dd className="mt-0.5 font-bold text-slate-700">
                                            {umkmStats.inactive_or_invalid}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            <div className="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                <Link
                                    href={adminUmkmIndex()}
                                    prefetch
                                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                >
                                    Kelola UMKM
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                                {umkmStats.candidate > 0 && (
                                    <span className="text-[11px] font-medium text-amber-700">
                                        {umkmStats.candidate} kandidat baru
                                    </span>
                                )}
                            </div>
                        </div>
                    </div>
                </section>

                {/* 3. Ringkasan Konten Terbaru + Aksi Cepat */}
                <div className="grid gap-6 lg:grid-cols-12 lg:items-start">
                    <section className="min-w-0 rounded-xl border border-slate-200 bg-white shadow-2xs lg:col-span-8">
                        <div className="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                            <div className="min-w-0">
                                <h2 className="text-sm font-semibold text-[#0F1D3D]">
                                    Ringkasan Konten Terbaru
                                </h2>
                                <p className="text-xs text-slate-500">
                                    Klik item untuk membuka dan memperbarui
                                    konten terkait.
                                </p>
                            </div>

                            <div
                                role="tablist"
                                aria-label="Filter konten terbaru"
                                className="inline-flex w-fit shrink-0 items-center gap-1 rounded-lg border border-slate-200 bg-[#F7F8FA] p-1 whitespace-nowrap"
                            >
                                {[
                                    { key: 'semua', label: 'Semua' },
                                    { key: 'berita', label: 'Berita' },
                                    { key: 'kegiatan', label: 'Kegiatan' },
                                    { key: 'umkm', label: 'UMKM' },
                                ].map((tab) => {
                                    const active = recentTab === tab.key;

                                    return (
                                        <button
                                            key={tab.key}
                                            type="button"
                                            role="tab"
                                            aria-selected={active}
                                            onClick={() =>
                                                setRecentTab(
                                                    tab.key as RecentFilterTab,
                                                )
                                            }
                                            className={`rounded-md px-2.5 py-1 text-[11px] font-semibold transition-colors ${
                                                active
                                                    ? 'bg-[#2750B4] text-white shadow-2xs'
                                                    : 'text-slate-600 hover:bg-white hover:text-[#0F1D3D]'
                                            }`}
                                        >
                                            {tab.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="divide-y divide-slate-200">
                            {(recentTab === 'semua' ||
                                recentTab === 'berita') && (
                                <div className="p-5 sm:px-6">
                                    <div className="mb-3 flex items-center justify-between gap-2">
                                        <h3 className="flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                            <Newspaper className="h-3.5 w-3.5 text-[#2750B4]" />
                                            Berita Terbaru
                                        </h3>
                                        <Link
                                            href={newsIndex()}
                                            className="text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                        >
                                            Lihat Semua
                                        </Link>
                                    </div>

                                    {recentNews.length === 0 ? (
                                        <p className="rounded-lg border border-dashed border-slate-200 bg-[#F7F8FA] px-4 py-4 text-center text-xs text-slate-500">
                                            Belum ada berita yang tersimpan di
                                            database.
                                        </p>
                                    ) : (
                                        <div className="divide-y divide-slate-100 rounded-lg border border-slate-200/80">
                                            {(recentTab === 'semua'
                                                ? recentNews.slice(0, 3)
                                                : recentNews
                                            ).map((item) => (
                                                <Link
                                                    key={item.id}
                                                    href={newsEdit(item.id)}
                                                    prefetch
                                                    className="flex flex-col gap-2 px-4 py-3 transition-colors hover:bg-[#F7F8FA] sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div className="min-w-0">
                                                        <p className="truncate text-xs font-semibold text-[#0F1D3D] sm:text-sm">
                                                            {item.title}
                                                        </p>
                                                        <p className="mt-0.5 text-[11px] text-slate-500">
                                                            {item.category} •{' '}
                                                            {item.date_label}
                                                        </p>
                                                    </div>
                                                    <span
                                                        className={
                                                            item.status ===
                                                            'published'
                                                                ? 'w-fit shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700'
                                                                : 'w-fit shrink-0 rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700'
                                                        }
                                                    >
                                                        {item.status ===
                                                        'published'
                                                            ? 'Dipublikasikan'
                                                            : 'Draft'}
                                                    </span>
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {(recentTab === 'semua' ||
                                recentTab === 'kegiatan') && (
                                <div className="p-5 sm:px-6">
                                    <div className="mb-3 flex items-center justify-between gap-2">
                                        <h3 className="flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                            <CalendarDays className="h-3.5 w-3.5 text-[#2750B4]" />
                                            Kegiatan Terbaru
                                        </h3>
                                        <Link
                                            href={activitiesIndex()}
                                            className="text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                        >
                                            Lihat Semua
                                        </Link>
                                    </div>

                                    {recentActivities.length === 0 ? (
                                        <p className="rounded-lg border border-dashed border-slate-200 bg-[#F7F8FA] px-4 py-4 text-center text-xs text-slate-500">
                                            Belum ada kegiatan desa yang
                                            tersimpan di database.
                                        </p>
                                    ) : (
                                        <div className="divide-y divide-slate-100 rounded-lg border border-slate-200/80">
                                            {(recentTab === 'semua'
                                                ? recentActivities.slice(0, 3)
                                                : recentActivities
                                            ).map((item) => (
                                                <Link
                                                    key={item.id}
                                                    href={activitiesEdit(
                                                        item.id,
                                                    )}
                                                    prefetch
                                                    className="flex flex-col gap-2 px-4 py-3 transition-colors hover:bg-[#F7F8FA] sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div className="min-w-0">
                                                        <p className="truncate text-xs font-semibold text-[#0F1D3D] sm:text-sm">
                                                            {item.title}
                                                        </p>
                                                        <p className="mt-0.5 text-[11px] text-slate-500">
                                                            {item.category} •{' '}
                                                            {item.date_label}
                                                        </p>
                                                    </div>
                                                    <div className="flex shrink-0 items-center gap-1.5">
                                                        <span
                                                            className={
                                                                item.publication_status ===
                                                                'published'
                                                                    ? 'rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700'
                                                                    : 'rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700'
                                                            }
                                                        >
                                                            {item.publication_status ===
                                                            'published'
                                                                ? 'Dipublikasikan'
                                                                : 'Draft'}
                                                        </span>
                                                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600">
                                                            {item.time_status ===
                                                            'akan_datang'
                                                                ? 'Akan Datang'
                                                                : 'Terlaksana'}
                                                        </span>
                                                    </div>
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}

                            {(recentTab === 'semua' ||
                                recentTab === 'umkm') && (
                                <div className="p-5 sm:px-6">
                                    <div className="mb-3 flex items-center justify-between gap-2">
                                        <h3 className="flex items-center gap-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                            <Store className="h-3.5 w-3.5 text-[#2750B4]" />
                                            UMKM Terakhir Diperbarui
                                        </h3>
                                        <Link
                                            href={adminUmkmIndex()}
                                            className="text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                                        >
                                            Lihat Semua
                                        </Link>
                                    </div>

                                    {recentUmkms.length === 0 ? (
                                        <p className="rounded-lg border border-dashed border-slate-200 bg-[#F7F8FA] px-4 py-4 text-center text-xs text-slate-500">
                                            Belum ada data UMKM yang tersimpan
                                            di database.
                                        </p>
                                    ) : (
                                        <div className="divide-y divide-slate-100 rounded-lg border border-slate-200/80">
                                            {(recentTab === 'semua'
                                                ? recentUmkms.slice(0, 3)
                                                : recentUmkms
                                            ).map((item) => (
                                                <Link
                                                    key={item.id}
                                                    href={adminUmkmShow(
                                                        item.id,
                                                    )}
                                                    prefetch
                                                    className="flex flex-col gap-2 px-4 py-3 transition-colors hover:bg-[#F7F8FA] sm:flex-row sm:items-center sm:justify-between"
                                                >
                                                    <div className="min-w-0">
                                                        <p className="truncate text-xs font-semibold text-[#0F1D3D] sm:text-sm">
                                                            {item.name}
                                                        </p>
                                                        <p className="mt-0.5 text-[11px] text-slate-500">
                                                            {item.category} •
                                                            Diperbarui{' '}
                                                            {formatUpdatedAt(
                                                                item.updated_at,
                                                            )}
                                                        </p>
                                                    </div>
                                                    <div className="flex shrink-0 items-center gap-1.5">
                                                        <span
                                                            className={
                                                                item.is_publicly_visible
                                                                    ? 'rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700'
                                                                    : item.verification_status ===
                                                                        'pending_confirmation'
                                                                      ? 'rounded-full bg-[#EAF0FF] px-2.5 py-0.5 text-[11px] font-medium text-[#2750B4]'
                                                                      : 'rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600'
                                                            }
                                                        >
                                                            {item.is_publicly_visible
                                                                ? 'Aktif Tayang'
                                                                : item.verification_label}
                                                        </span>
                                                    </div>
                                                </Link>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            )}
                        </div>
                    </section>

                    {/* Quick Actions */}
                    <section className="min-w-0 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-4">
                        <h2 className="text-sm font-semibold text-[#0F1D3D]">
                            Aksi Cepat
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            Pintasan langsung ke pengelolaan konten portal.
                        </p>

                        <div className="mt-4 space-y-2.5">
                            <Link
                                href={newsCreate()}
                                prefetch
                                className="flex items-center justify-between rounded-lg bg-[#2750B4] px-4 py-3 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <Plus className="h-4 w-4" />
                                    Tambah Berita
                                </span>
                                <ArrowUpRight className="h-4 w-4" />
                            </Link>

                            <Link
                                href={activitiesCreate()}
                                prefetch
                                className="flex items-center justify-between rounded-lg border border-[#2750B4]/25 bg-[#EAF0FF]/60 px-4 py-3 text-xs font-semibold text-[#2750B4] transition-colors hover:border-[#2750B4]/50 hover:bg-[#EAF0FF]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <CalendarDays className="h-4 w-4 text-[#2750B4]" />
                                    Tambah Kegiatan
                                </span>
                                <ArrowUpRight className="h-4 w-4 text-[#2750B4]" />
                            </Link>

                            <Link
                                href={adminUmkmIndex()}
                                prefetch
                                className="flex items-center justify-between rounded-lg border border-slate-200 bg-[#F7F8FA] px-4 py-3 text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <Store className="h-4 w-4 text-[#2750B4]" />
                                    Kelola UMKM
                                </span>
                                <ArrowUpRight className="h-4 w-4 text-slate-400" />
                            </Link>

                            <Link
                                href={portalSettingsEdit()}
                                prefetch
                                className="flex items-center justify-between rounded-lg border border-slate-200 bg-[#F7F8FA] px-4 py-3 text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <Landmark className="h-4 w-4 text-[#2750B4]" />
                                    Kelola Profil Desa
                                </span>
                                <ArrowUpRight className="h-4 w-4 text-slate-400" />
                            </Link>

                            <Link
                                href={knowledgeIndex()}
                                prefetch
                                className="flex items-center justify-between rounded-lg border border-slate-200 bg-[#F7F8FA] px-4 py-3 text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <Bot className="h-4 w-4 text-[#2750B4]" />
                                    Basis Pengetahuan PepeBot
                                </span>
                                <ArrowUpRight className="h-4 w-4 text-slate-400" />
                            </Link>

                            <Link
                                href={profileEdit()}
                                prefetch
                                className="flex items-center justify-between rounded-lg border border-slate-200 bg-[#F7F8FA] px-4 py-3 text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <UserCog className="h-4 w-4 text-[#2750B4]" />
                                    Pengaturan Akun Admin
                                </span>
                                <ArrowUpRight className="h-4 w-4 text-slate-400" />
                            </Link>

                            <a
                                href={home.url()}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="flex items-center justify-between rounded-lg border border-slate-200 bg-white px-4 py-3 text-xs font-medium text-[#1B2434] transition-colors hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]"
                            >
                                <span className="flex items-center gap-2.5">
                                    <ExternalLink className="h-4 w-4 text-[#2750B4]" />
                                    Lihat Portal Publik
                                </span>
                                <ExternalLink className="h-4 w-4 text-slate-400" />
                            </a>
                        </div>
                    </section>
                </div>

                {/* 4. Basis Pengetahuan PepeBot & Akun Sistem */}
                <section
                    aria-labelledby="heading-system-knowledge"
                    className="grid gap-6 lg:grid-cols-12"
                >
                    <div className="min-w-0 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-5">
                        <div className="flex items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <h2
                                id="heading-system-knowledge"
                                className="text-sm font-semibold text-[#0F1D3D]"
                            >
                                Akun &amp; Basis Pengetahuan PepeBot
                            </h2>
                            <Link
                                href={knowledgeIndex()}
                                className="text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                            >
                                Kelola
                            </Link>
                        </div>

                        <div className="mt-4 grid grid-cols-3 gap-2.5 text-center">
                            <div className="rounded-lg bg-[#F7F8FA] p-3">
                                <Users className="mx-auto h-4 w-4 text-[#2750B4]" />
                                <p className="mt-1.5 text-lg font-bold text-[#0F1D3D]">
                                    {userStats.total}
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Total Akun
                                </p>
                            </div>
                            <div className="rounded-lg bg-[#F7F8FA] p-3">
                                <ShieldCheck className="mx-auto h-4 w-4 text-[#0F1D3D]" />
                                <p className="mt-1.5 text-lg font-bold text-[#0F1D3D]">
                                    {userStats.admin}
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Admin
                                </p>
                            </div>
                            <div className="rounded-lg bg-[#F7F8FA] p-3">
                                <UserCheck className="mx-auto h-4 w-4 text-slate-600" />
                                <p className="mt-1.5 text-lg font-bold text-[#0F1D3D]">
                                    {userStats.warga}
                                </p>
                                <p className="text-[11px] text-slate-500">
                                    Warga
                                </p>
                            </div>
                        </div>

                        <div className="mt-5 border-t border-slate-100 pt-4">
                            <div className="flex items-center justify-between text-xs">
                                <span className="font-medium text-slate-600">
                                    Pengetahuan Resmi PepeBot
                                </span>
                                <span className="font-semibold text-[#2750B4]">
                                    {verifiedKnowledgePercentage}% (
                                    {knowledgeStats.verified}/
                                    {knowledgeStats.active})
                                </span>
                            </div>
                            <div className="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    className="h-full rounded-full bg-[#2750B4] transition-all"
                                    style={{
                                        width: `${verifiedKnowledgePercentage}%`,
                                    }}
                                />
                            </div>
                            <div className="mt-3 flex flex-wrap gap-3 text-[11px] text-slate-500">
                                <span className="inline-flex items-center gap-1 text-emerald-700">
                                    <CheckCircle2 className="h-3 w-3" />
                                    {knowledgeStats.verified} terverifikasi
                                </span>
                                <span className="inline-flex items-center gap-1 text-amber-700">
                                    <Clock className="h-3 w-3" />
                                    {knowledgeStats.unverified} placeholder
                                </span>
                                <span>
                                    {knowledgeStats.inactive +
                                        knowledgeStats.trashed}{' '}
                                    nonaktif/arsip
                                </span>
                            </div>
                        </div>
                    </div>

                    <div className="min-w-0 rounded-xl border border-slate-200 bg-white shadow-2xs lg:col-span-7">
                        <div className="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                            <div>
                                <h2 className="text-sm font-semibold text-[#0F1D3D]">
                                    Pembaruan Basis Pengetahuan Terbaru
                                </h2>
                                <p className="text-xs text-slate-500">
                                    5 entri pengetahuan PepeBot yang terakhir
                                    diperbarui.
                                </p>
                            </div>
                            <Link
                                href={knowledgeIndex()}
                                className="text-[11px] font-semibold text-[#2750B4] hover:text-[#0F1D3D]"
                            >
                                Lihat Semua
                            </Link>
                        </div>

                        {recentKnowledges.length === 0 ? (
                            <div className="px-6 py-10 text-center text-xs text-slate-500">
                                Belum ada entri basis pengetahuan yang tercatat
                                di database.
                            </div>
                        ) : (
                            <div className="divide-y divide-slate-100">
                                {recentKnowledges.map((item) => (
                                    <Link
                                        key={item.id}
                                        href={knowledgeIndex()}
                                        className="flex flex-col gap-2 px-6 py-3.5 transition-colors hover:bg-[#F7F8FA] sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="min-w-0 space-y-0.5">
                                            <p className="truncate text-xs font-semibold text-[#0F1D3D] sm:text-sm">
                                                {item.title}
                                            </p>
                                            <p className="text-[11px] text-slate-500">
                                                {item.category} • Diperbarui{' '}
                                                {formatUpdatedAt(
                                                    item.updated_at,
                                                )}
                                            </p>
                                        </div>

                                        <div className="flex shrink-0 flex-wrap items-center gap-1.5">
                                            <span
                                                className={
                                                    item.is_active
                                                        ? 'rounded-full bg-[#EAF0FF] px-2.5 py-0.5 text-[11px] font-medium text-[#2750B4]'
                                                        : 'rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600'
                                                }
                                            >
                                                {item.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                            </span>
                                            <span
                                                className={
                                                    item.is_verified
                                                        ? 'rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700'
                                                        : 'rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-medium text-amber-700'
                                                }
                                            >
                                                {item.is_verified
                                                    ? 'Terverifikasi'
                                                    : 'Placeholder'}
                                            </span>
                                        </div>
                                    </Link>
                                ))}
                            </div>
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
    ],
};
