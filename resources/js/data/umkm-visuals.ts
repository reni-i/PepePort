export interface UmkmCategoryPhoto {
    image: string;
    alt: string;
    label: string;
    caption: string;
    attribution: string;
    sourceUrl: string;
}

/**
 * Pemetaan foto ilustrasi kategori produk untuk UMKM terverifikasi Desa Pepe.
 * Seluruh gambar bersumber dari Wikimedia Commons dengan lisensi terbuka
 * dan berfungsi sebagai ilustrasi kategori produk, bukan dokumentasi asli
 * toko, kemasan, maupun produk milik pelaku usaha bersangkutan.
 */
export const umkmVisualsBySlug: Record<string, UmkmCategoryPhoto> = {
    'njolo-artho-mie-ayam-dan-pangsit-bakso': {
        image: '/images/umkm/ilustrasi-mie-ayam-bakso.jpg',
        alt: 'Ilustrasi kategori produk: semangkuk mie ayam dengan bakso dan pangsit goreng',
        label: 'Ilustrasi kategori produk',
        caption:
            'Ilustrasi kategori produk mie ayam, pangsit, dan bakso (bukan foto resmi usaha NJOLO ARTHO).',
        attribution: 'Dulily — CC BY-SA 4.0 (Wikimedia Commons)',
        sourceUrl:
            'https://commons.wikimedia.org/wiki/File:Mie_Ayam_Ekstra_Telur_Bakso.jpg',
    },
    'kolam-pancing-tambak-jaya-fishing': {
        image: '/images/umkm/ilustrasi-kolam-pemancingan.jpg',
        alt: 'Ilustrasi kategori usaha: area kolam pemancingan ikan rakyat di pedesaan',
        label: 'Ilustrasi kategori produk',
        caption:
            'Ilustrasi kategori usaha kolam pemancingan (bukan foto lokasi asli Kolam Pancing Tambak Jaya Fishing).',
        attribution: 'momod — CC BY 3.0 (Wikimedia Commons)',
        sourceUrl:
            'https://commons.wikimedia.org/wiki/File:Kolam_pemancingan_-_panoramio.jpg',
    },
    'rujak-cingur-bu-umi': {
        image: '/images/umkm/ilustrasi-rujak-cingur.jpg',
        alt: 'Ilustrasi kategori produk: sepiring rujak cingur khas Jawa Timur dengan bumbu petis dan kerupuk',
        label: 'Ilustrasi kategori produk',
        caption:
            'Ilustrasi kategori produk kuliner rujak cingur khas Jawa Timur (bukan foto resmi Rujak Cingur Bu Umi).',
        attribution: 'Kakakku keren — CC BY-SA 4.0 (Wikimedia Commons)',
        sourceUrl:
            'https://commons.wikimedia.org/wiki/File:Rujak_Cingur_khas_Jawa_Timur,Indonesia_dengan_kombinasi_sayuran_dan_kerupuk_sebagai_pelengkap.jpg',
    },
    'agzha-frozen-food': {
        image: '/images/umkm/ilustrasi-frozen-food.jpg',
        alt: 'Ilustrasi kategori produk: olahan nugget ayam goreng siap saji dari kategori makanan beku',
        label: 'Ilustrasi kategori produk',
        caption:
            'Ilustrasi kategori produk olahan makanan beku / frozen food (bukan foto kemasan atau produk resmi Agzha Frozen Food).',
        attribution: 'Jiafei Slay Queen — CC0 (Wikimedia Commons)',
        sourceUrl:
            'https://commons.wikimedia.org/wiki/File:Chicken_nuggets_on_a_plate.jpg',
    },
    'az-frozen-food-and-snack-ii': {
        image: '/images/umkm/ilustrasi-snack-keripik.jpg',
        alt: 'Ilustrasi kategori produk: sajian makanan ringan keripik singkong di atas piring',
        label: 'Ilustrasi kategori produk',
        caption:
            'Ilustrasi kategori produk makanan ringan & frozen food (bukan foto produk atau toko resmi AZ Frozen Food & Snack II).',
        attribution: 'Sakurai Midori — CC BY-SA 3.0 (Wikimedia Commons)',
        sourceUrl:
            'https://commons.wikimedia.org/wiki/File:Keripik_singkong_balado_cassava_chips.JPG',
    },
};

export function getUmkmCategoryPhoto(slug?: string): UmkmCategoryPhoto | null {
    if (!slug) {
        return null;
    }

    return umkmVisualsBySlug[slug] ?? null;
}
