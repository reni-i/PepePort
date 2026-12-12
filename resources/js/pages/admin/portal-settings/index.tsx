import { Head, router } from '@inertiajs/react';
import {
    CheckCircle2,
    Clock,
    Compass,
    Globe,
    ShieldCheck,
    ShieldOff,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { OfficialsManager } from '@/components/admin/portal-settings/officials-manager';
import { PotentialsManager } from '@/components/admin/portal-settings/potentials-manager';
import { ProfileSettingsForm } from '@/components/admin/portal-settings/profile-settings-form';
import {
    formatPortalDateTime,
    type OfficialCategoryOption,
    type OfficialItem,
    type PortalProfileData,
    type PotentialItem,
    type SelectOptionItem,
} from '@/components/admin/portal-settings/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    edit as portalSettingsEdit,
    unverify as portalSettingsUnverify,
    verify as portalSettingsVerify,
} from '@/routes/admin/portal-settings';

interface PortalSettingsIndexProps {
    profile: PortalProfileData;
    officials: OfficialItem[];
    potentials: PotentialItem[];
    officialCategories: OfficialCategoryOption[];
    potentialSourceTypes?: SelectOptionItem[];
    potentialActivityStatuses?: SelectOptionItem[];
}

type ActiveTab = 'profile' | 'officials' | 'potentials';

