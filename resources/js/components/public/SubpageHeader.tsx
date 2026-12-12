import { Link } from '@inertiajs/react';
import type { RouteDefinition } from '@/wayfinder';

export interface BreadcrumbItem {
    label: string;
    href?: string | RouteDefinition<'get'>;
}

export type SubpageHeroVariant =
    | 'default'
    | 'government'
    | 'news'
    | 'agenda'
    | 'service'
    | 'umkm'
    | 'assistant';

interface SubpageHeaderProps {
    breadcrumbs: BreadcrumbItem[];
    label: string;
    title: string;
    description?: string;
    variant?: SubpageHeroVariant;
    children?: React.ReactNode;
    className?: string;
}

function HeroGeometricAccent({ variant }: { variant: SubpageHeroVariant }) {
    if (variant === 'government') {
        return (
            <>
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-24 -right-16 h-72 w-72 rounded-full border border-[#2750B4]/12"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-12 -right-4 h-48 w-48 rounded-full border border-[#0F1D3D]/8"
                />
            </>
        );
    }

    if (variant === 'news' || variant === 'service') {
        return (
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-y-0 right-0 w-1/2 bg-[linear-gradient(to_right,rgba(39,80,180,0.055)_1px,transparent_1px),linear-gradient(to_bottom,rgba(39,80,180,0.055)_1px,transparent_1px)] [mask-image:radial-gradient(ellipse_at_85%_45%,black_20%,transparent_75%)] bg-[size:32px_32px]"
            />
        );
    }

    if (variant === 'agenda') {
        return (
            <>
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -right-20 -bottom-24 h-64 w-64 rounded-full bg-[#2750B4]/[0.06]"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-16 right-20 h-40 w-40 rounded-full border border-[#2750B4]/12"
                />
            </>
        );
    }

    if (variant === 'umkm') {
        return (
            <>
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute top-6 -right-10 h-44 w-44 rotate-12 rounded-3xl border border-[#2750B4]/12 bg-white/25"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -right-4 bottom-2 h-28 w-28 -rotate-6 rounded-2xl border border-[#0F1D3D]/8"
                />
            </>
        );
    }

    if (variant === 'assistant') {
        return (
            <>
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_86%_38%,rgba(39,80,180,0.14)_0%,rgba(15,29,61,0.04)_42%,transparent_70%)]"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute top-1/2 right-8 h-56 w-56 -translate-y-1/2 rounded-full border border-[#2750B4]/12"
                />
            </>
        );
    }

    return (
        <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-20 -right-14 h-60 w-60 rounded-full border border-[#2750B4]/10"
        />
    );
}

export default function SubpageHeader({
    breadcrumbs,
    label,
    title,
    description,
    variant = 'default',
    children,
    className = '',
}: SubpageHeaderProps) {
    return (
        <section
            className={`relative overflow-hidden border-y border-[#C7D7FA]/85 bg-gradient-to-br from-[#E8EEFC] via-[#DCE7FF]/80 to-[#EFF4FF] ${className}`}
        >
            {/* Soft Navy/Blue Corner Wash */}
            <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(39,80,180,0.11)_0%,rgba(15,29,61,0.04)_46%,transparent_74%)]"
            />
            <HeroGeometricAccent variant={variant} />

            <div className="relative mx-auto max-w-7xl px-4 py-10 sm:px-6 sm:py-13 lg:px-8 lg:py-14">
                <nav
                    aria-label="Breadcrumb"
                    className="flex flex-wrap items-center gap-2 text-xs font-medium text-[#0F1D3D]/65"
                >
                    {breadcrumbs.map((item, index) => {
                        const isLast = index === breadcrumbs.length - 1;

                        return (
                            <span
                                key={`${item.label}-${index}`}
                                className="inline-flex items-center gap-2"
                            >
                                {index > 0 && (
                                    <span
                                        aria-hidden="true"
                                        className="text-[#2750B4]/45"
                                    >
                                        /
                                    </span>
                                )}
                                {item.href && !isLast ? (
                                    <Link
                                        href={item.href}
                                        className="transition-colors hover:text-[#2750B4]"
                                    >
                                        {item.label}
                                    </Link>
                                ) : (
                                    <span
                                        className={
                                            isLast
                                                ? 'font-semibold text-[#0F1D3D]'
                                                : ''
                                        }
                                    >
                                        {item.label}
                                    </span>
                                )}
                            </span>
                        );
                    })}
                </nav>

                <div className="mt-5 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                    <div className="max-w-3xl">
                        <p className="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.18em] text-[#2750B4] uppercase">
                            <span
                                aria-hidden="true"
                                className="h-0.5 w-4 rounded-full bg-[#2750B4]"
                            />
                            <span>{label}</span>
                        </p>
                        <h1 className="mt-2.5 text-3xl leading-[1.15] font-bold tracking-[-0.025em] text-[#0F1D3D] sm:text-4xl lg:text-[2.65rem]">
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-3.5 max-w-2xl text-sm leading-relaxed text-[#1B2434]/80 sm:text-base">
                                {description}
                            </p>
                        )}
                    </div>

                    {children && <div className="shrink-0">{children}</div>}
                </div>
            </div>
        </section>
    );
}
