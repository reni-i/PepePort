import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    Bot,
    CalendarDays,
    ClipboardList,
    ExternalLink,
    Home,
    Landmark,
    Newspaper,
    ShieldCheck,
    UserCog,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, home, profilDesa } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as beritaIndex } from '@/routes/berita';
import { index as kegiatanIndex } from '@/routes/kegiatan';
import { index as layananIndex } from '@/routes/layanan';
import { index as pepebotIndex } from '@/routes/pepebot';
import { edit as profileEdit } from '@/routes/profile';

const PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

export default function Dashboard() {
    const { auth } = usePage().props;
    const user = auth?.user;
    const isAdmin = user?.role === 'admin';

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4 font-['Poppins',sans-serif] sm:p-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-md bg-[#EAF0FF] px-2.5 py-1 text-[11px] font-semibold text-[#2750B4]">
                                {isAdmin ? 'Akun Petugas Desa' : 'Portal Warga'}
                            </span>
                            <h1 className="text-xl font-bold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Selamat Datang, {user?.name ?? 'Pengguna'}
                            </h1>
                            <p className="max-w-2xl text-xs leading-relaxed text-slate-600 sm:text-sm">
                                {isAdmin
                                    ? 'Anda masuk menggunakan akun administrator. Kelola layanan dan data desa melalui Panel Admin.'
                                    : 'Akses informasi resmi Desa Pepe, daftar persyaratan layanan administrasi desa, panduan Adminduk melalui PLAVON, berita, kegiatan, dan asisten PepeBot.'}
                            </p>
                        </div>

                        <div className="flex shrink-0 flex-wrap gap-2">
                            {isAdmin ? (
                                <Button
                                    asChild
                                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                >
                                    <Link href={adminDashboard()}>
                                        <ShieldCheck className="h-4 w-4" />
                                        Buka Panel Admin
                                    </Link>
                                </Button>
                            ) : (
                                <Button
                                    asChild
                                    className="bg-[#2750B4] text-xs font-semibold text-white hover:bg-[#1E3F91]"
                                >
                                    <Link href={layananIndex()}>
                                        <ClipboardList className="h-4 w-4" />
                                        Lihat Katalog Layanan
                                    </Link>
                                </Button>
                            )}
                            <Button
                                asChild
                                variant="outline"
                                className="border-slate-200 bg-white text-xs font-medium text-[#1B2434]"
                            >
                                <Link href={home()}>
                                    <Home className="h-4 w-4" />
                                    Beranda Desa
                                </Link>
                            </Button>
                        </div>
                    </div>
                </section>

                <div className="grid gap-4 md:grid-cols-3">
                    {isAdmin && (
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <ShieldCheck className="h-5 w-5" />
                                </div>
                                <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                    Panel Administrasi Desa
                                </h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                    Akses dashboard pengelolaan portal, katalog
                                    layanan, dan basis pengetahuan PepeBot.
                                </p>
                            </div>
                            <Link
                                href={adminDashboard()}
                                className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                            >
                                Masuk ke Panel Admin
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    )}

                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                        <div>
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                <ClipboardList className="h-5 w-5" />
                            </div>
                            <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                Katalog Layanan Desa
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                Pelajari persyaratan dan alur layanan
                                administrasi sebelum mengurusnya langsung di
                                Kantor Desa Pepe.
                            </p>
                        </div>
                        <Link
                            href={layananIndex()}
                            className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                        >
                            Lihat Katalog Layanan
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    {!isAdmin && (
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <ExternalLink className="h-5 w-5" />
                                </div>
                                <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                    Panduan Adminduk via PLAVON
                                </h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                    Pengajuan KK, KTP, pindah domisili, akta,
                                    dan KIA dilakukan mandiri melalui portal
                                    resmi PLAVON Disdukcapil Sidoarjo.
                                </p>
                            </div>
                            <a
                                href={PLAVON_URL}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                            >
                                Buka PLAVON Sidoarjo
                                <ExternalLink className="h-3.5 w-3.5" />
                            </a>
                        </div>
                    )}

                    {!isAdmin && (
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <Landmark className="h-5 w-5" />
                                </div>
                                <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                    Profil Desa Pepe
                                </h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                    Lihat informasi wilayah, sejarah, visi dan
                                    misi, tata kelola desa, serta lokasi Kantor
                                    Desa Pepe.
                                </p>
                            </div>
                            <Link
                                href={profilDesa()}
                                className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                            >
                                Buka Profil Desa
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    )}

                    {!isAdmin && (
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <Newspaper className="h-5 w-5" />
                                </div>
                                <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                    Berita &amp; Kegiatan Desa
                                </h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                    Ikuti publikasi kabar desa, pengumuman
                                    resmi, serta jadwal agenda kegiatan
                                    masyarakat.
                                </p>
                            </div>
                            <div className="mt-4 flex flex-wrap items-center gap-4">
                                <Link
                                    href={beritaIndex()}
                                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                                >
                                    Berita Desa
                                    <ArrowRight className="h-3.5 w-3.5" />
                                </Link>
                                <Link
                                    href={kegiatanIndex()}
                                    className="inline-flex items-center gap-1.5 text-xs font-semibold text-[#0F1D3D] hover:text-[#2750B4]"
                                >
                                    <CalendarDays className="h-3.5 w-3.5" />
                                    Kegiatan
                                </Link>
                            </div>
                        </div>
                    )}

                    {!isAdmin && (
                        <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                            <div>
                                <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                    <Bot className="h-5 w-5" />
                                </div>
                                <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                    Asisten Informasi PepeBot
                                </h2>
                                <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                    Tanyakan panduan persyaratan layanan,
                                    informasi profil desa, dan direktori portal
                                    melalui asisten virtual.
                                </p>
                            </div>
                            <Link
                                href={pepebotIndex()}
                                className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                            >
                                Buka PepeBot
                                <ArrowRight className="h-3.5 w-3.5" />
                            </Link>
                        </div>
                    )}

                    <div className="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                        <div>
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-[#EAF0FF] text-[#2750B4]">
                                <UserCog className="h-5 w-5" />
                            </div>
                            <h2 className="mt-4 text-sm font-bold text-[#0F1D3D]">
                                Pengaturan Akun
                            </h2>
                            <p className="mt-1 text-xs leading-relaxed text-slate-600">
                                Perbarui nama profil, alamat email, kata sandi,
                                maupun pengamanan akun Anda.
                            </p>
                        </div>
                        <Link
                            href={profileEdit()}
                            className="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-[#2750B4] hover:text-[#1E3F91]"
                        >
                            Kelola Profil &amp; Keamanan
                            <ArrowRight className="h-3.5 w-3.5" />
                        </Link>
                    </div>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
