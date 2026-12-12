export type ServiceCategory =
    | 'Administrasi Kependudukan'
    | 'Surat Keterangan'
    | 'Administrasi Umum'
    | 'Pelayanan Sosial'
    | 'Pemberdayaan Masyarakat';

export interface VillageService {
    id: number;
    code: string;
    slug: string;
    name: string;
    category: ServiceCategory;
    summary: string;
    description: string[];
    requirements: string[];
    steps: string[];
    estimatedTime: string;
    feeInfo: string;
    additionalInfo: string;
    featured?: boolean;
}

export const serviceCategories: Array<'Semua' | ServiceCategory> = [
    'Semua',
    'Administrasi Kependudukan',
    'Surat Keterangan',
    'Administrasi Umum',
    'Pelayanan Sosial',
    'Pemberdayaan Masyarakat',
];

export const generalServiceFlow = [
    {
        step: '01',
        title: 'Pilih layanan yang dibutuhkan',
        description:
            'Telusuri katalog atau gunakan pencarian untuk menemukan informasi layanan yang sesuai dengan keperluan Anda.',
    },
    {
        step: '02',
        title: 'Pelajari persyaratan',
        description:
            'Periksa rincian berkas pendukung yang tercantum pada halaman detail layanan (konfirmasi ulang di loket desa).',
    },
    {
        step: '03',
        title: 'Siapkan dokumen',
        description:
            'Lengkapi dokumen asli maupun salinan sesuai ketentuan sebelum datang ke Balai Desa atau loket pelayanan.',
    },
    {
        step: '04',
        title: 'Ikuti prosedur pelayanan',
        description:
            'Serahkan berkas kepada petugas pelayanan desa untuk proses verifikasi dan penerbitan dokumen.',
    },
];

/**
 * Data contoh layanan desa (dummy) untuk pratinjau katalog Layanan PepePort.
 * Seluruh persyaratan, estimasi waktu, biaya, dan alur bersifat informasi contoh
 * dan wajib dikonfirmasi ulang sesuai kebijakan resmi Pemerintah Desa Pepe.
 */
