import { Link, usePage } from '@inertiajs/react';
import { Bot, Menu, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { PepePortLogoMark, PublicMediaImage } from '@/components/public';
import {
    extractPathname,
    isPublicNavActive,
    notifyUpcomingPage,
    publicNavItems,
    type PublicNavItem,
} from '@/lib/public-navigation';
import { home } from '@/routes';
import type { User } from '@/types/auth';

interface NavbarProps {
    user?: User | null;
    isPepeBotOpen?: boolean;
    onOpenPepeBot?: () => void;
}

export default function Navbar({
    user: _user,
    isPepeBotOpen = false,
    onOpenPepeBot,
}: NavbarProps) {
    const { url, props } = usePage();
    const portalName = props.portal?.portal_name || 'PepePort';
    const logoUrl = props.portal?.logo_url ?? null;
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);
    const [isScrolled, setIsScrolled] = useState(false);

    const pathname = extractPathname(url);
    const isHome = pathname === '/';
    const isGlassTop = isHome && !isScrolled;

    const centerNavItems = publicNavItems.filter(
        (item) => item.key !== 'pepebot',
    );
    const pepebotNavItem = publicNavItems.find(
        (item) => item.key === 'pepebot',
    );
    const isPepebotActive =
        isPepeBotOpen ||
        (pepebotNavItem
            ? isPublicNavActive(pathname, pepebotNavItem.matchPrefix)
            : false);

    useEffect(() => {
        setMobileMenuOpen(false);
    }, [url]);

    useEffect(() => {
        const handleScroll = () => {
            const scrolled = window.scrollY > 24;
            setIsScrolled((prev) => (prev !== scrolled ? scrolled : prev));
        };

        handleScroll();
        window.addEventListener('scroll', handleScroll, { passive: true });

        return () => {
            window.removeEventListener('scroll', handleScroll);
        };
    }, [url]);

    const getNavLinkClass = (isActive: boolean) => {
        const base =
            'whitespace-nowrap rounded-full px-3.5 py-1.5 text-[13px] transition-all duration-200';

        if (isGlassTop) {
            return isActive
                ? `${base} bg-white/22 font-semibold text-white shadow-2xs ring-1 ring-white/30`
                : `${base} font-medium text-white/90 hover:bg-white/12 hover:text-white`;
        }

        return isActive
            ? `${base} bg-[#2750B4] font-semibold text-white shadow-2xs`
            : `${base} font-medium text-[#1B2434]/85 hover:bg-[#EAF0FF]/75 hover:text-[#2750B4]`;
    };

    const getMobileLinkClass = (isActive: boolean) => {
        const base =
            'flex items-center justify-between rounded-2xl px-4 py-2.5 text-left text-sm transition-colors';

        if (isGlassTop) {
            return isActive
                ? `${base} bg-white/20 font-semibold text-white ring-1 ring-white/25`
                : `${base} font-medium text-white/90 hover:bg-white/10 hover:text-white`;
        }

        return isActive
            ? `${base} bg-[#EAF0FF] font-semibold text-[#2750B4]`
            : `${base} font-medium text-[#1B2434] hover:bg-slate-100/80 hover:text-[#2750B4]`;
    };

    const renderNavItem = (item: PublicNavItem, isMobile = false) => {
        const isActive = isPublicNavActive(pathname, item.matchPrefix);
        const className = isMobile
            ? getMobileLinkClass(isActive)
            : getNavLinkClass(isActive);

        if (item.href) {
            return (
                <Link
                    key={item.key}
                    href={item.href}
                    onClick={
                        isMobile ? () => setMobileMenuOpen(false) : undefined
                    }
                    className={className}
                    aria-current={isActive ? 'page' : undefined}
                >
                    <span>{item.label}</span>
                </Link>
            );
        }

        return (
            <button
                key={item.key}
                type="button"
                onClick={() => {
                    notifyUpcomingPage(item.label);
                    if (isMobile) {
                        setMobileMenuOpen(false);
                    }
                }}
                className={`${className} cursor-pointer`}
                title={`Halaman ${item.label} segera hadir`}
            >
                <span>{item.label}</span>
            </button>
        );
    };

    const capsuleClasses = isGlassTop
        ? 'border-white/25 bg-[#0B1736]/55 text-white shadow-[0_12px_32px_-8px_rgba(8,18,46,0.45)]'
        : 'border-[#0F1D3D]/10 bg-white/80 text-[#0F1D3D] shadow-[0_12px_32px_-8px_rgba(15,29,61,0.12),0_2px_8px_-2px_rgba(15,29,61,0.06)]';

    const pepebotButtonClass = isGlassTop
        ? isPepebotActive
            ? 'bg-white text-[#0F1D3D] shadow-sm ring-2 ring-white/50'
            : 'border border-white/25 bg-[#2750B4]/90 text-white shadow-xs hover:bg-[#2750B4]'
        : isPepebotActive
          ? 'bg-[#0F1D3D] text-white shadow-sm ring-2 ring-[#2750B4]/30'
          : 'bg-[#2750B4] text-white shadow-xs hover:bg-[#1E3F91]';

    return (
        <header className="pointer-events-none fixed inset-x-0 top-3 z-50 px-3 sm:top-4 sm:px-6 lg:px-8">
            <div className="pointer-events-auto mx-auto max-w-6xl">
                {/* Floating Pill Capsule */}
                <div
                    className={`flex h-14 items-center justify-between gap-3 rounded-full border px-3.5 backdrop-blur-xl transition-all duration-300 ease-out sm:h-[3.75rem] sm:px-5 ${capsuleClasses}`}
                >
                    {/* Left: Logo PepePort */}
                    <Link
                        href={home()}
                        className="group flex shrink-0 items-center gap-2.5 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-[#2750B4]"
                    >
                        <PublicMediaImage
                            src={logoUrl}
                            alt={portalName}
                            className={`h-8 w-8 rounded-lg object-cover transition-colors duration-300 ${
                                isGlassTop
                                    ? 'border border-white/30 bg-white/15'
                                    : 'border border-slate-200 bg-white'
                            }`}
                            fallback={
                                <span
                                    className={`flex h-8 w-8 items-center justify-center rounded-lg p-1 transition-all duration-300 ${
                                        isGlassTop
                                            ? 'bg-white/10 ring-1 ring-white/25'
                                            : 'bg-[#EAF0FF]/75 ring-1 ring-[#2750B4]/15'
                                    }`}
                                >
                                    <PepePortLogoMark
                                        variant={isGlassTop ? 'white' : 'color'}
                                        className="h-full w-full transition-transform duration-200 group-hover:scale-105"
                                    />
                                </span>
                            }
                        />
                        <span
                            className={`text-sm font-bold tracking-tight transition-colors duration-300 sm:text-base ${
                                isGlassTop ? 'text-white' : 'text-[#0F1D3D]'
                            }`}
                        >
                            {portalName}
                        </span>
                    </Link>

                    {/* Center: Main Navigation */}
                    <nav
                        aria-label="Navigasi Utama"
                        className="hidden items-center justify-center gap-1 lg:flex xl:gap-1.5"
                    >
                        {centerNavItems.map((item) =>
                            renderNavItem(item, false),
                        )}
                    </nav>

                    {/* Right: PepeBot Action & Mobile Hamburger */}
                    <div className="flex shrink-0 items-center gap-2">
                        {pepebotNavItem &&
                            (onOpenPepeBot ? (
                                <button
                                    type="button"
                                    onClick={onOpenPepeBot}
                                    aria-haspopup="dialog"
                                    aria-expanded={isPepeBotOpen}
                                    className={`hidden cursor-pointer items-center gap-1.5 rounded-full px-4 py-2 text-[13px] font-semibold transition-all duration-200 lg:inline-flex ${pepebotButtonClass}`}
                                >
                                    <Bot className="h-3.5 w-3.5 shrink-0" />
                                    <span>{pepebotNavItem.label}</span>
                                </button>
                            ) : (
                                pepebotNavItem.href && (
                                    <Link
                                        href={pepebotNavItem.href}
                                        aria-current={
                                            isPepebotActive ? 'page' : undefined
                                        }
                                        className={`hidden items-center gap-1.5 rounded-full px-4 py-2 text-[13px] font-semibold transition-all duration-200 lg:inline-flex ${pepebotButtonClass}`}
                                    >
                                        <Bot className="h-3.5 w-3.5 shrink-0" />
                                        <span>{pepebotNavItem.label}</span>
                                    </Link>
                                )
                            ))}

                        <button
                            type="button"
                            onClick={() => setMobileMenuOpen((prev) => !prev)}
                            className={`inline-flex h-9 w-9 items-center justify-center rounded-full transition-colors duration-200 lg:hidden ${
                                isGlassTop
                                    ? 'bg-white/12 text-white hover:bg-white/20'
                                    : 'bg-slate-900/5 text-[#0F1D3D] hover:bg-[#EAF0FF] hover:text-[#2750B4]'
                            }`}
                            aria-label="Buka menu navigasi"
                            aria-expanded={mobileMenuOpen}
                        >
                            {mobileMenuOpen ? (
                                <X className="h-5 w-5" />
                            ) : (
                                <Menu className="h-5 w-5" />
                            )}
                        </button>
                    </div>
                </div>

                {/* Mobile Glassmorphism Dropdown Panel */}
                {mobileMenuOpen && (
                    <div
                        className={`mt-2.5 overflow-hidden rounded-3xl border p-3.5 backdrop-blur-xl transition-all duration-200 lg:hidden ${
                            isGlassTop
                                ? 'border-white/20 bg-[#0B1736]/85 text-white shadow-[0_18px_40px_-10px_rgba(8,18,46,0.55)]'
                                : 'border-[#0F1D3D]/12 bg-white/90 text-[#1B2434] shadow-[0_18px_40px_-10px_rgba(15,29,61,0.16)]'
                        }`}
                    >
                        <nav
                            aria-label="Navigasi Mobile"
                            className="flex flex-col gap-1"
                        >
                            {centerNavItems.map((item) =>
                                renderNavItem(item, true),
                            )}
                        </nav>

                        <div
                            className={`mt-3 flex flex-col gap-2 border-t pt-3 ${
                                isGlassTop
                                    ? 'border-white/15'
                                    : 'border-slate-200/80'
                            }`}
                        >
                            {pepebotNavItem &&
                                (onOpenPepeBot ? (
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setMobileMenuOpen(false);
                                            onOpenPepeBot();
                                        }}
                                        aria-haspopup="dialog"
                                        aria-expanded={isPepeBotOpen}
                                        className={`inline-flex cursor-pointer items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold transition-colors ${pepebotButtonClass}`}
                                    >
                                        <Bot className="h-4 w-4 shrink-0" />
                                        <span>
                                            Tanya {pepebotNavItem.label}
                                        </span>
                                    </button>
                                ) : (
                                    pepebotNavItem.href && (
                                        <Link
                                            href={pepebotNavItem.href}
                                            onClick={() =>
                                                setMobileMenuOpen(false)
                                            }
                                            aria-current={
                                                isPepebotActive
                                                    ? 'page'
                                                    : undefined
                                            }
                                            className={`inline-flex items-center justify-center gap-2 rounded-full px-4 py-2.5 text-sm font-semibold transition-colors ${pepebotButtonClass}`}
                                        >
                                            <Bot className="h-4 w-4 shrink-0" />
                                            <span>
                                                Tanya {pepebotNavItem.label}
                                            </span>
                                        </Link>
                                    )
                                ))}
                        </div>
                    </div>
                )}
            </div>
        </header>
    );
}
