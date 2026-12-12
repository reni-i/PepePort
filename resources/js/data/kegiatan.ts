export type ActivityStatus = 'akan_datang' | 'selesai';

export type ActivityCategory =
    | 'Sosial'
    | 'Musyawarah'
    | 'Pemberdayaan'
    | 'Kesehatan';

export interface VillageActivity {
    id: number;
    slug: string;
    title: string;
    category: ActivityCategory;
    status: ActivityStatus;
    /** Format ISO YYYY-MM-DD agar konsisten dengan kalender interaktif */
    date: string;
    dayNumber: string;
    monthShort: string;
    yearNumber?: number;
    dateLabel: string;
    time: string;
    location: string;
    organizer: string;
    sourceName?: string | null;
    sourceUrl?: string | null;
    summary: string;
    description?: string[];
    descriptionHtml?: string;
    image: string | null;
    imageAttribution?: string | null;
    imageSourceUrl?: string | null;
    featured?: boolean;
}

export const activityCategories: Array<'Semua' | ActivityCategory> = [
    'Semua',
    'Sosial',
    'Musyawarah',
    'Pemberdayaan',
    'Kesehatan',
];

/**
 * Daftar kegiatan Desa Pepe yang memiliki sumber rujukan jelas.
 * Catatan: Website resmi Desa Pepe (pepe-sedati.desa.id) saat ini berstatus
 * "Belum ada agenda" untuk jadwal mendatang, sehingga hanya kegiatan yang benar-benar
 * telah berlangsung (status "selesai") yang dicantumkan.
 */