export const dummyServices: VillageService[] = [
    {
        id: 1,
        code: '01',
        slug: 'pengantar-ktp-dan-pemutakhiran-kartu-keluarga',
        name: 'Pengantar KTP & Pemutakhiran Kartu Keluarga',
        category: 'Administrasi Kependudukan',
        summary:
            'Panduan umum pengurusan surat pengantar perekaman KTP elektronik dan pembaruan data anggota Kartu Keluarga.',
        description: [
            'Layanan ini menyajikan gambaran umum pengurusan surat pengantar dari tingkat desa sebelum pemohon melanjutkan proses administrasi kependudukan di kecamatan atau dinas terkait.',
            'Seluruh daftar berkas, waktu penyelesaian, dan ketentuan pada halaman ini masih bersifat informasi contoh — perlu konfirmasi perangkat desa sebelum digunakan sebagai acuan resmi.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): Surat pengantar RT/RW setempat.',
            'Contoh dokumen umum: Kartu Keluarga (KK) asli dan/atau salinan terbaru.',
            'Contoh dokumen umum: Dokumen pendukung perubahan data (seperti akta kelahiran/nikah bila relevan).',
        ],
        steps: [
            'Contoh alur: Pemohon menyiapkan dokumen identitas dan pengantar lingkungan.',
            'Contoh alur: Datang ke loket pelayanan Balai Desa pada jam operasional resmi.',
            'Contoh alur: Petugas memverifikasi kelengkapan berkas dan menerbitkan surat pengantar.',
            'Contoh alur: Pemohon membawa surat pengantar ke kantor kecamatan/Dukcapil sesuai arahan petugas.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Persyaratan spesifik dapat berbeda untuk permohonan baru, pembaruan data, atau penggantian dokumen hilang/rusak.',
        featured: true,
    },
    {
        id: 2,
        code: '02',
        slug: 'surat-keterangan-domisili-warga',
        name: 'Surat Keterangan Domisili Warga',
        category: 'Surat Keterangan',
        summary:
            'Informasi contoh mengenai pengajuan surat keterangan tempat tinggal untuk keperluan administrasi, pekerjaan, atau pendidikan.',
        description: [
            'Surat Keterangan Domisili umumnya diperlukan warga sebagai dokumen pendukung keterangan tempat tinggal sementara maupun tetap sesuai domisili wilayah desa.',
            'Rincian persyaratan dan masa berlaku dokumen pada halaman ini merupakan data contoh (placeholder) dan menunggu verifikasi resmi dari Pemerintah Desa Pepe.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): KTP atau identitas diri pemohon.',
            'Contoh dokumen umum: Kartu Keluarga (KK) atau surat pengantar RT/RW.',
            'Contoh dokumen umum: Keterangan tujuan penggunaan surat.',
        ],
        steps: [
            'Contoh alur: Pemohon memastikan kelengkapan identitas dan pengantar lingkungan.',
            'Contoh alur: Mengajukan permohonan langsung melalui petugas pelayanan di Balai Desa.',
            'Contoh alur: Petugas melakukan pencatatan dan pemeriksaan data wilayah.',
            'Contoh alur: Dokumen ditandatangani pejabat berwenang dan diserahkan kepada pemohon.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Warga pendatang disarankan menanyakan ketentuan tambahan langsung ke perangkat lingkungan atau loket desa.',
        featured: true,
    },
    {
        id: 3,
        code: '03',
        slug: 'surat-keterangan-usaha-mikro-warga',
        name: 'Surat Keterangan Usaha (SKU) Warga',
        category: 'Surat Keterangan',
        summary:
            'Gambaran umum pengurusan surat keterangan keberadaan usaha mikro bagi pelaku UMKM di wilayah Desa Pepe.',
        description: [
            'Surat Keterangan Usaha sering dibutuhkan pelaku usaha mikro sebagai kelengkapan administrasi kemitraan, pembinaan, atau pengajuan perizinan lanjutan.',
            'Informasi persyaratan di bawah ini adalah contoh generik yang masih perlu dikonfirmasi kepada perangkat Desa Pepe.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): KTP dan Kartu Keluarga pemilik usaha.',
            'Contoh dokumen umum: Surat pengantar RT/RW yang menerangkan lokasi usaha.',
            'Contoh dokumen umum: Informasi ringkas bidang dan alamat tempat usaha.',
        ],
        steps: [
            'Contoh alur: Pelaku usaha melengkapi identitas diri dan keterangan lokasi usaha.',
            'Contoh alur: Menyerahkan berkas permohonan di loket pelayanan desa.',
            'Contoh alur: Verifikasi administrasi atau peninjauan lapangan bila diperlukan.',
            'Contoh alur: Penerbitan Surat Keterangan Usaha sesuai ketentuan desa.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Pelaku usaha juga dapat meninjau etalase promosi UMKM di portal PepePort.',
    },
    {
        id: 4,
        code: '04',
        slug: 'pengantar-pindah-dan-datang-penduduk',
        name: 'Pengantar Pindah & Datang Penduduk',
        category: 'Administrasi Kependudukan',
        summary:
            'Informasi contoh prosedur pengurusan pengantar perpindahan domisili masuk maupun keluar wilayah desa.',
        description: [
            'Layanan ini memberikan gambaran umum alur administrasi bagi warga yang berencana pindah domisili keluar desa atau baru menetap di wilayah Desa Pepe.',
            'Ketentuan resmi mengikuti peraturan kependudukan yang berlaku dan konfirmasi petugas pelayanan desa.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): KTP dan Kartu Keluarga asli.',
            'Contoh dokumen umum: Surat pengantar RT/RW atau surat keterangan pindah dari daerah asal (untuk warga datang).',
            'Contoh dokumen umum: Alamat tujuan atau domisili baru yang lengkap.',
        ],
        steps: [
            'Contoh alur: Pemohon melapor ke pengurus RT/RW dan menyiapkan berkas kependudukan.',
            'Contoh alur: Mengurus surat pengantar pindah/datang di kantor Balai Desa.',
            'Contoh alur: Melanjutkan proses penerbitan surat pindah (SKPWNI) ke instansi kependudukan.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Disarankan membawa dokumen keluarga lengkap untuk menghindari kekurangan berkas.',
    },
    {
        id: 5,
        code: '05',
        slug: 'surat-pengantar-umum-dan-catatan-kepolisian',
        name: 'Surat Pengantar Umum & Keperluan Kepolisian',
        category: 'Administrasi Umum',
        summary:
            'Panduan contoh pengajuan surat pengantar desa untuk keperluan administrasi umum maupun pengurusan SKCK.',
        description: [
            'Surat pengantar umum digunakan untuk berbagai keperluan administratif warga, termasuk pengantar awal pengurusan Surat Keterangan Catatan Kepolisian (SKCK) atau keperluan lamaran kerja.',
            'Daftar berkas dan waktu pelayanan yang tertera masih berupa placeholder contoh.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): KTP dan salinan Kartu Keluarga.',
            'Contoh dokumen umum: Surat pengantar dari RT/RW setempat.',
            'Contoh dokumen umum: Keterangan jenis keperluan pengantar.',
        ],
        steps: [
            'Contoh alur: Pemohon menyiapkan pengantar lingkungan dan identitas.',
            'Contoh alur: Mengajukan permohonan di loket pelayanan umum Balai Desa.',
            'Contoh alur: Petugas memverifikasi berkas dan menerbitkan surat pengantar.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Pengurusan SKCK lanjutan dilakukan di kantor kepolisian setempat setelah pengantar desa terbit.',
    },
    {
        id: 6,
        code: '06',
        slug: 'layanan-surat-keterangan-tidak-mampu-dan-sosial',
        name: 'Surat Keterangan Tidak Mampu & Bantuan Sosial',
        category: 'Pelayanan Sosial',
        summary:
            'Informasi contoh alur pengurusan surat keterangan sosial untuk keperluan keringanan biaya pendidikan atau layanan kesehatan.',
        description: [
            'Layanan sosial ini membantu warga memperoleh informasi awal mengenai pengajuan surat keterangan kondisi ekonomi untuk kebutuhan pendidikan, beasiswa, atau jaminan layanan kesehatan.',
            'Seluruh ketentuan verifikasi data sosial mengikuti kebijakan resmi desa dan data terpadu kesejahteraan.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): KTP dan Kartu Keluarga pemohon.',
            'Contoh dokumen umum: Surat pengantar RT/RW yang mengetahui kondisi keluarga.',
            'Contoh dokumen umum: Dokumen tujuan pengajuan (surat dari sekolah, kampus, atau fasilitas kesehatan).',
        ],
        steps: [
            'Contoh alur: Pemohon berkonsultasi dengan pengurus lingkungan/RT setempat.',
            'Contoh alur: Menyerahkan dokumen permohonan kepada petugas pelayanan sosial desa.',
            'Contoh alur: Verifikasi data oleh perangkat desa sesuai prosedur yang berlaku.',
            'Contoh alur: Penyerahan surat keterangan resmi kepada pemohon.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Pemohon dianjurkan membawa surat rujukan dari instansi tujuan agar redaksi surat sesuai.',
    },
    {
        id: 7,
        code: '07',
        slug: 'rekomendasi-kegiatan-komunitas-dan-fasilitas-desa',
        name: 'Rekomendasi Kegiatan Komunitas & Pemberdayaan',
        category: 'Pemberdayaan Masyarakat',
        summary:
            'Informasi contoh permohonan surat rekomendasi atau izin pemanfaatan ruang publik untuk kegiatan warga dan komunitas.',
        description: [
            'Layanan ini ditujukan bagi kelompok masyarakat, karang taruna, atau pelaku pemberdayaan warga yang membutuhkan rekomendasi kegiatan sosial maupun penggunaan fasilitas umum desa.',
            'Persyaratan dan mekanisme persetujuan masih bersifat contoh dan menunggu ketentuan resmi Pemerintah Desa Pepe.',
        ],
        requirements: [
            'Contoh dokumen umum (perlu konfirmasi loket desa): Proposal singkat atau surat permohonan kegiatan.',
            'Contoh dokumen umum: Identitas penanggung jawab kegiatan.',
            'Contoh dokumen umum: Rincian waktu, lokasi, dan perkiraan jumlah peserta.',
        ],
        steps: [
            'Contoh alur: Panitia/komunitas menyusun surat permohonan dan jadwal acara.',
            'Contoh alur: Menyampaikan permohonan ke sekretariat Balai Desa.',
            'Contoh alur: Koordinasi jadwal dan ketersediaan fasilitas bersama perangkat desa.',
            'Contoh alur: Penerbitan surat rekomendasi atau persetujuan kegiatan.',
        ],
        estimatedTime: 'Informasi contoh — perlu konfirmasi perangkat desa',
        feeInfo: 'Menunggu ketentuan resmi Desa Pepe (Placeholder)',
        additionalInfo:
            'Catatan placeholder: Ajukan permohonan jauh hari sebelum pelaksanaan agar jadwal kegiatan dapat dikoordinasikan.',
    },
];
