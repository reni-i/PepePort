import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, ClipboardList, LogIn, ShieldCheck } from 'lucide-react';
import { dashboard as adminDashboard } from '@/routes/admin';
import {
    create as residentSubmissionCreate,
    index as residentSubmissionsIndex,
} from '@/routes/resident/submissions';

interface ServiceSubmissionCtaProps {
    serviceSlug: string;
    serviceTitle: string;
}

export function ServiceSubmissionCta({
    serviceSlug,
    serviceTitle,
}: ServiceSubmissionCtaProps) {
    const { auth } = usePage().props;
    const user = auth?.user ?? null;

    if (user && user.role === 'admin') {
        return (
            <div className="mt-6 rounded-xl border border-slate-200 bg-white p-4">
                <div className="flex items-start gap-2.5">
                    <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0 text-[#2750B4]" />
                    <div className="space-y-2">
                        <p className="text-xs font-semibold text-[#1B2434]">
                            Akun Petugas / Administrator
                        </p>
                        <p className="text-xs leading-relaxed text-slate-600">
                            Pengajuan layanan daring khusus digunakan oleh akun
                            warga. Akun admin bertugas mengelola katalog dan
                            pemeriksaan layanan.
                        </p>
                        <Link
                            href={adminDashboard()}
                            className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                        >
                            Buka Dashboard Admin
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        );
    }

    if (user && user.role === 'warga') {
        return (
            <div className="mt-6 rounded-xl border border-[#2750B4]/25 bg-[#EAF0FF]/65 p-4">
                <p className="text-xs font-bold text-[#0F1D3D]">
                    Ajukan Layanan Secara Daring
                </p>
                <p className="mt-1 text-xs leading-relaxed text-slate-700">
                    Lengkapi formulir permohonan dan unggah dokumen persyaratan
                    untuk{' '}
                    <span className="font-semibold text-[#1B2434]">
                        {serviceTitle}
                    </span>
                    .
                </p>
                <div className="mt-3.5 flex flex-col gap-2">
                    <Link
                        href={residentSubmissionCreate(serviceSlug)}
                        className="inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#2750B4] px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                    >
                        Ajukan Layanan Sekarang
                        <ArrowRight className="h-3.5 w-3.5" />
                    </Link>
                    <Link
                        href={residentSubmissionsIndex()}
                        className="inline-flex w-full items-center justify-center gap-1.5 rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-[#1B2434] transition-colors hover:border-[#2750B4] hover:text-[#2750B4]"
                    >
                        <ClipboardList className="h-3.5 w-3.5" />
                        Lihat Pengajuan Saya
                    </Link>
                </div>
            </div>
        );
    }

    return (
        <div className="mt-6 rounded-xl border border-[#2750B4]/25 bg-[#EAF0FF]/65 p-4">
            <p className="text-xs font-bold text-[#0F1D3D]">
                Ajukan Layanan Ini Secara Daring
            </p>
            <p className="mt-1 text-xs leading-relaxed text-slate-700">
                Masuk dengan akun warga terverifikasi untuk mengisi formulir dan
                memantau perkembangan pengajuan Anda.
            </p>
            <Link
                href={residentSubmissionCreate(serviceSlug)}
                className="mt-3.5 inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#2750B4] px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-[#1E3F91]"
            >
                <LogIn className="h-3.5 w-3.5" />
                Masuk &amp; Ajukan Layanan
            </Link>
        </div>
    );
}
