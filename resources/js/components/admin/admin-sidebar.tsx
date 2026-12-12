import { Link, usePage, type InertiaLinkProps } from '@inertiajs/react';
import {
    Bot,
    CalendarDays,
    ClipboardList,
    FileCheck,
    Globe,
    Landmark,
    LayoutDashboard,
    Newspaper,
    Store,
    UserCog,
    type LucideIcon,
} from 'lucide-react';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn, toUrl } from '@/lib/utils';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as activitiesIndex } from '@/routes/admin/activities';
import { index as knowledgeIndex } from '@/routes/admin/knowledge';
import { index as newsIndex } from '@/routes/admin/news';
import { edit as portalSettingsEdit } from '@/routes/admin/portal-settings';
import { index as servicesIndex } from '@/routes/admin/services';
import { index as adminSubmissionsIndex } from '@/routes/admin/submissions';
import { index as umkmIndex } from '@/routes/admin/umkm';
import { edit as profileEdit } from '@/routes/profile';

interface AdminNavItem {
    title: string;
    icon: LucideIcon;
    href: NonNullable<InertiaLinkProps['href']>;
    exact?: boolean;
    matchPrefixes?: string[];
    requiresSubmissionsEnabled?: boolean;
}

interface AdminNavGroup {
    label: string;
    items: AdminNavItem[];
}