export default function PortalSettingsIndex({
    profile,
    officials,
    potentials,
    officialCategories,
    potentialSourceTypes = [],
    potentialActivityStatuses = [],
}: PortalSettingsIndexProps) {
    const [activeTab, setActiveTab] = useState<ActiveTab>('profile');
    const [verifyDialogOpen, setVerifyDialogOpen] = useState(false);
    const [isVerifying, setIsVerifying] = useState(false);

    const activeOfficialsCount = officials.filter(
        (item) => item.deleted_at === null,
    ).length;
    const activePotentialsCount = potentials.filter(
        (item) => item.deleted_at === null,
    ).length;

    const handleConfirmProfileVerification = () => {
        if (isVerifying) {
            return;
        }

        const targetRoute = profile.is_verified
            ? portalSettingsUnverify.url()
            : portalSettingsVerify.url();

        router.patch(
            targetRoute,
            {},
            {
                preserveScroll: true,
                onStart: () => setIsVerifying(true),
                onSuccess: () => setVerifyDialogOpen(false),
                onFinish: () => setIsVerifying(false),
            },
        );
    };

    return (
        <>
            <Head title="Pengaturan Website & Profil Desa" />

            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div className="space-y-1.5">
                            <div className="flex flex-wrap items-center gap-2">
                                <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                    <Globe className="h-3.5 w-3.5" />
                                    Konten Portal Website
                                </span>
                                {profile.is_verified ? (
                                    <Badge className="border-emerald-200 bg-emerald-50 text-emerald-700">
                                        <CheckCircle2 className="h-3 w-3" />
                                        Terverifikasi Resmi
                                    </Badge>
                                ) : (
                                    <Badge className="border-amber-200 bg-amber-50 text-amber-700">
                                        <Clock className="h-3 w-3" />
                                        Status: Placeholder / Belum Verifikasi
                                    </Badge>
                                )}
                            </div>
                            <h1 className="text-xl font-semibold tracking-tight text-[#1B2434] sm:text-2xl">
                                Pengaturan Website &amp; Profil Desa
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Kelola identitas portal, konten hero beranda,
                                statistik wilayah, sejarah, visi-misi, perangkat
                                pemerintahan, potensi, dan kontak resmi{' '}
                                {profile.village_name}.
                            </p>
                            <p className="text-[11px] text-slate-500">
                                Diperbarui oleh{' '}
                                <span className="font-medium text-[#1B2434]">
                                    {profile.updater?.name ?? 'Sistem / Seeder'}
                                </span>{' '}
                                ({formatPortalDateTime(profile.updated_at)})
                                {profile.verifier &&
                                    ` • Verifikator: ${profile.verifier.name}`}
                            </p>
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setVerifyDialogOpen(true)}
                            className={
                                profile.is_verified
                                    ? 'shrink-0 border-amber-200 bg-amber-50/50 text-xs font-medium text-amber-800 hover:bg-amber-100/70'
                                    : 'shrink-0 border-emerald-200 bg-emerald-50/60 text-xs font-medium text-emerald-700 hover:bg-emerald-100/70'
                            }
                        >
                            {profile.is_verified ? (
                                <>
                                    <ShieldOff className="h-3.5 w-3.5" />
                                    Batalkan Verifikasi Resmi
                                </>
                            ) : (
                                <>
                                    <ShieldCheck className="h-3.5 w-3.5" />
                                    Tandai Terverifikasi Resmi
                                </>
                            )}
                        </Button>
                    </div>

                    <div className="mt-6 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                        <button
                            type="button"
                            onClick={() => setActiveTab('profile')}
                            className={cn(
                                'inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors',
                                activeTab === 'profile'
                                    ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                    : 'border-slate-200 bg-[#F7F8FA] text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]',
                            )}
                        >
                            <Globe className="h-3.5 w-3.5" />
                            Profil &amp; Pengaturan Portal
                        </button>

                        <button
                            type="button"
                            onClick={() => setActiveTab('officials')}
                            className={cn(
                                'inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors',
                                activeTab === 'officials'
                                    ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                    : 'border-slate-200 bg-[#F7F8FA] text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]',
                            )}
                        >
                            <Users className="h-3.5 w-3.5" />
                            Perangkat Desa ({activeOfficialsCount})
                        </button>

                        <button
                            type="button"
                            onClick={() => setActiveTab('potentials')}
                            className={cn(
                                'inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition-colors',
                                activeTab === 'potentials'
                                    ? 'border-[#2750B4] bg-[#2750B4] text-white'
                                    : 'border-slate-200 bg-[#F7F8FA] text-[#1B2434] hover:border-[#2750B4]/40 hover:bg-[#EAF0FF]/60 hover:text-[#2750B4]',
                            )}
                        >
                            <Compass className="h-3.5 w-3.5" />
                            Potensi Desa ({activePotentialsCount})
                        </button>
                    </div>
                </section>

                {activeTab === 'profile' && (
                    <ProfileSettingsForm profile={profile} />
                )}

                {activeTab === 'officials' && (
                    <OfficialsManager
                        officials={officials}
                        categories={officialCategories}
                    />
                )}

                {activeTab === 'potentials' && (
                    <PotentialsManager
                        potentials={potentials}
                        sourceTypes={potentialSourceTypes}
                        activityStatuses={potentialActivityStatuses}
                    />
                )}
            </div>

            <Dialog
                open={verifyDialogOpen}
                onOpenChange={(open) => {
                    if (!open && !isVerifying) {
                        setVerifyDialogOpen(false);
                    }
                }}
            >
                <DialogContent className="border-slate-200 bg-white font-['Poppins',sans-serif] sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="text-base font-semibold text-[#1B2434]">
                            {profile.is_verified
                                ? 'Batalkan Status Verifikasi Profil'
                                : 'Verifikasi Resmi Profil Desa'}
                        </DialogTitle>
                        <DialogDescription className="text-xs leading-relaxed text-slate-600">
                            {profile.is_verified
                                ? 'Profil akan dikembalikan menjadi status placeholder / menunggu verifikasi resmi.'
                                : 'Pastikan alamat, kontak, dan informasi desa sudah sesuai sebelum menandai profil sebagai terverifikasi resmi.'}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2 sm:justify-end">
                        <Button
                            type="button"
                            variant="outline"
                            disabled={isVerifying}
                            onClick={() => setVerifyDialogOpen(false)}
                            className="border-slate-200 text-xs"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={isVerifying}
                            onClick={handleConfirmProfileVerification}
                            className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E4094]"
                        >
                            {isVerifying
                                ? 'Memproses...'
                                : profile.is_verified
                                  ? 'Batalkan Verifikasi'
                                  : 'Verifikasi Resmi'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

PortalSettingsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: adminDashboard(),
        },
        {
            title: 'Pengaturan Website',
            href: portalSettingsEdit(),
        },
    ],
};
