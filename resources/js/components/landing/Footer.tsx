import { Link, usePage } from '@inertiajs/react';
import { Clock, ExternalLink, Mail, MapPin, Phone } from 'lucide-react';
import { PepePortLogoMark, PublicMediaImage } from '@/components/public';
import { notifyUpcomingPage, publicNavItems } from '@/lib/public-navigation';
import { home, login } from '@/routes';

export default function Footer() {
    const { props } = usePage();
    const portalName = props.portal?.portal_name || 'PepePort';
    const portalTagline =
        props.portal?.portal_tagline || 'Smart Digital Village Portal';
    const villageName = props.portal?.village_name || 'Desa Pepe';
    const logoUrl = props.portal?.logo_url ?? null;
    const isVerified = Boolean(props.portal?.is_verified);
    const contact = props.portal?.contact;

    const hasVerifiedContact =
        isVerified &&
        Boolean(
            contact?.office_address ||
            contact?.service_hours ||
            contact?.official_phone ||
            contact?.official_email ||
            contact?.official_instagram,
        );

    return (
        <footer className="border-t border-white/10 bg-[#0A142B] text-slate-400">
            <div className="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div className="grid grid-cols-1 gap-10 md:grid-cols-12">
                    <div className="md:col-span-5">
                        <Link
                            href={home()}
                            className="group inline-flex items-center gap-2.5"
                        >
                            <PublicMediaImage
                                src={logoUrl}
                                alt={portalName}
                                className="h-8 w-8 rounded-lg border border-white/15 bg-white/10 object-cover"
                                fallback={
                                    <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 p-1 ring-1 ring-white/15">
                                        <PepePortLogoMark
                                            variant="white"
                                            className="h-full w-full"
                                        />
                                    </span>
                                }
                            />
                            <span className="text-base font-bold tracking-tight text-white">
                                {portalName}
                            </span>
                        </Link>
                        <p className="mt-1.5 text-xs font-medium text-slate-400">
                            {portalTagline} — {villageName}
                        </p>
                        <p className="mt-4 max-w-sm text-sm leading-relaxed text-slate-400">
                            Portal digital {villageName} yang menyajikan profil
                            desa, berita, agenda kegiatan, panduan layanan
                            administrasi, serta direktori produk UMKM.
                        </p>
                    </div>

                    <div className="md:col-span-3">
                        <h3 className="text-xs font-semibold tracking-wider text-white uppercase">
                            Navigasi Portal
                        </h3>
                        <ul className="mt-4 grid grid-cols-2 gap-x-6 gap-y-2.5 text-sm sm:grid-cols-1">
                            {publicNavItems.map((item) => (
                                <li key={item.key}>
                                    {item.href ? (
                                        <Link
                                            href={item.href}
                                            className="transition-colors hover:text-white"
                                        >
                                            {item.label}
                                        </Link>
                                    ) : (
                                        <button
                                            type="button"
                                            onClick={() =>
                                                notifyUpcomingPage(item.label)
                                            }
                                            className="inline-flex cursor-pointer items-center gap-1.5 text-left text-slate-400 transition-colors hover:text-white"
                                            title={`Halaman ${item.label} segera hadir`}
                                        >
                                            <span>{item.label}</span>
                                            <span className="text-[10px] text-slate-500">
                                                (Segera)
                                            </span>
                                        </button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </div>

                    <div className="md:col-span-4">
                        <h3 className="text-xs font-semibold tracking-wider text-white uppercase">
                            Informasi Resmi
                        </h3>

                        {hasVerifiedContact && contact ? (
                            <div className="mt-4 space-y-2.5 text-sm leading-relaxed text-slate-300">
                                <p className="text-xs font-semibold text-white">
                                    Kantor Pemerintah {villageName}
                                </p>
                                {contact.office_address && (
                                    <p className="flex items-start gap-2 text-xs text-slate-300">
                                        <MapPin className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#93B4FF]" />
                                        <span>{contact.office_address}</span>
                                    </p>
                                )}
                                {contact.service_hours && (
                                    <p className="flex items-start gap-2 text-xs text-slate-300">
                                        <Clock className="mt-0.5 h-3.5 w-3.5 shrink-0 text-[#93B4FF]" />
                                        <span>{contact.service_hours}</span>
                                    </p>
                                )}
                                {contact.official_phone && (
                                    <p className="flex items-center gap-2 text-xs text-slate-300">
                                        <Phone className="h-3.5 w-3.5 shrink-0 text-[#93B4FF]" />
                                        <span>{contact.official_phone}</span>
                                    </p>
                                )}
                                {contact.official_email && (
                                    <p className="flex items-center gap-2 text-xs text-slate-300">
                                        <Mail className="h-3.5 w-3.5 shrink-0 text-[#93B4FF]" />
                                        <span>{contact.official_email}</span>
                                    </p>
                                )}
                                {contact.official_instagram && (
                                    <p className="flex items-center gap-2 text-xs text-slate-300">
                                        <ExternalLink className="h-3.5 w-3.5 shrink-0 text-[#93B4FF]" />
                                        <a
                                            href={contact.official_instagram}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="underline decoration-white/30 underline-offset-2 hover:text-white"
                                        >
                                            Instagram @pemdes_pepe
                                        </a>
                                    </p>
                                )}
                            </div>
                        ) : (
                            <p className="mt-4 text-sm leading-relaxed text-slate-400">
                                {isVerified
                                    ? `Alamat kantor desa dan kontak resmi ${villageName} belum tersedia di portal.`
                                    : `Alamat kantor desa, kontak resmi, serta data statistik ${villageName} akan ditampilkan setelah verifikasi data resmi perangkat desa selesai dilakukan.`}
                            </p>
                        )}
                    </div>
                </div>

                <div className="mt-10 flex flex-col justify-between gap-3 border-t border-white/10 pt-6 text-xs text-slate-500 sm:flex-row sm:items-center">
                    <p>
                        &copy; {new Date().getFullYear()} {portalName} —{' '}
                        {portalTagline}.
                    </p>
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <p>
                            Informasi {portalName} disajikan berdasarkan data
                            terverifikasi dan sumber resmi {villageName}.
                        </p>
                        <span
                            aria-hidden="true"
                            className="hidden text-slate-700 sm:inline"
                        >
                            &middot;
                        </span>
                        <Link
                            href={login()}
                            className="text-slate-400 underline-offset-4 transition-colors hover:text-white hover:underline"
                        >
                            Login Admin
                        </Link>
                    </div>
                </div>
            </div>
        </footer>
    );
}
