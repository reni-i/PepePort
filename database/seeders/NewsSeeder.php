<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;

class NewsSeeder extends Seeder
{
    /**
     * Seed 9 berita terverifikasi Desa Pepe tanpa menghapus data yang sudah ada.
     */
    public function run(): void
    {
        foreach ($this->verifiedArticles() as $item) {
            $paragraphs = array_map(
                static fn (string $paragraph): string => '<p>'.e($paragraph).'</p>',
                $item['paragraphs'],
            );

            $htmlContent = implode("\n", $paragraphs);

            News::query()->firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'category' => $item['category'],
                    'excerpt' => $item['excerpt'],
                    'content' => $htmlContent,
                    'image_path' => $item['image'],
                    'image_attribution' => $item['imageAttribution'] ?? null,
                    'image_source_url' => $item['imageSourceUrl'] ?? null,
                    'author' => $item['author'],
                    'source_name' => $item['sourceName'],
                    'source_url' => $item['sourceUrl'],
                    'read_time' => $item['readTime'],
                    'published_at' => $item['publishedAt'],
                    'status' => News::STATUS_PUBLISHED,
                    'is_featured' => $item['featured'] ?? false,
                ],
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function verifiedArticles(): array
    {
        return [
            [
                'slug' => 'sekcam-sedati-dan-kades-pepe-sidak-pengaspalan-jalan-desa-pepe',
                'title' => 'Sekcam Sedati dan Kades Pepe Tinjau Hasil Pengaspalan Jalan di Depan Balai Desa',
                'category' => 'Kegiatan',
                'publishedAt' => '2026-12-04 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman IndoIndikator)',
                'sourceName' => 'IndoIndikator.com',
                'sourceUrl' => 'https://www.indoindikator.com/berita/4123267338/sekcam-sedati-sidak-pengaspalan-jalan-desa-pepe-kades-usul-betonisas',
                'excerpt' => 'Sekretaris Kecamatan Sedati bersama Kepala Desa Pepe meninjau hasil pengaspalan jalan di depan Balai Desa Pepe pada 4 Desember 2026 untuk memastikan kelayakan akses warga.',
                'paragraphs' => [
                    'Sekretaris Kecamatan (Sekcam) Sedati Trilaksono Budi Santoso bersama Kepala Desa Pepe Muhammad Yasir melakukan inspeksi mendadak (sidak) terhadap pekerjaan pengaspalan jalan di depan Balai Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo, pada Jumat, 4 Desember 2026 sekitar pukul 09.00 WIB.',
                    'Peninjauan lapangan dilakukan untuk memeriksa kualitas hasil pengerjaan pada ruas jalan yang sebelumnya dikeluhkan warga karena rusak dan berlubang sehingga dapat kembali dilalui pengguna jalan dengan aman.',
                    'Dalam kesempatan tersebut, jajaran Kecamatan Sedati dan Pemerintah Desa Pepe menekankan pentingnya pengawalan sinergis antara pemerintah desa, kecamatan, hingga pemerintah kabupaten dan dinas teknis terkait agar program perbaikan infrastruktur di wilayah Desa Pepe tepat sasaran.',
                ],
                'image' => '/images/berita/perbaikan-jalan-aspal.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: perbaikan jalan aspal di Indonesia (bukan dokumentasi lokasi Desa Pepe). Sumber: SATELIT BM9 — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Perbaikan_Jalan_Aspal_Di_Kebumen.jpg',
                'featured' => true,
            ],
            [
                'slug' => 'pemdes-pepe-dan-polsek-sedati-gelar-sosialisasi-agen-perlinsos',
                'title' => 'Pemdes Pepe dan Polsek Sedati Gelar Sosialisasi Perlindungan Sosial dan Registrasi Ulang Agen Perlinsos',
                'category' => 'Layanan',
                'publishedAt' => '2026-11-30 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman Gelora Jatim)',
                'sourceName' => 'Gelora Jatim',
                'sourceUrl' => 'https://gelorajatim.com/pemdes-pepe-bersama-polsek-sedati-gelar-sosialisasi-perlindungan-sosial-dan-registrasi-ulang-agen-perlinsos/',
                'excerpt' => 'Pemerintah Desa Pepe bersama Polsek Sedati menyelenggarakan sosialisasi program perlindungan sosial dan pembaruan data agen Perlinsos di Balai Desa Pepe pada 27 November 2026.',
                'paragraphs' => [
                    'Pemerintah Desa Pepe menggelar kegiatan Sosialisasi Perlindungan Sosial sekaligus Registrasi Ulang Agen Perlindungan Sosial (Perlinsos) di Balai Desa Pepe pada Jumat, 27 November 2026 dengan melibatkan jajaran Polsek Sedati.',
                    'Melalui kegiatan ini, para agen Perlinsos di wilayah Desa Pepe dibekali penyegaran mengenai tugas dan tanggung jawab dalam penyampaian informasi serta pelayanan terkait program perlindungan sosial bagi masyarakat.',
                    'Selain sesi sosialisasi, dilakukan pula registrasi ulang sebagai pembaruan data administrasi keaktifan agen di Desa Pepe guna mendukung pelayanan publik yang lebih tertib dan terkoordinasi.',
                ],
                'image' => '/images/berita/musyawarah-balai-desa.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: musyawarah warga di balai desa (bukan dokumentasi kegiatan Desa Pepe). Sumber: Ahmozy Kebumen — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Musyawarah_awal_Kebersamaan.jpg',
            ],
            [
                'slug' => 'pelantikan-khamdi-bachtiar-sebagai-kaur-kesra-desa-pepe',
                'title' => 'Pemdes Pepe Lantik Khamdi Bachtiar sebagai Kaur Kesra untuk Perkuat Pelayanan Masyarakat',
                'category' => 'Pengumuman',
                'publishedAt' => '2026-11-03 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman Gelora Jatim)',
                'sourceName' => 'Gelora Jatim',
                'sourceUrl' => 'https://gelorajatim.com/khamdi-bachtiar-resmi-dilantik-sebagai-kaur-kesra-desa-pepe-pemdes-perkuat-pelayanan-masyarakat/',
                'excerpt' => 'Kepala Desa Pepe Moh. Yasir melantik Khamdi Bachtiar sebagai Kepala Urusan Kesejahteraan Rakyat (Kaur Kesra) Desa Pepe dengan dihadiri unsur Forkopimka Sedati.',
                'paragraphs' => [
                    'Pemerintah Desa Pepe melaksanakan pelantikan perangkat desa untuk jabatan Kepala Urusan Kesejahteraan Rakyat (Kaur Kesra) yang dipimpin langsung oleh Kepala Desa Pepe Moh. Yasir serta dihadiri unsur Forkopimka Sedati.',
                    'Dalam prosesi tersebut, Khamdi Bachtiar mengikuti pengambilan sumpah jabatan untuk mengemban tugas di bidang kesejahteraan rakyat yang mencakup urusan sosial kemasyarakatan, keagamaan, serta dukungan program kesejahteraan warga.',
                    'Pemerintah Desa Pepe berharap pengisian jabatan ini semakin memperkuat koordinasi antarperangkat desa sehingga penyelenggaraan layanan masyarakat di Desa Pepe berjalan responsif dan berkesinambungan.',
                ],
                'image' => null,
            ],
            [
                'slug' => 'polresta-sidoarjo-curhat-kamtibmas-warga-desa-pepe',
                'title' => 'Polresta Sidoarjo Gelar Curhat Kamtibmas Bersama Warga di Balai Desa Pepe',
                'category' => 'Kegiatan',
                'publishedAt' => '2026-08-26 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman BeritaJatim)',
                'sourceName' => 'BeritaJatim.com',
                'sourceUrl' => 'https://beritajatim.com/polresta-sidoarjo-curhat-kamtibmas-bersama-warga-desa-pepe',
                'excerpt' => 'Forum dialog keamanan dan ketertiban masyarakat digelar Satbinmas Polresta Sidoarjo bersama Polsek Sedati, Pemdes Pepe, dan warga di Balai Desa Pepe.',
                'paragraphs' => [
                    'Polresta Sidoarjo bersama Polsek Sedati menggelar kegiatan Curhat Kamtibmas bersama Pemerintah Desa dan warga Desa Pepe di Balai Desa Pepe pada Rabu, 26 Agustus 2026.',
                    'Kegiatan ini dihadiri Kasat Binmas Polresta Sidoarjo Kompol Inggit Prasetiyanto, Kepala Desa Pepe Moh. Yasir, Kanit Binmas Polsek Sedati Ipda M. Zainal, jajaran personel Polsek Sedati, perangkat desa, dan warga setempat.',
                    'Melalui forum dialog tersebut, warga diberi ruang untuk menyampaikan informasi, aspirasi, maupun masukan terkait situasi keamanan dan ketertiban lingkungan tempat tinggal secara langsung kepada pihak kepolisian dan pemerintah desa.',
                ],
                'image' => '/images/berita/curhat-kamtibmas.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: forum dialog Jumat Curhat antara unsur kepolisian, perangkat wilayah, dan warga di daerah lain (bukan dokumentasi kegiatan Desa Pepe maupun Polresta Sidoarjo). Sumber: Jayengrono — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:1._jumat_curhat_2.jpg',
            ],
            [
                'slug' => 'ruwat-dan-tasyakuran-desa-pepe-lakon-wahyu-katentreman',
                'title' => 'Ruwat dan Tasyakuran Desa Pepe Angkat Lakon Wayang Kulit Wahyu Katentreman',
                'category' => 'Kegiatan',
                'publishedAt' => '2026-06-28 09:00:00',
                'readTime' => '3 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman Gelora Jatim & Jejak Pos)',
                'sourceName' => 'Gelora Jatim & Jejak Pos',
                'sourceUrl' => 'https://gelorajatim.com/kades-pepe-yasir-ruwat-desa-sebagai-bentuk-melestarikan-tradisi-sehingga-mampu-memperkuat-solidaritas-sosial-menegaskan-nilai-gotong-royong/',
                'excerpt' => 'Rangkaian Ruwat dan Tasyakuran Desa Pepe pada 26–27 Juni 2026 diisi Khatmil Qur’an, Hadrah ISHARI, campursari, dan wayang kulit oleh Dalang Ki Didik Sasmito Aji.',
                'paragraphs' => [
                    'Desa Pepe menggelar rangkaian Ruwat Desa dan Tasyakuran Desa pada 26–27 Juni 2026 di Balai Desa Pepe sebagai wujud syukur warga, pelestarian tradisi lokal, dan penguatan solidaritas sosial.',
                    'Rangkaian hari pertama pada Jumat, 26 Juni 2026 dibuka dengan pembacaan Khatmil Qur’an dan kesenian Hadrah bersama ISHARI PAC Sedati. Pada puncak acara Sabtu, 27 Juni 2026, digelar hiburan campursari serta pagelaran wayang kulit semalam suntuk bersama Dalang Ki Didik Sasmito Aji dengan lakon “Wahyu Katentreman”.',
                    'Acara dihadiri Kepala Desa Pepe Moch. Yasir bersama perangkat desa, Ketua BPD Ali Maskuri, Ketua Panitia M. Nadlir, jajaran LPMD, TP PKK, Karang Taruna, Ketua RT/RW, serta Forkopimka Sedati.',
                ],
                'image' => '/images/berita/kesenian-wayang-kulit.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: pagelaran kesenian wayang kulit Jawa (bukan dokumentasi langsung acara Desa Pepe). Sumber: Ivuvisual — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Kesenian_Wayang_Kulit.jpg',
            ],
            [
                'slug' => 'pemdes-pepe-ikuti-pelatihan-ai-dan-penguatan-ppid-diskominfo-sidoarjo',
                'title' => 'Pemdes Pepe Ikuti Pelatihan Konten AI dan Penguatan PPID Diskominfo Sidoarjo',
                'category' => 'Layanan',
                'publishedAt' => '2026-06-17 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Pemdes Pepe (pepe-sedati.desa.id)',
                'sourceName' => 'Website Resmi Desa Pepe',
                'sourceUrl' => 'https://pepe-sedati.desa.id/artikel/2026/06/17/pelatihan-ai-dan-penguatan-ppid-dorong-transparansi-informasi-desa-yang-lebih-optimal',
                'excerpt' => 'Pemerintah Desa Pepe mengikuti pelatihan penyusunan konten informasi berbasis AI dan penguatan Pejabat Pengelola Informasi dan Dokumentasi (PPID) di BKD Sidoarjo.',
                'paragraphs' => [
                    'Pemerintah Desa Pepe mengikuti kegiatan Pelatihan Konten Berbasis Artificial Intelligence (AI) dan Optimalisasi Penguatan Pejabat Pengelola Informasi dan Dokumentasi (PPID) yang diselenggarakan Diskominfo Kabupaten Sidoarjo di Badan Kepegawaian Daerah (BKD) Sidoarjo, Rabu, 17 Juni 2026.',
                    'Kegiatan ini diikuti perwakilan pemerintah desa se-Kabupaten Sidoarjo guna meningkatkan kapasitas aparatur desa dalam menyusun konten informasi publik yang efektif dan akurat sekaligus memperkuat tata kelola dokumentasi PPID.',
                    'Pemerintah Desa Pepe berharap peningkatan kompetensi pengelolaan informasi ini mendukung layanan informasi desa yang semakin cepat, tepat, dan dapat dipertanggungjawabkan kepada warga.',
                ],
                'image' => '/images/berita/bimtek-literasi-digital.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: peserta mengikuti bimbingan teknis perangkat komputer dan aplikasi informasi (bukan dokumentasi acara Pemdes Pepe). Sumber: Lentera Praditya Ganapatih — CC0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Bimbingan_Teknis_Terkini.jpg',
            ],
            [
                'slug' => 'bumdes-karya-mandiri-desa-pepe-perluas-usaha-ayam-petelur',
                'title' => 'BUMDes Karya Mandiri Desa Pepe Kembangkan Unit Usaha Ayam Petelur untuk Ketahanan Pangan',
                'category' => 'Ekonomi Desa',
                'publishedAt' => '2026-01-20 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman Cakrawala.co)',
                'sourceName' => 'Cakrawala.co',
                'sourceUrl' => 'https://www.cakrawala.co/daerah/77516589010/ketahanan-pangan-bumdes-karya-mandiri-desa-pepe-perluas-usaha-di-ayam-petelur',
                'excerpt' => 'BUMDes Karya Mandiri Desa Pepe menyiapkan unit peternakan ayam petelur sebanyak 432 ekor sebagai bagian dari program penguatan ketahanan pangan desa.',
                'paragraphs' => [
                    'Badan Usaha Milik Desa (BUMDes) Karya Mandiri Desa Pepe mengembangkan unit usaha di sektor peternakan ayam petelur sebagai bagian dari program ketahanan pangan tingkat desa.',
                    'Menurut keterangan Direktur BUMDes Karya Mandiri Nur Hayat sebagaimana dikutip Cakrawala.co, unit usaha tersebut menyiapkan 432 ekor ayam dengan pengelolaan perawatan dan pemberian pakan terstruktur oleh petugas khusus setiap pagi dan sore.',
                    'Pengembangan unit pangan desa ini diharapkan dapat memperkuat ketahanan pangan sekaligus memberi kontribusi ekonomi bagi Desa Pepe.',
                ],
                'image' => '/images/berita/peternakan-ayam-petelur.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: peternakan ayam petelur di Jawa Timur (bukan dokumentasi unit BUMDes Desa Pepe). Sumber: Achmad Fazeri — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Senyum_Peternak_Ayam_Petelur.jpg',
            ],
            [
                'slug' => 'pertemuan-rutin-139-kpm-pkh-desa-pepe',
                'title' => 'Pertemuan Rutin 139 KPM PKH Desa Pepe Perkuat Komitmen Kesejahteraan Keluarga',
                'category' => 'Pengumuman',
                'publishedAt' => '2025-12-16 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman RepublikNews)',
                'sourceName' => 'RepublikNews.com',
                'sourceUrl' => 'https://republiknews.com/pertemuan-pkh-desa-pepe-perkuat-komitmen-kesejahteraan-keluarga/',
                'excerpt' => 'Sebanyak 139 Keluarga Penerima Manfaat (KPM) PKH Desa Pepe mengikuti pertemuan rutin pendampingan di Balai Desa Pepe bersama Kepala Desa dan Pendamping PKH.',
                'paragraphs' => [
                    'Program Keluarga Harapan (PKH) Desa Pepe menyelenggarakan pertemuan rutin bersama 139 Keluarga Penerima Manfaat (KPM) di Balai Desa Pepe pada Selasa, 16 Desember 2025.',
                    'Kegiatan ini dihadiri Kepala Desa Pepe M. Yasir dan Pendamping PKH Desa Pepe Nurul Rosita dalam rangka pembinaan hak dan kewajiban penerima manfaat serta pemantauan pemanfaatan bantuan sosial.',
                    'Dalam arahannya, penerima manfaat diimbau menggunakan bantuan secara bijak untuk mendukung kebutuhan pendidikan anak serta pemeriksaan kesehatan keluarga bagi ibu hamil, balita, dan lansia.',
                ],
                'image' => '/images/berita/layanan-kesehatan-keluarga.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: layanan kesehatan ibu dan balita tingkat desa (bukan dokumentasi kegiatan Desa Pepe). Sumber: Kanoman123 — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Kegiatan_Posyandu_Desa_Kanoman.jpg',
            ],
            [
                'slug' => 'peringatan-maulid-nabi-dusun-pepe-tambak-kirab-gunungan',
                'title' => 'Warga Dusun Pepe Tambak Meriahkan Maulid Nabi dengan Kirab Gunungan dan Tabligh Akbar',
                'category' => 'Kegiatan',
                'publishedAt' => '2025-09-07 09:00:00',
                'readTime' => '2 menit baca',
                'author' => 'Redaksi PepePort (Rangkuman B-News.id)',
                'sourceName' => 'B-News.id',
                'sourceUrl' => 'https://b-news.id/baca-9405-desa-pepe-sedati-sidoarjo-meriahkan-maulid-nabi-dengan-kirab-gunungan-dan-tabligh-akbar',
                'excerpt' => 'Ratusan warga Dusun Pepe Tambak, Desa Pepe mengikuti kirab gunungan dan pengajian umum dalam rangka peringatan Maulid Nabi SAW di halaman Masjid Darussalam.',
                'paragraphs' => [
                    'Warga Dusun Pepe Tambak, Desa Pepe, memperingati Maulid Nabi Muhammad SAW pada 4 September 2025 di halaman Masjid Darussalam dengan rangkaian kirab gunungan, pembacaan sholawat, dan tabligh akbar.',
                    'Rangkaian pengajian umum tersebut menghadirkan KH Abdul Qoyum Manshur dari Lasem, Gus Sadullah Syarofi dari Mojokerto, dan Ustadz M Firman Achsani dari Sidoarjo, serta diikuti antusias oleh ratusan warga.',
                    'Kepala Desa Pepe Moh. Yasir, SH yang turut hadir menyampaikan apresiasi atas kekompakan warga Dusun Pepe Tambak dalam mempersiapkan dan menyukseskan kegiatan keagamaan masyarakat tersebut.',
                ],
                'image' => '/images/berita/kirab-gunungan-budaya.jpg',
                'imageAttribution' => 'Foto ilustrasi kegiatan sejenis: kirab gunungan hasil bumi tradisi Jawa (bukan dokumentasi langsung Dusun Pepe Tambak). Sumber: Novanbae321 — CC BY-SA 4.0 (Wikimedia Commons).',
                'imageSourceUrl' => 'https://commons.wikimedia.org/wiki/File:Kirab_sesaji.jpg',
            ],
        ];
    }
}
