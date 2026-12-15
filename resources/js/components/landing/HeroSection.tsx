import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { profilDesa } from '@/routes';
import { index as layananIndex } from '@/routes/layanan';
import type { HomeProfileProps } from '@/types';

const HERO_DESKTOP_IMAGE = '/images/hero/hero-desktop.jpg';
const HERO_MOBILE_IMAGE = '/images/hero/hero-mobile.jpg';

interface HeroSectionProps {
    profile: HomeProfileProps;
}

export default function HeroSection({ profile }: HeroSectionProps) {
    const customHeroUrl = profile.hero_image_url;

    return (
        <section
            id="beranda"
            className="relative z-10 overflow-x-clip bg-[#0F1D3D] text-white sm:bg-[#0B1736]"
        >
            {/* Full-Width Art-Directed Hero Background (Tablet & Desktop) */}
            {customHeroUrl ? (
                <div
                    aria-hidden="true"
                    className="absolute inset-0 hidden bg-cover bg-center bg-no-repeat sm:block"
                    style={{ backgroundImage: `url(${customHeroUrl})` }}
                />
            ) : (
                <picture
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 hidden h-full w-full overflow-hidden sm:block"
                >
                    <source
                        media="(min-width: 640px)"
                        srcSet={HERO_DESKTOP_IMAGE}
                    />
                    <img
                        src={HERO_MOBILE_IMAGE}
                        alt=""
                        className="h-full w-full object-cover object-[88%_bottom] lg:object-right"
                    />
                </picture>
            )}

            {/* Balanced Navy/Blue Overlay for Contrast Without Obscuring Main Village Signage (Tablet & Desktop) */}
            <div
                aria-hidden="true"
                className={
                    customHeroUrl
                        ? 'absolute inset-0 hidden bg-gradient-to-r from-[#0B1736]/85 via-[#0F1D3D]/70 to-[#163172]/45 sm:block'
                        : 'absolute inset-0 hidden bg-gradient-to-r from-[#0B1736]/92 via-[#0F1D3D]/60 to-transparent sm:block lg:from-[#0B1736]/85 lg:via-[#0F1D3D]/35 lg:to-transparent'
                }
            />

            {/* Hero Content */}
            <div className="relative mx-auto flex max-w-7xl flex-col justify-start px-4 pt-24 pb-8 sm:px-6 sm:pt-32 sm:pb-16 md:pt-36 md:pb-20 lg:min-h-[660px] lg:justify-center lg:px-8 lg:pt-40 lg:pb-32">
                <div className="w-full max-w-xl sm:max-w-[380px] md:max-w-[420px] lg:max-w-[450px] xl:max-w-lg 2xl:max-w-xl">
                    <p className="text-xs font-semibold tracking-[0.18em] text-[#AFC8FF] uppercase">
                        {profile.hero_subtitle}
                    </p>

                    <h1 className="mt-2 text-[2rem] leading-[1.18] font-bold tracking-[-0.025em] text-white sm:mt-3 sm:text-[2.375rem] sm:leading-[1.15] md:text-[2.625rem] lg:mt-4 lg:text-[3.35rem]">
                        {profile.hero_title}
                    </h1>

                    {/* Standalone Village Office Photo on Mobile Only */}
                    <div className="mt-4 overflow-hidden rounded-xl border border-white/15 bg-[#0B1736] shadow-md sm:hidden">
                        <img
                            src={customHeroUrl ?? HERO_MOBILE_IMAGE}
                            alt="Kantor Desa Pepe"
                            className={
                                customHeroUrl
                                    ? 'aspect-[16/10] w-full object-cover object-center'
                                    : 'aspect-[16/10] w-full object-cover object-[50%_92%]'
                            }
                        />
                    </div>

                    <p className="mt-4 max-w-xl text-sm leading-relaxed text-slate-200 sm:mt-3.5 sm:text-[15px] md:text-base lg:mt-5 lg:text-lg">
                        {profile.hero_description}
                    </p>

                    <div className="mt-5 flex flex-col gap-2.5 sm:mt-6 sm:flex-row sm:items-center sm:gap-3 lg:mt-8 lg:gap-3.5">
                        <Link
                            href={layananIndex()}
                            className="inline-flex w-full items-center justify-center gap-2 rounded-md bg-[#2750B4] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#1E3F91] sm:w-auto sm:px-5 sm:py-3 lg:px-6 lg:py-3.5"
                        >
                            Jelajahi Layanan
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                        <Link
                            href={profilDesa()}
                            className="inline-flex w-full items-center justify-center rounded-md border border-white/45 bg-[#0B1736]/65 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-xs transition-colors hover:border-white/75 hover:bg-[#0B1736]/80 sm:w-auto sm:px-5 sm:py-3 lg:px-6 lg:py-3.5"
                        >
                            Kenali Desa Kami
                        </Link>
                    </div>
                </div>
            </div>

            {/* Ground Only the Lowest Grass Edge of the Hero Photo into Hero Navy (Tablet & Desktop) */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 bottom-0 hidden h-10 sm:block lg:h-14"
                style={{
                    background:
                        'linear-gradient(to bottom, rgba(11, 23, 54, 0) 0%, rgba(11, 23, 54, 0.58) 58%, #0B1736 100%)',
                }}
            />

            {/* Downward Navy-to-Transparent Transition Flowing Over #F7F8FA (Mobile) */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 top-full -mt-px h-14 sm:hidden"
                style={{
                    background:
                        'linear-gradient(to bottom, #0F1D3D 0%, rgba(15, 29, 61, 0.85) 32%, rgba(15, 29, 61, 0.4) 68%, rgba(15, 29, 61, 0) 100%)',
                }}
            />

            {/* Downward Navy-to-Transparent Transition Flowing Over #F7F8FA (Tablet & Desktop) */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 top-full -mt-px hidden h-28 sm:block lg:h-32"
                style={{
                    background:
                        'linear-gradient(to bottom, #0B1736 0%, rgba(11, 23, 54, 0.88) 28%, rgba(15, 29, 61, 0.45) 64%, rgba(15, 29, 61, 0) 100%)',
                }}
            />
        </section>
    );
}
