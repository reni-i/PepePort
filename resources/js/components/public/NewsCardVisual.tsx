import { Link } from '@inertiajs/react';
import {
    Briefcase,
    CalendarDays,
    FileText,
    Megaphone,
    Newspaper,
    type LucideIcon,
} from 'lucide-react';
import type { NewsArticle, NewsCategory } from '@/data/berita';
import { show as beritaShow } from '@/routes/berita';

interface NewsCardVisualProps {
    article: NewsArticle;
}

const NEWS_CATEGORY_ICON_MAP: Record<NewsCategory, LucideIcon> = {
    Pengumuman: Megaphone,
    Layanan: FileText,
    'Ekonomi Desa': Briefcase,
    Kegiatan: CalendarDays,
};

/**
 * Menampilkan gambar sampul berita beserta label ilustrasi bila tersedia, atau
 * header kategori editorial yang ringkas agar kartu tanpa foto tetap seimbang.
 */
export default function NewsCardVisual({ article }: NewsCardVisualProps) {
    if (article.image) {
        return (
            <Link
                href={beritaShow(article.slug)}
                className="relative block overflow-hidden bg-slate-100"
            >
                <img
                    src={article.image}
                    alt={article.title}
                    className="aspect-[16/10] w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                />
                {article.imageAttribution && (
                    <span className="pointer-events-none absolute bottom-2 left-2 rounded-md bg-slate-900/75 px-2 py-0.5 text-[10px] font-medium text-white/95 backdrop-blur-xs">
                        Foto ilustrasi kegiatan sejenis
                    </span>
                )}
            </Link>
        );
    }

    const Icon = NEWS_CATEGORY_ICON_MAP[article.category] ?? Newspaper;

    return (
        <Link
            href={beritaShow(article.slug)}
            aria-label={article.title}
            className="relative flex aspect-[16/8] w-full flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#EAF0FF] via-[#F4F7FF] to-[#E2EBFF] px-5 text-center sm:aspect-[16/10]"
        >
            <div className="flex h-12 w-12 items-center justify-center rounded-xl bg-white/95 text-[#2750B4] shadow-xs ring-1 ring-slate-200/70 transition-transform duration-300 group-hover:scale-105">
                <Icon className="h-6 w-6" />
            </div>
            <span className="mt-2.5 rounded-full bg-white/85 px-3 py-0.5 text-[11px] font-semibold text-[#1B2434] ring-1 ring-slate-200/60">
                {article.category} Resmi
            </span>
            <span className="mt-1.5 text-[11px] font-medium text-slate-500">
                Sumber: {article.sourceName}
            </span>
        </Link>
    );
}
