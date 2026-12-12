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
            className="relative z-10 overflow-x-clip bg-[#0B1736] text-white"
        >
            {/* Full-Width Art-Directed Hero Background */}
            {customHeroUrl ? (
                <div
                    aria-hidden="true"
                    className="absolute inset-0 bg-cover bg-center bg-no-repeat"
                    style={{ backgroundImage: `url(${customHeroUrl})` }}
                />
            ) : (
                <picture
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 block h-full w-full"
                >
                    <source
                        media="(min-width: 1024px)"
                        srcSet={HERO_DESKTOP_IMAGE}
                    />
                    <img
                        src={HERO_MOBILE_IMAGE}
                        alt=""
                        className="h-full w-full object-cover object-bottom lg:object-right"
                    />
                </picture>
            )}

            {/* Balanced Navy/Blue Overlay for Contrast Without Obscuring Main Village Signage */}
            <div
                aria-hidden="true"
                className={
                    customHeroUrl
                        ? 'absolute inset-0 bg-gradient-to-r from-[#0B1736]/85 via-[#0F1D3D]/70 to-[#163172]/45'
                        : 'absolute inset-0 bg-gradient-to-b from-[#0B1736]/75 via-[#0B1736]/25 to-transparent lg:bg-gradient-to-r lg:from-[#0B1736]/85 lg:via-[#0F1D3D]/35 lg:to-transparent'
                }
            />

            {/* Hero Content */}
            <div className="relative mx-auto flex min-h-[700px] max-w-7xl flex-col justify-start px-4 pt-28 pb-68 sm:min-h-[760px] sm:px-6 sm:pt-36 sm:pb-80 lg:min-h-[660px] lg:justify-center lg:px-8 lg:pt-40 lg:pb-32">
                <div className="max-w-xl lg:max-w-[450px] xl:max-w-lg 2xl:max-w-xl">
                    <p className="text-xs font-semibold tracking-[0.18em] text-[#AFC8FF] uppercase">
                        {profile.hero_subtitle}
                    </p>

                    <h1 className="mt-4 text-3xl leading-[1.15] font-bold tracking-[-0.025em] text-white sm:text-5xl lg:text-[3.35rem]">
                        {profile.hero_title}
                    </h1>

                    <p className="mt-5 max-w-xl text-sm leading-relaxed text-slate-200 sm:text-base lg:text-lg">
                        {profile.hero_description}
                    </p>

                    <div className="mt-8 flex flex-col gap-3.5 sm:flex-row sm:items-center">
                        <Link
                            href={layananIndex()}
                            className="inline-flex items-center justify-center gap-2 rounded-md bg-[#2750B4] px-6 py-3.5 text-sm font-semibold text-white transition-colors hover:bg-[#1E3F91]"
                        >
                            Jelajahi Layanan
                            <ArrowRight className="h-4 w-4" />
                        </Link>
                        <Link
                            href={profilDesa()}
                            className="inline-flex items-center justify-center rounded-md border border-white/45 bg-[#0B1736]/65 px-6 py-3.5 text-sm font-semibold text-white backdrop-blur-xs transition-colors hover:border-white/75 hover:bg-[#0B1736]/80"
                        >
                            Kenali Desa Kami
                        </Link>
                    </div>
                </div>
            </div>

            {/* Ground Only the Lowest Grass Edge of the Hero Photo into Hero Navy (No White Fog) */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 bottom-0 h-8 sm:h-10 lg:h-14"
                style={{
                    background:
                        'linear-gradient(to bottom, rgba(11, 23, 54, 0) 0%, rgba(11, 23, 54, 0.58) 58%, #0B1736 100%)',
                }}
            />

            {/* Downward Navy-to-Transparent Transition Flowing Over #F7F8FA */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-0 top-full -mt-px h-24 sm:h-28 lg:h-32"
                style={{
                    background:
                        'linear-gradient(to bottom, #0B1736 0%, rgba(11, 23, 54, 0.88) 28%, rgba(15, 29, 61, 0.45) 64%, rgba(15, 29, 61, 0) 100%)',
                }}
            />
        </section>
    );
}