export const villageActivities: VillageActivity[] = [
    {
        id: 1,
        slug: 'sidak-pengaspalan-jalan-depan-balai-desa-pepe',
        title: 'Sidak Pengaspalan Jalan di Depan Balai Desa Pepe',
        category: 'Musyawarah',
        status: 'selesai',
        date: '2026-12-04',
        dayNumber: '04',
        monthShort: 'DES',
        dateLabel: '4 Desember 2026',
        time: '09.00 WIB – Selesai',
        location: 'Depan Balai / Kantor Desa Pepe, Jl. H. Soelaiman No. 1',
        organizer: 'Pemerintah Kecamatan Sedati & Pemerintah Desa Pepe',
        sourceName: 'IndoIndikator.com',
        sourceUrl:
            'https://www.indoindikator.com/berita/4123267338/sekcam-sedati-sidak-pengaspalan-jalan-desa-pepe-kades-usul-betonisas',
        summary:
            'Peninjauan lapangan kualitas pengaspalan jalan di depan Kantor Desa Pepe oleh Sekcam Sedati dan Kepala Desa Pepe.',
        description: [
            'Sekretaris Kecamatan Sedati Trilaksono Budi Santoso bersama Kepala Desa Pepe Muhammad Yasir melakukan peninjauan langsung pekerjaan pengaspalan jalan di depan Balai Desa Pepe pada Jumat, 4 Desember 2026 pukul 09.00 WIB.',
            'Peninjauan ini menindaklanjuti perbaikan ruas jalan desa yang sebelumnya rusak dan berlubang sekaligus mengawal penyampaian aspirasi pembangunan infrastruktur dari desa ke Pemerintah Kabupaten Sidoarjo.',
        ],
        image: '/images/berita/perbaikan-jalan-aspal.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: perbaikan jalan aspal di Indonesia (bukan dokumentasi lokasi Desa Pepe). Sumber: SATELIT BM9 — CC BY-SA 4.0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:Perbaikan_Jalan_Aspal_Di_Kebumen.jpg',
    },
    {
        id: 2,
        slug: 'sosialisasi-perlinsos-dan-registrasi-ulang-agen-desa-pepe',
        title: 'Sosialisasi Perlindungan Sosial & Registrasi Ulang Agen Perlinsos',
        category: 'Pemberdayaan',
        status: 'selesai',
        date: '2026-11-27',
        dayNumber: '27',
        monthShort: 'NOV',
        dateLabel: '27 November 2026',
        time: 'Sesuai jadwal acara resmi',
        location: 'Balai Desa Pepe, Kecamatan Sedati',
        organizer: 'Pemerintah Desa Pepe & Polsek Sedati',
        sourceName: 'Gelora Jatim',
        sourceUrl:
            'https://gelorajatim.com/pemdes-pepe-bersama-polsek-sedati-gelar-sosialisasi-perlindungan-sosial-dan-registrasi-ulang-agen-perlinsos/',
        summary:
            'Pembaruan data administrasi agen Perlinsos dan penyegaran tugas pelayanan program perlindungan sosial di Desa Pepe.',
        description: [
            'Kegiatan dilaksanakan pada Jumat, 27 November 2026 di Balai Desa Pepe dengan menggandeng jajaran Polsek Sedati.',
            'Agenda difokuskan pada penguatan pemahaman peran agen Perlindungan Sosial serta registrasi ulang administrasi guna memastikan keaktifan petugas di tingkat desa.',
        ],
        image: '/images/berita/musyawarah-balai-desa.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: musyawarah warga di balai desa (bukan dokumentasi kegiatan Desa Pepe). Sumber: Ahmozy Kebumen — CC BY-SA 4.0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:Musyawarah_awal_Kebersamaan.jpg',
    },
    {
        id: 3,
        slug: 'curhat-kamtibmas-polresta-sidoarjo-di-balai-desa-pepe',
        title: 'Forum Dialog Curhat Kamtibmas Bersama Warga Desa Pepe',
        category: 'Musyawarah',
        status: 'selesai',
        date: '2026-08-26',
        dayNumber: '26',
        monthShort: 'AGU',
        dateLabel: '26 Agustus 2026',
        time: 'Sesuai jadwal acara resmi',
        location: 'Balai Desa Pepe, Kecamatan Sedati',
        organizer: 'Satbinmas Polresta Sidoarjo, Polsek Sedati & Pemdes Pepe',
        sourceName: 'BeritaJatim.com',
        sourceUrl:
            'https://beritajatim.com/polresta-sidoarjo-curhat-kamtibmas-bersama-warga-desa-pepe',
        summary:
            'Dialog terbuka mengenai keamanan dan ketertiban lingkungan antara kepolisian, perangkat desa, dan warga Desa Pepe.',
        description: [
            'Forum Curhat Kamtibmas diselenggarakan di Balai Desa Pepe pada Rabu, 26 Agustus 2026 bersama Kasat Binmas Polresta Sidoarjo, Kanit Binmas Polsek Sedati, Kepala Desa Pepe Moh. Yasir, perangkat desa, dan masyarakat.',
            'Warga diberi ruang menyampaikan masukan serta permasalahan ketertiban lingkungan secara langsung agar sinergi pengamanan berbasis partisipasi masyarakat semakin erat.',
        ],
        image: '/images/berita/curhat-kamtibmas.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: forum dialog Jumat Curhat antara unsur kepolisian, perangkat wilayah, dan warga di daerah lain (bukan dokumentasi kegiatan Desa Pepe maupun Polresta Sidoarjo). Sumber: Jayengrono — CC BY-SA 4.0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:1._jumat_curhat_2.jpg',
    },
    {
        id: 4,
        slug: 'ruwat-dan-tasyakuran-desa-pepe-2026',
        title: 'Ruwat Desa & Tasyakuran Desa Pepe Tahun 2026',
        category: 'Sosial',
        status: 'selesai',
        date: '2026-06-27',
        dayNumber: '27',
        monthShort: 'JUN',
        dateLabel: '26 – 27 Juni 2026',
        time: 'Sore hingga malam hari',
        location: 'Halaman Balai Desa Pepe, Kecamatan Sedati',
        organizer: 'Pemerintah Desa Pepe, Panitia Ruwat Desa & Lembaga Desa',
        sourceName: 'Gelora Jatim & Jejak Pos',
        sourceUrl:
            'https://jejakpos.com/tasyakuran-desa-pepe-dimeriahkan-campursari-dan-wayang-kulit/',
        summary:
            'Doa bersama, Khatmil Qur’an, Hadrah ISHARI, hiburan campursari, dan pagelaran wayang kulit lakon Wahyu Katentreman.',
        description: [
            'Rangkaian acara dimulai Jumat, 26 Juni 2026 dengan pembacaan Khatmil Qur’an serta lantunan sholawat Hadrah bersama ISHARI PAC Sedati untuk memohon keselamatan dan keberkahan desa.',
            'Puncak kegiatan pada Sabtu, 27 Juni 2026 dimeriahkan campursari dan pagelaran wayang kulit semalam suntuk oleh Dalang Ki Didik Sasmito Aji membawakan lakon Wahyu Katentreman bersama warga, BPD, LPMD, TP PKK, Karang Taruna, RT/RW, dan Forkopimka Sedati.',
        ],
        image: '/images/berita/kesenian-wayang-kulit.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: pagelaran kesenian wayang kulit Jawa (bukan dokumentasi langsung acara Desa Pepe). Sumber: Ivuvisual — CC BY-SA 4.0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:Kesenian_Wayang_Kulit.jpg',
    },
    {
        id: 5,
        slug: 'pelatihan-ai-dan-penguatan-ppid-pemdes-pepe',
        title: 'Pelatihan Konten AI dan Optimalisasi PPID Pemerintah Desa',
        category: 'Pemberdayaan',
        status: 'selesai',
        date: '2026-06-17',
        dayNumber: '17',
        monthShort: 'JUN',
        dateLabel: '17 Juni 2026',
        time: 'Sesuai jadwal acara Diskominfo',
        location: 'Badan Kepegawaian Daerah (BKD) Kabupaten Sidoarjo',
        organizer: 'Diskominfo Kabupaten Sidoarjo (diikuti Pemdes Pepe)',
        sourceName: 'Website Resmi Desa Pepe',
        sourceUrl:
            'https://pepe-sedati.desa.id/artikel/2026/06/17/pelatihan-ai-dan-penguatan-ppid-dorong-transparansi-informasi-desa-yang-lebih-optimal',
        summary:
            'Keikutsertaan aparatur Pemerintah Desa Pepe dalam pelatihan pengelolaan informasi publik dan penguatan PPID tingkat kabupaten.',
        description: [
            'Pemerintah Desa Pepe mengikuti pelatihan pemanfaatan teknologi AI untuk penyusunan konten informasi publik serta penguatan Pejabat Pengelola Informasi dan Dokumentasi (PPID) pada Rabu, 17 Juni 2026.',
            'Pelatihan diselenggarakan oleh Diskominfo Kabupaten Sidoarjo untuk mendukung penyajian informasi desa yang lebih akurat, terdokumentasi, dan responsif kepada masyarakat.',
        ],
        image: '/images/berita/bimtek-literasi-digital.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: peserta mengikuti bimbingan teknis perangkat komputer dan aplikasi informasi (bukan dokumentasi acara Pemdes Pepe). Sumber: Lentera Praditya Ganapatih — CC0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:Bimbingan_Teknis_Terkini.jpg',
    },
    {
        id: 6,
        slug: 'pertemuan-rutin-pkh-desa-pepe-desember-2025',
        title: 'Pertemuan Rutin 139 KPM PKH & Edukasi Kesehatan Keluarga',
        category: 'Kesehatan',
        status: 'selesai',
        date: '2025-12-16',
        dayNumber: '16',
        monthShort: 'DES',
        dateLabel: '16 Desember 2025',
        time: 'Sesuai jadwal pertemuan Balai Desa',
        location: 'Balai Desa Pepe, Kecamatan Sedati',
        organizer: 'Pendamping PKH Desa Pepe & Pemerintah Desa Pepe',
        sourceName: 'RepublikNews.com',
        sourceUrl:
            'https://republiknews.com/pertemuan-pkh-desa-pepe-perkuat-komitmen-kesejahteraan-keluarga/',
        summary:
            'Pembinaan 139 Keluarga Penerima Manfaat PKH Desa Pepe terkait pemenuhan pendidikan anak serta pemeriksaan kesehatan ibu hamil, balita, dan lansia.',
        description: [
            'Pertemuan rutin Keluarga Penerima Manfaat (KPM) PKH Desa Pepe diikuti sebanyak 139 peserta di Balai Desa Pepe pada Selasa, 16 Desember 2025.',
            'Kepala Desa Pepe M. Yasir bersama Pendamping PKH Nurul Rosita menekankan pentingnya kepatuhan komitmen PKH, termasuk kehadiran sekolah anak dan pemeriksaan kesehatan rutin ibu hamil, balita, serta lansia.',
        ],
        image: '/images/berita/layanan-kesehatan-keluarga.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: layanan kesehatan ibu dan balita tingkat desa (bukan dokumentasi kegiatan Desa Pepe). Sumber: Kanoman123 — CC BY-SA 4.0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:Kegiatan_Posyandu_Desa_Kanoman.jpg',
    },
    {
        id: 7,
        slug: 'peringatan-maulid-nabi-dusun-pepe-tambak-2025',
        title: 'Kirab Gunungan & Tabligh Akbar Maulid Nabi Dusun Pepe Tambak',
        category: 'Sosial',
        status: 'selesai',
        date: '2025-09-04',
        dayNumber: '04',
        monthShort: 'SEP',
        dateLabel: '4 September 2025',
        time: 'Sesuai jadwal acara panitia warga',
        location: 'Halaman Masjid Darussalam, Dusun Pepe Tambak, Desa Pepe',
        organizer: 'Warga Dusun Pepe Tambak & Takmir Masjid Darussalam',
        sourceName: 'B-News.id',
        sourceUrl:
            'https://b-news.id/baca-9405-desa-pepe-sedati-sidoarjo-meriahkan-maulid-nabi-dengan-kirab-gunungan-dan-tabligh-akbar',
        summary:
            'Kirab gunungan, pembacaan sholawat, dan tabligh akbar peringatan Maulid Nabi SAW oleh ratusan warga Dusun Pepe Tambak.',
        description: [
            'Ratusan warga Dusun Pepe Tambak melaksanakan kirab gunungan dengan berjalan kaki sambil bersholawat menuju halaman Masjid Darussalam pada 4 September 2025.',
            'Acara dilanjutkan dengan pengajian umum yang menghadirkan KH Abdul Qoyum Manshur, Gus Sadullah Syarofi, dan Ustadz M Firman Achsani serta dihadiri Kepala Desa Pepe Moh. Yasir, SH.',
        ],
        image: '/images/berita/kirab-gunungan-budaya.jpg',
        imageAttribution:
            'Foto ilustrasi kegiatan sejenis: kirab gunungan hasil bumi tradisi Jawa (bukan dokumentasi langsung Dusun Pepe Tambak). Sumber: Novanbae321 — CC BY-SA 4.0 (Wikimedia Commons).',
        imageSourceUrl:
            'https://commons.wikimedia.org/wiki/File:Kirab_sesaji.jpg',
    },
];
