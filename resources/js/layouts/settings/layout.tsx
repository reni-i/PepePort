import { Link, usePage } from '@inertiajs/react';
import { ShieldCheck, UserCheck, UserCog } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const starterSidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: edit(),
        icon: null,
    },
    {
        title: 'Security',
        href: editSecurity(),
        icon: null,
    },
    {
        title: 'Appearance',
        href: editAppearance(),
        icon: null,
    },
];

const adminSettingsNavItems: NavItem[] = [
    {
        title: 'Profil',
        href: edit(),
        icon: UserCheck,
    },
    {
        title: 'Keamanan',
        href: editSecurity(),
        icon: ShieldCheck,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { auth } = usePage().props;
    const isAdmin = auth?.user?.role === 'admin';

    if (isAdmin) {
        return (
            <div className="space-y-6">
                <section className="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                        <div className="space-y-1.5">
                            <span className="inline-flex items-center gap-1.5 rounded-full bg-[#EAF0FF] px-3 py-1 text-[11px] font-semibold text-[#2750B4]">
                                <UserCog className="h-3.5 w-3.5" />
                                Akun Administrator
                            </span>
                            <h1 className="text-xl font-semibold tracking-tight text-[#0F1D3D] sm:text-2xl">
                                Pengaturan Akun
                            </h1>
                            <p className="max-w-2xl text-sm text-slate-600">
                                Kelola informasi profil dan keamanan akun
                                administrator.
                            </p>
                        </div>

                        <nav
                            aria-label="Navigasi Pengaturan Akun"
                            className="inline-flex w-full items-center gap-1.5 rounded-xl border border-slate-200 bg-[#F7F8FA] p-1 sm:w-auto"
                        >
                            {adminSettingsNavItems.map((item) => {
                                const active = isCurrentOrParentUrl(item.href);
                                const Icon = item.icon;

                                return (
                                    <Link
                                        key={toUrl(item.href)}
                                        href={item.href}
                                        className={cn(
                                            'inline-flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition-colors sm:flex-initial',
                                            active
                                                ? 'bg-[#2750B4] text-white shadow-2xs'
                                                : 'text-slate-600 hover:bg-white hover:text-[#0F1D3D]',
                                        )}
                                    >
                                        {Icon && (
                                            <Icon className="h-3.5 w-3.5" />
                                        )}
                                        {item.title}
                                    </Link>
                                );
                            })}
                        </nav>
                    </div>
                </section>

                <div className="space-y-6">{children}</div>
            </div>
        );
    }

    return (
        <div className="px-4 py-6">
            <Heading
                title="Settings"
                description="Manage your profile and account settings"
            />

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="flex flex-col space-y-1 space-x-0"
                        aria-label="Settings"
                    >
                        {starterSidebarNavItems.map((item, index) => (
                            <Button
                                key={`${toUrl(item.href)}-${index}`}
                                size="sm"
                                variant="ghost"
                                asChild
                                className={cn('w-full justify-start', {
                                    'bg-muted': isCurrentOrParentUrl(item.href),
                                })}
                            >
                                <Link href={item.href}>
                                    {item.icon && (
                                        <item.icon className="h-4 w-4" />
                                    )}
                                    {item.title}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </aside>

                <Separator className="my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
