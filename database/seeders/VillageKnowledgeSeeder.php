<?php

namespace Database\Seeders;

use App\Models\VillageKnowledge;
use Illuminate\Database\Seeder;

class VillageKnowledgeSeeder extends Seeder
{
    /**
     * Slug entri layanan lama yang digantikan oleh integrasi katalog 16 layanan 8D-9B.
     * Dinonaktifkan secara aman tanpa menghapus record historis.
     *
     * @var list<string>
     */
    public const LEGACY_SERVICE_KNOWLEDGE_SLUGS = [
        'layanan-domisili',
        'layanan-ktp-kk',
        'layanan-sku',
        'transparansi-ppid',
    ];

    /**
     * Seed dan selaraskan entri dasar basis pengetahuan PepeBot secara idempoten.
     */
    public function run(): void
    {
        VillageKnowledge::query()
            ->whereIn('slug', self::LEGACY_SERVICE_KNOWLEDGE_SLUGS)
            ->update([
                'is_active' => false,
                'is_verified' => false,
                'verified_by' => null,
                'verified_at' => null,
            ]);

        $entries = [
            [
                'slug' => 'profil-desa',
                'title' => 'Profil Resmi Desa Pepe',
                'category' => 'Profil Desa',
                'reference_url' => '/profil-desa',
                'keywords' => [
                    'profil',
                    'profil desa',
                    'tentang desa',
                    'desa pepe',
                    'alamat',
                    'alamat kantor',
                    'lokasi balai desa',
                    'kontak',
                    'telepon',
                    'email',
                    'instagram',
                    'kode pos',
                    'kode desa',
                    'koordinat',
                    'peta',
                    'jam pelayanan',
                    'sejarah',
                    'visi',
                    'misi',
                    'perangkat desa',
                    'kepala desa',
                    'luas wilayah',
                    'penduduk',
                ],
                'summary' => 'Identitas resmi Desa Pepe (Kecamatan Sedati, Kabupaten Sidoarjo, Provinsi Jawa Timur): kode desa 3515172002, kode pos 61253, alamat kantor di Jalan H. Soelaiman No. 1, Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo, telepon 085179704781, email pepe@sidoarjokab.go.id, Instagram @pemdes_pepe (https://www.instagram.com/pemdes_pepe), serta koordinat -7.4032283, 112.7683818. Data sejarah desa, visi dan misi, nama kepala/perangkat desa, jumlah penduduk, luas wilayah, potensi, fasilitas umum, dan jam operasional belum tersedia/masih menunggu verifikasi resmi Pemerintah Desa Pepe.',
                'content' => null,
                'is_verified' => true,
            ],
            [
                'slug' => 'layanan-katalog',
                'title' => 'Katalog Layanan Administrasi Desa & Adminduk (PLAVON)',
                'category' => 'Layanan Desa',
                'reference_url' => '/layanan',
                'keywords' => [
                    'layanan',
                    'pelayanan',
                    'layanan desa',
                    'katalog layanan',
                    'daftar layanan',
                    'semua layanan',
                    'apa saja layanan',
                    'administrasi',
                    'mengurus surat',
                    'persyaratan',
                    'alur pelayanan',
                    'plavon',
                    'adminduk',
                    'kantor desa',
                ],
                'summary' => 'Katalog Layanan PepePort terbagi menjadi dua jalur: (1) 9 Layanan Administrasi Desa (Domisili Usaha, Domisili Tempat Tinggal, SKTM, Belum Menikah, Beda Nama, Penghasilan, Surat Keterangan Kematian, Pembaharuan Desil DTSEN, KIS BPJS PBPU Pemda) yang diurus langsung di Kantor Desa Pepe, dan (2) 7 Kelompok Adminduk (KK, Pindah Keluar, Pindah Masuk, Akta Kelahiran, KTP, Akta Kematian, KIA) yang diajukan mandiri melalui PLAVON Sidoarjo (https://plavon.sidoarjokab.go.id/). PepePort hanya portal informasi dan tidak menerima pengajuan atau unggahan dokumen warga.',
                'content' => 'Status masing-masing entri pada katalog layanan tetap mengikuti status verifikasi resmi (is_verified) di database.',
                'is_verified' => false,
            ],
            [
                'slug' => 'kegiatan-indeks',
                'title' => 'Kegiatan dan Agenda Desa',
                'category' => 'Kegiatan Desa',
                'reference_url' => '/kegiatan',
                'keywords' => [
                    'kegiatan',
                    'agenda',
                    'kegiatan desa',
                    'agenda desa',
                    'akan datang',
                    'kalender kegiatan',
                    'jadwal acara',
                ],
                'summary' => 'Halaman Kegiatan dan Agenda Desa menampilkan struktur daftar agenda dan kalender kegiatan. Agenda kegiatan dan galeri foto resmi Desa Pepe belum tersedia (pada situs resmi desa masih berstatus Belum ada agenda) sehingga item contoh pada halaman ini masih menunggu publikasi resmi Pemerintah Desa Pepe.',
                'content' => null,
                'is_verified' => false,
            ],
            [
                'slug' => 'umkm-katalog',
                'title' => 'Katalog UMKM Desa Pepe',
                'category' => 'Katalog UMKM',
                'reference_url' => '/umkm',
                'keywords' => [
                    'umkm',
                    'produk',
                    'katalog',
                    'katalog umkm',
                    'daftar umkm',
                    'kategori umkm',
                    'produk lokal',
                    'usaha warga',
                    'daftar usaha',
                ],
                'summary' => 'Katalog UMKM Desa Pepe (/umkm) hanya menayangkan pelaku usaha warga yang telah terverifikasi resmi oleh Pemerintah Desa Pepe. Rincian jumlah usaha, kategori resmi, dan daftar usaha diselaraskan langsung dari basis data terverifikasi.',
                'content' => null,
                'is_verified' => false,
            ],
            [
                'slug' => 'berita-indeks',
                'title' => 'Berita & Informasi Desa',
                'category' => 'Berita & Pengumuman',
                'reference_url' => '/berita',
                'keywords' => [
                    'berita',
                    'pengumuman',
                    'berita desa',
                    'informasi terbaru',
                    'kabar desa',
                    'artikel',
                ],
                'summary' => 'Halaman Berita & Informasi Desa menampilkan artikel contoh lintas kategori sebagai pratinjau portal berita dan masih menunggu integrasi publikasi resmi Pemerintah Desa Pepe.',
                'content' => null,
                'is_verified' => false,
            ],
        ];

        foreach ($entries as $entry) {
            $knowledge = VillageKnowledge::query()->firstOrNew([
                'slug' => $entry['slug'],
            ]);

            $alreadyVerifiedByAdmin = $knowledge->exists && $knowledge->is_verified && $knowledge->verified_by !== null;

            $knowledge->forceFill([
                'slug' => $entry['slug'],
                'title' => $entry['title'],
                'category' => $entry['category'],
                'reference_url' => $entry['reference_url'],
                'keywords' => $entry['keywords'],
                'summary' => $entry['summary'],
                'content' => $entry['content'],
                'is_verified' => $alreadyVerifiedByAdmin ? true : (bool) $entry['is_verified'],
                'is_active' => true,
                'source_type' => 'manual',
                'source_id' => null,
                'verified_by' => $alreadyVerifiedByAdmin ? $knowledge->verified_by : null,
                'verified_at' => $alreadyVerifiedByAdmin
                    ? $knowledge->verified_at
                    : ($entry['is_verified'] ? now() : null),
            ])->save();
        }
    }
}