function normalizePathname(rawUrl: string): string {
    const pathname = rawUrl.split(/[?#]/, 1)[0] || '/';

    if (pathname.length > 1 && pathname.endsWith('/')) {
        return pathname.slice(0, -1);
    }

    return pathname;
}

function matchesPathPrefix(currentPath: string, targetPrefix: string): boolean {
    const normalizedCurrent = normalizePathname(currentPath);
    const normalizedPrefix = normalizePathname(targetPrefix);

    return (
        normalizedCurrent === normalizedPrefix ||
        normalizedCurrent.startsWith(`${normalizedPrefix}/`)
    );
}

const adminNavGroups: AdminNavGroup[] = [
    {
        label: 'Utama',
        items: [
            {
                title: 'Dashboard',
                href: adminDashboard(),
                exact: true,
                icon: LayoutDashboard,
            },
        ],
    },
    {
        label: 'Manajemen Data',
        items: [
            {
                title: 'Basis Pengetahuan PepeBot',
                href: knowledgeIndex(),
                icon: Bot,
            },
        ],
    },
    {
        label: 'Konten Portal',
        items: [
            {
                title: 'Pengaturan Website',
                href: portalSettingsEdit(),
                icon: Globe,
            },
            {
                title: 'Layanan',
                href: servicesIndex(),
                icon: ClipboardList,
            },
            {
                title: 'Berita & Pengumuman',
                href: newsIndex(),
                icon: Newspaper,
            },
            {
                title: 'Kegiatan Desa',
                href: activitiesIndex(),
                icon: CalendarDays,
            },
            {
                title: 'Katalog UMKM',
                href: umkmIndex(),
                icon: Store,
            },
        ],
    },
    {
        label: 'Masyarakat',
        items: [
            {
                title: 'Pengajuan Warga',
                href: adminSubmissionsIndex(),
                icon: FileCheck,
                requiresSubmissionsEnabled: true,
            },
        ],
    },
    {
        label: 'Akun',
        items: [
            {
                title: 'Profil Admin',
                href: profileEdit(),
                matchPrefixes: ['/settings/profile', '/settings/security'],
                icon: UserCog,
            },
        ],
    },
];

interface AdminSidebarProps {
    mobileOpen: boolean;
    onMobileOpenChange: (open: boolean) => void;
}

function SidebarContentBody({ onNavigate }: { onNavigate?: () => void }) {
    const { props } = usePage();
    const { currentUrl } = useCurrentUrl();
    const submissionsEnabled = Boolean(props.portal?.submissions_enabled);
    const normalizedCurrentUrl = normalizePathname(currentUrl);

    return (
        <div className="flex h-full flex-col bg-[#0F1D3D] text-slate-100">
            <div className="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
                <Link
                    href={adminDashboard()}
                    prefetch
                    onClick={onNavigate}
                    className="flex min-w-0 items-center gap-3 focus:outline-none"
                >
                    <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-[#2750B4] text-white shadow-xs">
                        <Landmark className="h-5 w-5" />
                    </div>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold tracking-tight text-white">
                            PepePort Admin
                        </p>
                        <p className="truncate text-[11px] text-slate-300/80">
                            Tata Kelola Desa Pepe
                        </p>
                    </div>
                </Link>
            </div>

            <nav
                aria-label="Navigasi Dashboard Admin"
                className="flex-1 space-y-5 overflow-y-auto px-3 py-5"
            >
                {adminNavGroups.map((group) => {
                    const visibleItems = group.items.filter(
                        (item) =>
                            !item.requiresSubmissionsEnabled ||
                            submissionsEnabled,
                    );

                    if (visibleItems.length === 0) {
                        return null;
                    }

                    return (
                        <div key={group.label} className="space-y-1.5">
                            <p className="px-3 text-[11px] font-semibold tracking-wider text-slate-400/85 uppercase">
                                {group.label}
                            </p>
                            <ul className="space-y-1">
                                {visibleItems.map((item) => {
                                    const Icon = item.icon;
                                    const targetPath = normalizePathname(
                                        toUrl(item.href),
                                    );
                                    const isActive = item.matchPrefixes
                                        ? item.matchPrefixes.some((prefix) =>
                                              matchesPathPrefix(
                                                  normalizedCurrentUrl,
                                                  prefix,
                                              ),
                                          )
                                        : item.exact
                                          ? normalizedCurrentUrl === targetPath
                                          : matchesPathPrefix(
                                                normalizedCurrentUrl,
                                                targetPath,
                                            );

                                    return (
                                        <li key={item.title}>
                                            <Link
                                                href={item.href}
                                                prefetch
                                                onClick={onNavigate}
                                                aria-current={
                                                    isActive
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={cn(
                                                    'flex items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-xs font-medium transition-colors',
                                                    isActive
                                                        ? 'bg-[#2750B4] text-white shadow-xs'
                                                        : 'text-slate-200 hover:bg-white/10 hover:text-white',
                                                )}
                                            >
                                                <span className="flex min-w-0 items-center gap-2.5">
                                                    <Icon
                                                        className={cn(
                                                            'h-4 w-4 shrink-0',
                                                            isActive
                                                                ? 'text-white'
                                                                : 'text-slate-300',
                                                        )}
                                                    />
                                                    <span className="truncate">
                                                        {item.title}
                                                    </span>
                                                </span>
                                            </Link>
                                        </li>
                                    );
                                })}
                            </ul>
                        </div>
                    );
                })}
            </nav>

            <div className="shrink-0 border-t border-white/10 px-5 py-3.5">
                <p className="text-[11px] font-medium text-slate-300/85">
                    Panel Operasional Resmi
                </p>
                <p className="text-[10px] text-slate-400">
                    Portal Digital Desa Pepe
                </p>
            </div>
        </div>
    );
}

export function AdminSidebar({
    mobileOpen,
    onMobileOpenChange,
}: AdminSidebarProps) {
    return (
        <>
            <aside className="hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col lg:border-r lg:border-[#0F1D3D]">
                <SidebarContentBody />
            </aside>

            <Sheet open={mobileOpen} onOpenChange={onMobileOpenChange}>
                <SheetContent
                    side="left"
                    className="w-72 border-r border-[#0F1D3D] bg-[#0F1D3D] p-0 text-slate-100 [&>button]:text-slate-300 [&>button]:hover:text-white"
                >
                    <SheetHeader className="sr-only">
                        <SheetTitle>Menu Admin PepePort</SheetTitle>
                        <SheetDescription>
                            Navigasi panel administrator portal Desa Pepe.
                        </SheetDescription>
                    </SheetHeader>
                    <SidebarContentBody
                        onNavigate={() => onMobileOpenChange(false)}
                    />
                </SheetContent>
            </Sheet>
        </>
    );
}
