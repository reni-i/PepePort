import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    Bot,
    CalendarDays,
    ClipboardList,
    ExternalLink,
    FolderGit2,
    Landmark,
    LayoutGrid,
    Newspaper,
    ShieldCheck,
    Store,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { dashboard, profilDesa } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { edit as adminPortalSettingsEdit } from '@/routes/admin/portal-settings';
import { index as adminUmkmIndex } from '@/routes/admin/umkm';
import { index as beritaIndex } from '@/routes/berita';
import { index as kegiatanIndex } from '@/routes/kegiatan';
import { index as layananIndex } from '@/routes/layanan';
import { index as pepebotIndex } from '@/routes/pepebot';
import type { NavItem } from '@/types';

const PLAVON_URL = 'https://plavon.sidoarjokab.go.id/';

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();
    const isAdmin = auth?.user?.role === 'admin';

    const mainNavItems: NavItem[] = isAdmin
        ? [
              {
                  title: 'Dashboard',
                  href: dashboard(),
                  icon: LayoutGrid,
                  isActive: isCurrentUrl(dashboard()),
              },
              {
                  title: 'Panel Admin',
                  href: adminDashboard(),
                  icon: ShieldCheck,
                  isActive: isCurrentOrParentUrl(adminDashboard()),
              },
              {
                  title: 'Katalog Layanan',
                  href: layananIndex(),
                  icon: ClipboardList,
                  isActive: isCurrentOrParentUrl(layananIndex()),
              },
              {
                  title: 'Kelola UMKM',
                  href: adminUmkmIndex(),
                  icon: Store,
                  isActive: isCurrentOrParentUrl(adminUmkmIndex()),
              },
              {
                  title: 'Profil & Potensi',
                  href: adminPortalSettingsEdit(),
                  icon: Landmark,
                  isActive: isCurrentOrParentUrl(adminPortalSettingsEdit()),
              },
          ]
        : [
              {
                  title: 'Dashboard',
                  href: dashboard(),
                  icon: LayoutGrid,
                  isActive: isCurrentUrl(dashboard()),
              },
              {
                  title: 'Katalog Layanan',
                  href: layananIndex(),
                  icon: ClipboardList,
                  isActive: isCurrentOrParentUrl(layananIndex()),
              },
              {
                  title: 'Panduan Adminduk via PLAVON',
                  href: PLAVON_URL,
                  icon: ExternalLink,
                  external: true,
              },
              {
                  title: 'Profil Desa',
                  href: profilDesa(),
                  icon: Landmark,
                  isActive: isCurrentOrParentUrl(profilDesa()),
              },
              {
                  title: 'Berita Desa',
                  href: beritaIndex(),
                  icon: Newspaper,
                  isActive: isCurrentOrParentUrl(beritaIndex()),
              },
              {
                  title: 'Kegiatan Desa',
                  href: kegiatanIndex(),
                  icon: CalendarDays,
                  isActive: isCurrentOrParentUrl(kegiatanIndex()),
              },
              {
                  title: 'PepeBot',
                  href: pepebotIndex(),
                  icon: Bot,
                  isActive: isCurrentOrParentUrl(pepebotIndex()),
              },
          ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
