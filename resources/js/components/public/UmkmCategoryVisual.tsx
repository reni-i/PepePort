import {
    Fish,
    Hammer,
    Shirt,
    ShoppingBag,
    Sprout,
    Store,
    Utensils,
    Wrench,
    type LucideIcon,
} from 'lucide-react';
import { getUmkmCategoryPhoto } from '@/data/umkm-visuals';

interface UmkmCategoryVisualProps {
    category: string;
    slug?: string;
    imageUrl?: string | null;
    isIllustration?: boolean;
    alt?: string;
    variant?: 'card' | 'banner' | 'compact';
    className?: string;
}

const CATEGORY_VISUAL_MAP: Record<
    string,
    { icon: LucideIcon; accentBg: string; accentText: string }
> = {
    'Makanan dan Minuman': {
        icon: Utensils,
        accentBg: 'from-[#EAF0FF] via-[#F4F7FF] to-[#E2EBFF]',
        accentText: 'text-[#2750B4]',
    },
    Kerajinan: {
        icon: Hammer,
        accentBg: 'from-[#EEF2FF] via-[#F7F8FA] to-[#E4E9F7]',
        accentText: 'text-[#1E3F91]',
    },
    'Produk Pertanian': {
        icon: Sprout,
        accentBg: 'from-[#ECFDF5] via-[#F4FBF7] to-[#D1FAE5]',
        accentText: 'text-emerald-700',
    },
    'Perikanan & Olahan': {
        icon: Fish,
        accentBg: 'from-[#EFF6FF] via-[#F3F8FF] to-[#DBEAFE]',
        accentText: 'text-sky-700',
    },
    Fashion: {
        icon: Shirt,
        accentBg: 'from-[#F5F3FF] via-[#F9F8FF] to-[#EDE9FE]',
        accentText: 'text-violet-700',
    },
    Jasa: {
        icon: Wrench,
        accentBg: 'from-[#F1F5F9] via-[#F8FAFC] to-[#E2E8F0]',
        accentText: 'text-[#0F1D3D]',
    },
    'Toko & Sembako': {
        icon: ShoppingBag,
        accentBg: 'from-[#FFFBEB] via-[#FEFDF5] to-[#FEF3C7]',
        accentText: 'text-amber-700',
    },
};

export function safeExternalHttpUrl(
    value: string | null | undefined,
): string | null {
    if (typeof value !== 'string') {
        return null;
    }

    const trimmed = value.trim();

    if (trimmed === '') {
        return null;
    }

    try {
        const parsed = new URL(trimmed);

        if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
            return parsed.toString();
        }
    } catch {
        return null;
    }

    return null;
}

export default function UmkmCategoryVisual({
    category,
    slug,
    imageUrl = null,
    isIllustration = false,
    alt,
    variant = 'card',
    className = '',
}: UmkmCategoryVisualProps) {
    const config = CATEGORY_VISUAL_MAP[category] ?? {
        icon: Store,
        accentBg: 'from-[#EAF0FF] via-[#F7F8FA] to-[#DCE6FF]',
        accentText: 'text-[#2750B4]',
    };

    const Icon = config.icon;
    const photo = getUmkmCategoryPhoto(slug);

    const aspectClass =
        variant === 'banner'
            ? 'aspect-[16/9] sm:aspect-[16/8]'
            : variant === 'compact'
              ? 'aspect-[4/3]'
              : 'aspect-[16/10]';

    if (imageUrl) {
        return (
            <div
                className={`relative w-full overflow-hidden bg-slate-100 ${aspectClass}`}
            >
                <img
                    src={imageUrl}
                    alt={alt ?? `Foto usaha ${category}`}
                    decoding="async"
                    className={`h-full w-full object-cover object-center ${className}`}
                />
                {isIllustration && (
                    <>
                        <div
                            aria-hidden="true"
                            className="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-slate-950/75 via-slate-950/30 to-transparent"
                        />
                        <span className="pointer-events-none absolute bottom-2.5 left-2.5 inline-flex items-center rounded-md bg-slate-900/75 px-2.5 py-0.5 text-[10px] font-medium tracking-wide text-white/95 backdrop-blur-xs">
                            Ilustrasi kategori produk
                        </span>
                    </>
                )}
            </div>
        );
    }

    if (photo) {
        return (
            <div
                className={`relative w-full overflow-hidden bg-slate-100 ${aspectClass}`}
            >
                <img
                    src={photo.image}
                    alt={photo.alt}
                    decoding="async"
                    className={`h-full w-full object-cover object-center ${className}`}
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-slate-950/75 via-slate-950/30 to-transparent"
                />
                <span className="pointer-events-none absolute bottom-2.5 left-2.5 inline-flex items-center rounded-md bg-slate-900/75 px-2.5 py-0.5 text-[10px] font-medium tracking-wide text-white/95 backdrop-blur-xs">
                    {photo.label}
                </span>
            </div>
        );
    }

    const iconBoxSize =
        variant === 'banner'
            ? 'h-16 w-16 rounded-2xl'
            : variant === 'compact'
              ? 'h-12 w-12 rounded-xl'
              : 'h-14 w-14 rounded-xl';

    const iconSize =
        variant === 'banner'
            ? 'h-8 w-8'
            : variant === 'compact'
              ? 'h-6 w-6'
              : 'h-7 w-7';

    return (
        <div
            aria-hidden="true"
            className={`relative flex w-full flex-col items-center justify-center overflow-hidden bg-gradient-to-br ${config.accentBg} ${aspectClass} ${className}`}
        >
            <div
                className={`flex items-center justify-center bg-white/90 shadow-xs ring-1 ring-slate-200/70 ${iconBoxSize} ${config.accentText}`}
            >
                <Icon className={iconSize} />
            </div>
            <span className="mt-2.5 rounded-full bg-white/80 px-3 py-0.5 text-[11px] font-medium text-slate-600 ring-1 ring-slate-200/60">
                {category}
            </span>
        </div>
    );
}
