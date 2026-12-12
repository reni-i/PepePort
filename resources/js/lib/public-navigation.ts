import { toast } from 'sonner';
import { home, profilDesa } from '@/routes';
import { index as beritaIndex } from '@/routes/berita';
import { index as kegiatanIndex } from '@/routes/kegiatan';
import { index as layananIndex } from '@/routes/layanan';
import { index as pepebotIndex } from '@/routes/pepebot';
import { index as umkmIndex } from '@/routes/umkm';
import type { RouteDefinition } from '@/wayfinder';

export interface PublicNavItem {
    key:
        | 'home'
        | 'profil-desa'
        | 'berita'
        | 'kegiatan'
        | 'layanan'
        | 'umkm'
        | 'pepebot';
    label: string;
    matchPrefix: string;
    href: RouteDefinition<'get'> | null;
}

/**
 * Daftar navigasi resmi Portal Publik PepePort.
 * Rute subpage yang belum dibuat sementara bernilai `null` agar tidak
 * menghasilkan tautan rusak (404) maupun anchor ke halaman Beranda.
 */
export const publicNavItems: PublicNavItem[] = [
    {
        key: 'home',
        label: 'Beranda',
        matchPrefix: '/',
        href: home(),
    },
    {
        key: 'profil-desa',
        label: 'Profil Desa',
        matchPrefix: '/profil-desa',
        href: profilDesa(),
    },
    {
        key: 'berita',
        label: 'Berita',
        matchPrefix: '/berita',
        href: beritaIndex(),
    },
    {
        key: 'kegiatan',
        label: 'Kegiatan',
        matchPrefix: '/kegiatan',
        href: kegiatanIndex(),
    },
    {
        key: 'layanan',
        label: 'Layanan',
        matchPrefix: '/layanan',
        href: layananIndex(),
    },
    {
        key: 'umkm',
        label: 'UMKM',
        matchPrefix: '/umkm',
        href: umkmIndex(),
    },
    {
        key: 'pepebot',
        label: 'PepeBot',
        matchPrefix: '/pepebot',
        href: pepebotIndex(),
    },
];

export function extractPathname(url: string): string {
    const clean = url.split('?')[0].split('#')[0];
    return clean === '' ? '/' : clean;
}

export function isPublicNavActive(
    pathname: string,
    matchPrefix: string,
): boolean {
    if (matchPrefix === '/') {
        return pathname === '/';
    }

    return pathname === matchPrefix || pathname.startsWith(`${matchPrefix}/`);
}

export function notifyUpcomingPage(label: string): void {
    toast.info(`Halaman ${label} sedang disiapkan pada tahap berikutnya.`);
}
