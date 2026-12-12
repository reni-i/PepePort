<?php

namespace Database\Seeders;

use App\Models\VillageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VillageServiceSeeder extends Seeder
{
    /**
     * Slug layanan contoh lama yang dinonaktifkan secara aman (diarsipkan tanpa dihapus)
     * apabila masih berstatus placeholder/belum terverifikasi resmi.
     *
     * @var list<string>
     */
    public const LEGACY_DUMMY_SLUGS = [
        'pengantar-ktp-dan-pemutakhiran-kartu-keluarga',
        'surat-keterangan-domisili-warga',
        'surat-keterangan-usaha-mikro-warga',
        'pengantar-pindah-dan-datang-penduduk',
        'surat-pengantar-umum-dan-catatan-kepolisian',
        'layanan-surat-keterangan-tidak-mampu-dan-sosial',
        'rekomendasi-kegiatan-komunitas-dan-fasilitas-desa',
    ];

    /**
     * Nonaktifkan data contoh lama secara aman tanpa menghapus record,
     * lalu seed 16 kelompok layanan resmi (9 Administrasi Desa + 7 Adminduk PLAVON)
     * dengan status awal `is_verified = false` secara idempoten.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->deactivateUnverifiedLegacyDummyServices();

            foreach ($this->officialCatalogEntries() as $entry) {
                $exists = VillageService::withTrashed()
                    ->where('slug', $entry['slug'])
                    ->exists();

                if ($exists) {
                    continue;
                }

                $subServices = $entry['sub_services'] ?? [];
                unset($entry['sub_services']);

                $service = new VillageService;
                $service->forceFill([
                    ...$entry,
                    'estimated_duration' => null,
                    'fee_information' => null,
                    'is_active' => true,
                    'is_verified' => false,
                    'verified_by' => null,
                    'verified_at' => null,
                ])->save();

                foreach ($subServices as $subIndex => $subEntry) {
                    $service->subServices()->create([
                        'title' => $subEntry['title'],
                        'slug' => $subEntry['slug'],
                        'summary' => $subEntry['summary'] ?? null,
                        'action_note' => $subEntry['action_note'] ?? null,
                        'requirements' => $subEntry['requirements'],
                        'procedures' => $subEntry['procedures'] ?? null,
                        'special_notes' => $subEntry['special_notes'] ?? null,
                        'sort_order' => $subIndex + 1,
                        'is_active' => true,
                    ]);
                }
            }
        });
    }

    private function deactivateUnverifiedLegacyDummyServices(): void
    {
        VillageService::query()
            ->whereIn('slug', self::LEGACY_DUMMY_SLUGS)
            ->where('is_verified', false)
            ->update([
                'is_active' => false,
                'is_featured' => false,
            ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function officialCatalogEntries(): array
    {
        return [
            ...$this->kantorDesaServices(),
            ...$this->plavonAdmindukServices(),
        ];
    }

    /**
     * 9 Layanan Administrasi Desa (pengurusan langsung di Kantor Desa Pepe).
     *
     * @return list<array<string, mixed>>
     */
    private function kantorDesaServices(): array
    {
        $stepsOffice = [
            'Pelajari daftar persyaratan dan ketentuan khusus layanan pada halaman ini.',
            'Siapkan seluruh berkas fisik yang dibutuhkan termasuk surat pengantar RT/RW apabila dipersyaratkan.',
            'Datang langsung ke Kantor Desa Pepe dengan membawa berkas persyaratan untuk dilayani petugas desa.',
        ];

        return [
            [
                'slug' => 'surat-keterangan-domisili-usaha',
                'title' => 'Surat Keterangan Domisili Usaha',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat keterangan keberadaan dan alamat lokasi usaha yang beroperasi di wilayah Desa Pepe.',
                'description' => implode("\n\n", [
                    'Layanan Surat Keterangan Domisili Usaha diperuntukkan bagi pelaku usaha yang menjalankan kegiatan usahanya di wilayah Desa Pepe.',
                    'Pengurusan layanan dilakukan langsung di Kantor Desa Pepe dengan membawa berkas persyaratan yang telah disiapkan.',
                ]),
                'requirements' => [
                    'Pengantar RT/RW yang menyatakan jenis usaha dan alamat usaha.',
                    'Fotokopi KK dan KTP pemilik usaha.',
                    'Akta pendirian dari notaris (jika usaha berbentuk PT/CV atau sejenisnya).',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW yang menyatakan jenis usaha dan alamat usaha',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP pemilik usaha',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Akta pendirian dari notaris',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Wajib dilampirkan jika usaha berbentuk PT/CV atau sejenisnya.',
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => [
                    'Usaha harus berlokasi di Desa Pepe.',
                    'Pemohon untuk PT/CV harus merupakan pimpinan/direktur usaha.',
                ],
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe setelah seluruh persyaratan dilengkapi.',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'slug' => 'surat-keterangan-domisili-tempat-tinggal',
                'title' => 'Surat Keterangan Domisili Tempat Tinggal',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat keterangan yang menerangkan bahwa pemohon bertempat tinggal di alamat wilayah Desa Pepe.',
                'description' => implode("\n\n", [
                    'Surat Keterangan Domisili Tempat Tinggal menerangkan alamat tempat tinggal warga di wilayah Desa Pepe sesuai pengantar RT/RW setempat.',
                    'Warga menyiapkan berkas persyaratan terlebih dahulu dan mengurusnya langsung di Kantor Desa Pepe.',
                ]),
                'requirements' => [
                    'Pengantar RT/RW yang menyatakan bahwa orang tersebut tinggal di alamat yang dimaksud di Desa Pepe.',
                    'Fotokopi KK dan KTP.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW yang menyatakan bahwa orang tersebut tinggal di alamat yang dimaksud di Desa Pepe',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => null,
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe.',
                'is_featured' => false,
                'sort_order' => 2,
            ],
            [
                'slug' => 'surat-keterangan-tidak-mampu-sktm',
                'title' => 'Surat Keterangan Tidak Mampu (SKTM)',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat keterangan kondisi ekonomi tidak mampu berdasarkan surat pengantar RT/RW setempat.',
                'description' => implode("\n\n", [
                    'Surat Keterangan Tidak Mampu (SKTM) diterbitkan oleh Pemerintah Desa Pepe untuk keperluan administrasi yang mensyaratkan keterangan kondisi ekonomi warga.',
                    'Pemohon wajib menyiapkan surat pengantar RT/RW serta fotokopi KK dan KTP sebelum datang ke Kantor Desa Pepe.',
                ]),
                'requirements' => [
                    'Pengantar RT/RW yang menyatakan bahwa yang bersangkutan benar-benar tidak mampu.',
                    'Fotokopi KK dan KTP.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW yang menyatakan bahwa yang bersangkutan benar-benar tidak mampu',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => null,
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe.',
                'is_featured' => false,
                'sort_order' => 3,
            ],
            [
                'slug' => 'surat-keterangan-belum-menikah',
                'title' => 'Surat Keterangan Belum Menikah',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat keterangan status belum menikah atau belum menikah kembali untuk berbagai keperluan administrasi.',
                'description' => implode("\n\n", [
                    'Surat Keterangan Belum Menikah menerangkan status pemohon belum menikah atau belum menikah kembali berdasarkan pengantar RT/RW.',
                    'Terdapat ketentuan materai Rp10.000 yang bersifat opsional sesuai keperluan pengajuan (misalnya KUR, KPR, pernikahan, dan keperluan sejenis).',
                ]),
                'requirements' => [
                    'Pengantar RT/RW yang menyatakan belum menikah atau belum menikah kembali.',
                    'Fotokopi KK dan KTP.',
                    'Materai Rp10.000 (opsional jika digunakan untuk keperluan KUR/KPR/pernikahan dan keperluan sejenis).',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW yang menyatakan belum menikah atau belum menikah kembali',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Materai Rp10.000',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_OPTIONAL,
                        'condition_note' => 'Bersifat opsional jika digunakan untuk keperluan KUR/KPR/pernikahan dan keperluan sejenis.',
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => [
                    'Materai Rp10.000 bersifat opsional jika digunakan untuk keperluan KUR/KPR/pernikahan dan keperluan sejenis.',
                ],
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe.',
                'is_featured' => false,
                'sort_order' => 4,
            ],
            [
                'slug' => 'surat-keterangan-beda-nama',
                'title' => 'Surat Keterangan Beda Nama',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat keterangan untuk menjelaskan perbedaan penulisan nama pada dokumen identitas/kependudukan.',
                'description' => implode("\n\n", [
                    'Surat Keterangan Beda Nama digunakan untuk menerangkan perbedaan data nama antar dokumen resmi milik pemohon, seperti akta kelahiran dan Kartu Keluarga.',
                    'Pemohon wajib membawa dokumen yang memiliki perbedaan nama serta materai Rp10.000 saat mengurus di Kantor Desa Pepe.',
                ]),
                'requirements' => [
                    'Pengantar RT/RW.',
                    'Membawa dokumen yang memiliki perbedaan nama, misalnya akta kelahiran dan KK.',
                    'Fotokopi KK dan KTP.',
                    'Materai Rp10.000 wajib.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Dokumen yang memiliki perbedaan nama (misalnya akta kelahiran dan KK)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Wajib dibawa untuk dicocokkan oleh petugas.',
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Materai Rp10.000',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Wajib.',
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => [
                    'Materai Rp10.000 wajib dilampirkan.',
                ],
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe.',
                'is_featured' => false,
                'sort_order' => 5,
            ],
            [
                'slug' => 'surat-keterangan-penghasilan',
                'title' => 'Surat Keterangan Penghasilan',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat keterangan besaran penghasilan warga dengan pengantar RT/RW dan materai Rp10.000 wajib.',
                'description' => implode("\n\n", [
                    'Surat Keterangan Penghasilan menerangkan kondisi penghasilan pemohon atau orang tua/wali untuk kebutuhan administrasi yang memerlukannya.',
                    'Pengurusan dilakukan langsung di Kantor Desa Pepe dengan melampirkan pengantar RT/RW, fotokopi KK dan KTP, serta materai Rp10.000 wajib.',
                ]),
                'requirements' => [
                    'Pengantar RT/RW.',
                    'Fotokopi KK dan KTP.',
                    'Materai Rp10.000 wajib.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Materai Rp10.000',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Wajib.',
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => [
                    'Materai Rp10.000 wajib dilampirkan.',
                ],
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe.',
                'is_featured' => false,
                'sort_order' => 6,
            ],
            [
                'slug' => 'surat-keterangan-kematian',
                'title' => 'Surat Keterangan Kematian',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Surat Keterangan Kematian tingkat desa dari Kantor Desa Pepe (berbeda dengan Akta Kematian di PLAVON).',
                'description' => implode("\n\n", [
                    'Surat Keterangan Kematian merupakan surat keterangan resmi dari Kantor Desa Pepe yang diajukan oleh ahli waris atau Ketua RT/RW.',
                    'Layanan ini berbeda dengan pengurusan Akta Kematian Disdukcapil Sidoarjo yang diajukan secara mandiri melalui portal PLAVON.',
                ]),
                'requirements' => [
                    'Pengantar RT/RW yang menyatakan tanggal dan waktu kematian di rumah (untuk kematian yang baru terjadi, maksimal 3 bulan).',
                    'Fotokopi KK dan KTP almarhum.',
                    'Fotokopi KK dan KTP pelapor.',
                    'Materai Rp10.000 wajib (apabila kematian terjadi sudah lama).',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pengantar RT/RW yang menyatakan tanggal dan waktu kematian di rumah',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Untuk kematian yang baru terjadi, maksimal 3 bulan.',
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP almarhum',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Fotokopi KK dan KTP pelapor',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Materai Rp10.000 wajib',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Wajib apabila kematian terjadi sudah lama.',
                    ],
                ],
                'procedures' => $stepsOffice,
                'special_notes' => [
                    'Pelapor harus merupakan ahli waris atau Ketua RT/RW.',
                    'Untuk kematian yang baru terjadi (maksimal 3 bulan), sertakan pengantar RT/RW yang menyatakan tanggal dan waktu kematian di rumah.',
                    'Apabila kematian terjadi sudah lama, materai Rp10.000 wajib dilampirkan.',
                    'Layanan ini adalah Surat Keterangan Kematian di Kantor Desa Pepe, bukan pengajuan Akta Kematian melalui PLAVON.',
                ],
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe. Untuk penerbitan Akta Kematian resmi Disdukcapil, gunakan layanan Akta Kematian via PLAVON.',
                'is_featured' => false,
                'sort_order' => 7,
            ],
            [
                'slug' => 'pembaharuan-desil-dtsen',
                'title' => 'Pembaharuan Desil DTSEN',
                'category' => VillageService::CATEGORY_SOCIAL,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Panduan langkah pengusulan pembaharuan desil di DTSEN melalui aplikasi Cek Bansos.',
                'description' => implode("\n\n", [
                    'Layanan ini menyajikan panduan resmi langkah demi langkah bagi warga untuk melakukan pengusulan pembaharuan desil DTSEN melalui aplikasi Cek Bansos.',
                    'PepePort hanya menampilkan panduan informasi dan tidak menyediakan formulir pengajuan pembaharuan desil.',
                ]),
                'requirements' => [
                    'Aplikasi Cek Bansos yang diunduh melalui App Store.',
                    'Data akun terdaftar pada aplikasi Cek Bansos (atau lakukan Daftar Baru).',
                    'Foto rumah untuk diunggah pada menu Tambah Usulan.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Aplikasi Cek Bansos (diunduh melalui App Store)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Akun aplikasi Cek Bansos (Daftar Baru atau masuk menggunakan data yang sudah terdaftar)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto rumah sesuai kondisi tempat tinggal',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Diunggah pada menu Tambah Usulan di aplikasi Cek Bansos.',
                    ],
                ],
                'procedures' => [
                    'Unduh aplikasi Cek Bansos melalui App Store.',
                    'Pilih Masuk dan Daftar Baru.',
                    'Jika sudah terdaftar, masuk menggunakan data yang telah didaftarkan.',
                    'Pilih Tambah Usulan.',
                    'Isi informasi yang diminta dan unggah foto rumah.',
                ],
                'special_notes' => [
                    'Usulan dilakukan melalui aplikasi Cek Bansos, bukan pengajuan melalui website PepePort.',
                    'Apabila membutuhkan informasi lanjutan, silakan berkonsultasi langsung di Kantor Desa Pepe.',
                ],
                'additional_info' => 'Ikuti panduan tahapan penggunaan aplikasi Cek Bansos secara berurutan.',
                'is_featured' => false,
                'sort_order' => 8,
            ],
            [
                'slug' => 'kis-bpjs-pbpu-pemerintah-daerah',
                'title' => 'KIS BPJS PBPU Pemerintah Daerah',
                'category' => VillageService::CATEGORY_SOCIAL,
                'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
                'external_url' => null,
                'short_description' => 'Panduan pengurusan KIS BPJS PBPU Pemerintah Daerah bagi warga ber-KTP Desa Pepe di Kantor Desa.',
                'description' => implode("\n\n", [
                    'Layanan informasi pengurusan KIS BPJS PBPU Pemerintah Daerah diperuntukkan khusus bagi warga yang memiliki KTP Desa Pepe.',
                    'Template surat pernyataan tidak mampu tersedia di Kantor Desa Pepe atau dapat diperoleh melalui Pelayanan sebelum berkas diserahkan kembali ke kantor desa.',
                ]),
                'requirements' => [
                    'Surat pernyataan tidak mampu bermaterai yang diketahui RT/RW (template tersedia di kantor desa atau dapat diperoleh melalui Pelayanan).',
                    'KTP atau akta kelahiran (jika pemohon masih di bawah umur).',
                    'KK.',
                    'Surat keterangan rawat inap/rawat jalan dari Rumah Sakit atau Puskesmas.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Surat pernyataan tidak mampu bermaterai yang diketahui RT/RW',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Template tersedia di kantor desa atau dapat diperoleh melalui Pelayanan.',
                    ],
                    [
                        'label' => 'KTP pemohon (atau akta kelahiran jika pemohon masih di bawah umur)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Gunakan akta kelahiran apabila pemohon masih di bawah umur.',
                    ],
                    [
                        'label' => 'Kartu Keluarga (KK)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Surat keterangan rawat inap/rawat jalan dari Rumah Sakit atau Puskesmas',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => [
                    'Ambil atau siapkan template surat pernyataan tidak mampu bermaterai yang tersedia di Kantor Desa Pepe / Pelayanan, lalu mintakan persetujuan RT/RW.',
                    'Lengkapi KTP (atau akta kelahiran jika di bawah umur), KK, dan surat keterangan rawat inap/rawat jalan dari Rumah Sakit atau Puskesmas.',
                    'Datang langsung ke Kantor Desa Pepe untuk pengurusan berkas.',
                ],
                'special_notes' => [
                    'Wajib memiliki KTP Desa Pepe.',
                    'Template surat pernyataan tidak mampu tersedia di kantor desa atau dapat diperoleh melalui Pelayanan.',
                ],
                'additional_info' => 'Pengurusan dilakukan langsung di Kantor Desa Pepe khusus bagi warga ber-KTP Desa Pepe.',
                'is_featured' => false,
                'sort_order' => 9,
            ],
        ];
    }

    /**
     * 7 Kelompok Layanan Administrasi Kependudukan (Adminduk) via PLAVON Sidoarjo.
     *
     * @return list<array<string, mixed>>
     */
    private function plavonAdmindukServices(): array
    {
        $plavonSteps = [
            'Buka portal resmi PLAVON Disdukcapil Sidoarjo (https://plavon.sidoarjokab.go.id/) lalu buat akun baru jika belum memiliki akun.',
            'Login ke akun PLAVON Anda.',
            'Pilih jenis pengurusan layanan kependudukan yang sesuai.',
            'Unggah foto dokumen asli secara jelas dan terbaca (bukan fotokopi).',
            'Ikuti proses verifikasi dan pemantauan pengajuan langsung melalui sistem PLAVON.',
        ];

        $plavonCommonNotes = [
            'Dokumen yang diunggah harus berupa foto dokumen asli, bukan fotokopi.',
            'Pengajuan dilakukan secara mandiri melalui PLAVON Sidoarjo (https://plavon.sidoarjokab.go.id/).',
            'PepePort hanya menyediakan informasi panduan dan tidak menerima unggahan dokumen warga.',
        ];

        return [
            [
                'slug' => 'kartu-keluarga-kk',
                'title' => 'Kartu Keluarga (KK)',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengajuan Perubahan Biodata, Pecah KK, KK Hilang, dan Pembaruan KK secara mandiri melalui PLAVON.',
                'description' => implode("\n\n", [
                    'Kelompok layanan Kartu Keluarga (KK) mencakup empat jenis pengurusan: Perubahan Biodata, Pecah KK, KK Hilang, dan Pembaruan KK.',
                    'Seluruh pengajuan dilakukan secara mandiri melalui portal resmi PLAVON Disdukcapil Sidoarjo menggunakan foto dokumen asli (bukan fotokopi).',
                ]),
                'requirements' => [
                    'Perubahan Biodata: Foto KTP pemohon, Foto KK, Foto bukti kependudukan perubahan data, Email.',
                    'Pecah KK: Foto KTP pemohon, Foto KK, Nama orang yang dipisahkan dari KK, Email.',
                    'KK Hilang: Foto surat keterangan kehilangan dari Kepolisian, Foto KTP pemohon, Email.',
                    'Pembaruan KK: Foto KTP, Foto KK, Email.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pilih sub-layanan Perubahan Biodata, Pecah KK, KK Hilang, atau Pembaruan KK di bawah untuk rincian dokumen',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Semua foto dokumen wajib berasal dari dokumen asli, bukan fotokopi.',
                    ],
                ],
                'procedures' => $plavonSteps,
                'special_notes' => $plavonCommonNotes,
                'additional_info' => 'Silakan pilih salah satu dari 4 sub-layanan Kartu Keluarga untuk memeriksa dokumen yang sesuai.',
                'is_featured' => true,
                'sort_order' => 10,
                'sub_services' => [
                    [
                        'title' => 'Perubahan Biodata KK',
                        'slug' => 'perubahan-biodata',
                        'summary' => 'Perubahan elemen biodata anggota keluarga pada Kartu Keluarga.',
                        'requirements' => [
                            ['label' => 'Foto KTP pemohon (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KK (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto bukti kependudukan untuk perubahan data di KK, misalnya akta kelahiran, ijazah, buku nikah, dan sebagainya (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Alamat email aktif', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                    [
                        'title' => 'Pecah KK',
                        'slug' => 'pecah-kk',
                        'summary' => 'Pemisahan anggota keluarga ke dalam Kartu Keluarga tersendiri.',
                        'requirements' => [
                            ['label' => 'Foto KTP pemohon (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KK (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Nama orang yang dipisahkan dari KK', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Alamat email aktif', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                    [
                        'title' => 'KK Hilang',
                        'slug' => 'kk-hilang',
                        'summary' => 'Penerbitan kembali Kartu Keluarga yang hilang.',
                        'requirements' => [
                            ['label' => 'Foto surat keterangan kehilangan dari Kepolisian (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KTP pemohon (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Alamat email aktif', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                    [
                        'title' => 'Pembaruan KK',
                        'slug' => 'pembaruan-kk',
                        'summary' => 'Pembaruan dokumen fisik/elektronik Kartu Keluarga.',
                        'requirements' => [
                            ['label' => 'Foto KTP (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KK (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Alamat email aktif', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'pindah-keluar',
                'title' => 'Pindah Keluar',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengajuan kepindahan domisili keluar wilayah secara mandiri melalui PLAVON Sidoarjo.',
                'description' => implode("\n\n", [
                    'Layanan Pindah Keluar digunakan warga yang akan mengurus kepindahan domisili ke alamat baru melalui portal PLAVON Sidoarjo.',
                    'Perhatikan ketentuan khusus untuk perpindahan dalam satu kabupaten yang bukan disebabkan oleh pernikahan.',
                ]),
                'requirements' => [
                    'Foto KTP pemohon.',
                    'Foto KK.',
                    'Bukti data kepindahan, misalnya buku nikah (jika menikah).',
                    'KK tujuan (jika ingin masuk ke KK tujuan).',
                    'Email.',
                    'Bukti kepemilikan rumah berupa PBB, akta jual beli, atau sertifikat — atau surat pernyataan tidak keberatan alamat digunakan sebagai alamat tujuan yang dapat diunduh melalui PLAVON (khusus pindah dalam satu kabupaten bukan karena pernikahan).',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Foto KTP pemohon (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto KK (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Bukti data kepindahan, misalnya buku nikah (foto dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Dilampirkan jika pindah karena pernikahan.',
                    ],
                    [
                        'label' => 'KK tujuan (foto dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Dilampirkan jika ingin masuk ke KK tujuan.',
                    ],
                    [
                        'label' => 'Bukti kepemilikan rumah berupa PBB, akta jual beli, atau sertifikat — atau alternatif surat pernyataan tidak keberatan alamat digunakan sebagai alamat tujuan yang dapat diunduh melalui PLAVON',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Ketentuan khusus pindah dalam satu kabupaten apabila pindah bukan karena pernikahan.',
                    ],
                    [
                        'label' => 'Alamat email aktif',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => $plavonSteps,
                'special_notes' => [
                    'Ketentuan khusus pindah dalam satu kabupaten: Jika pindah bukan karena pernikahan, lampirkan bukti kepemilikan rumah berupa PBB, akta jual beli, atau sertifikat. Alternatifnya adalah surat pernyataan tidak keberatan alamat digunakan sebagai alamat tujuan yang dapat diunduh melalui PLAVON.',
                    ...$plavonCommonNotes,
                ],
                'additional_info' => 'Periksa ketentuan khusus pindah dalam satu kabupaten sebelum mengunggah dokumen ke PLAVON.',
                'is_featured' => false,
                'sort_order' => 11,
            ],
            [
                'slug' => 'pindah-masuk',
                'title' => 'Pindah Masuk',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengajuan pencatatan pindah masuk dengan SKPWNI dan dokumen pendukung melalui PLAVON.',
                'description' => implode("\n\n", [
                    'Layanan Pindah Masuk digunakan bagi penduduk pendatang yang telah memiliki SKPWNI untuk mencatat kedatangan domisili melalui PLAVON Sidoarjo.',
                    'Seluruh dokumen persyaratan wajib difoto dari dokumen asli (bukan fotokopi).',
                ]),
                'requirements' => [
                    'Foto KTP pemohon.',
                    'Foto SKPWNI.',
                    'Foto PBB (jika PBB atas nama pemohon).',
                    'Foto akta jual beli (jika PBB bukan atas nama pemohon).',
                    'Foto buku nikah halaman kedua (jika pindah karena pernikahan).',
                    'Email.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Foto KTP pemohon (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto SKPWNI (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto PBB (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Dilampirkan jika PBB atas nama pemohon.',
                    ],
                    [
                        'label' => 'Foto akta jual beli (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Dilampirkan jika PBB bukan atas nama pemohon.',
                    ],
                    [
                        'label' => 'Foto buku nikah halaman kedua (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Dilampirkan jika pindah karena pernikahan.',
                    ],
                    [
                        'label' => 'Alamat email aktif',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => $plavonSteps,
                'special_notes' => $plavonCommonNotes,
                'additional_info' => 'Pastikan foto PBB/akta jual beli/buku nikah disesuaikan dengan kondisi pemohon.',
                'is_featured' => false,
                'sort_order' => 12,
            ],
            [
                'slug' => 'akta-kelahiran',
                'title' => 'Akta Kelahiran',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengurusan Akta Kelahiran via PLAVON (termasuk ketentuan wajib pengisian F1.01 di Balai Desa bila anak belum masuk KK).',
                'description' => implode("\n\n", [
                    'Pengajuan Akta Kelahiran dibagi berdasarkan kondisi apakah anak sudah tercatat di dalam Kartu Keluarga (KK) atau belum masuk KK.',
                    'Jika anak belum masuk KK, warga harus datang ke Balai Desa untuk mengisi formulir F1.01 terlebih dahulu sebelum mengajukan melalui PLAVON.',
                ]),
                'requirements' => [
                    'Jika anak sudah masuk KK: Foto surat kelahiran, Foto KTP ayah dan ibu, Foto KK, Foto buku nikah halaman kedua, Foto KTP satu orang saksi (saudara/tetangga dengan alamat KTP Sidoarjo), Email.',
                    'Jika anak belum masuk KK: Warga harus datang ke Balai Desa untuk mengisi formulir F1.01 terlebih dahulu.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pastikan kondisi kependudukan anak (sudah masuk KK atau belum masuk KK) pada rincian sub-layanan di bawah',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Jika anak belum masuk KK, warga harus datang ke Balai Desa untuk mengisi formulir F1.01 terlebih dahulu.',
                    ],
                ],
                'procedures' => [
                    'Periksa apakah anak sudah tercatat di dalam Kartu Keluarga (KK) atau belum.',
                    'Jika anak BELUM masuk KK: datang ke Balai Desa Pepe terlebih dahulu untuk mengisi formulir F1.01.',
                    'Jika anak SUDAH masuk KK: buat akun/login di PLAVON (https://plavon.sidoarjokab.go.id/), pilih Akta Kelahiran, lalu unggah foto seluruh dokumen asli.',
                ],
                'special_notes' => [
                    'KETENTUAN WAJIB: Jika anak belum masuk KK, warga harus datang ke Balai Desa untuk mengisi formulir F1.01 terlebih dahulu.',
                    ...$plavonCommonNotes,
                ],
                'additional_info' => 'Pilih sub-layanan di bawah sesuai status pencatatan anak di dalam KK.',
                'is_featured' => false,
                'sort_order' => 13,
                'sub_services' => [
                    [
                        'title' => 'Anak Sudah Masuk KK',
                        'slug' => 'anak-sudah-masuk-kk',
                        'summary' => 'Persyaratan pengajuan Akta Kelahiran di PLAVON apabila nama anak sudah tercantum pada Kartu Keluarga.',
                        'requirements' => [
                            ['label' => 'Foto surat kelahiran (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KTP ayah dan ibu (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KK (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto buku nikah halaman kedua (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KTP satu orang saksi (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => 'Saksi merupakan saudara atau tetangga dengan alamat KTP Sidoarjo.'],
                            ['label' => 'Alamat email aktif', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                    [
                        'title' => 'Anak Belum Masuk KK (Formulir F1.01)',
                        'slug' => 'anak-belum-masuk-kk',
                        'summary' => 'Ketentuan wajib sebelum mengajukan Akta Kelahiran apabila anak belum masuk dalam Kartu Keluarga.',
                        'action_note' => 'Warga harus datang ke Balai Desa untuk mengisi formulir F1.01 terlebih dahulu sebelum mengajukan melalui PLAVON.',
                        'requirements' => [
                            ['label' => 'Datang ke Balai Desa Pepe untuk mengisi formulir F1.01 terlebih dahulu', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => 'Wajib dilakukan sebelum anak tercatat dalam KK dan diajukan di PLAVON.'],
                        ],
                        'procedures' => [
                            'Warga datang ke Balai Desa Pepe untuk mengisi formulir F1.01 terlebih dahulu.',
                            'Setelah proses F1.01 selesai sesuai arahan petugas, lanjutkan pengajuan melalui PLAVON dengan dokumen asli yang dipersyaratkan.',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'ktp',
                'title' => 'KTP (Kartu Tanda Penduduk)',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengajuan KTP Hilang dan Pembaruan KTP secara mandiri melalui PLAVON Sidoarjo.',
                'description' => implode("\n\n", [
                    'Kelompok layanan KTP melalui PLAVON mencakup pengurusan KTP Hilang dan Pembaruan KTP.',
                    'Warga membuat akun, login ke portal PLAVON Sidoarjo, memilih jenis pengurusan KTP, dan mengunggah foto dokumen asli.',
                ]),
                'requirements' => [
                    'KTP Hilang: Foto surat kehilangan dari Kepolisian, Foto KK.',
                    'Pembaruan KTP: Foto KTP lama, Foto KK.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Pilih sub-layanan KTP Hilang atau Pembaruan KTP di bawah untuk melihat rincian berkas asli yang diunggah',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => $plavonSteps,
                'special_notes' => $plavonCommonNotes,
                'additional_info' => 'Pilih salah satu dari 2 sub-layanan KTP di bawah.',
                'is_featured' => false,
                'sort_order' => 14,
                'sub_services' => [
                    [
                        'title' => 'KTP Hilang',
                        'slug' => 'ktp-hilang',
                        'summary' => 'Pengajuan cetak ulang KTP elektronik karena hilang.',
                        'requirements' => [
                            ['label' => 'Foto surat kehilangan dari Kepolisian (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KK (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                    [
                        'title' => 'Pembaruan KTP',
                        'slug' => 'pembaruan-ktp',
                        'summary' => 'Pengajuan pembaruan KTP karena perubahan data atau kondisi fisik kartu.',
                        'requirements' => [
                            ['label' => 'Foto KTP lama (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                            ['label' => 'Foto KK (dokumen asli)', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'akta-kematian',
                'title' => 'Akta Kematian',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengajuan Akta Kematian resmi Disdukcapil melalui PLAVON Sidoarjo.',
                'description' => implode("\n\n", [
                    'Akta Kematian diajukan secara mandiri oleh pemohon (ahli waris/suami atau istri/anak almarhum) melalui portal PLAVON Sidoarjo.',
                    'Layanan ini merupakan pencatatan sipil melalui PLAVON dan berbeda dengan Surat Keterangan Kematian yang diurus di Kantor Desa Pepe.',
                ]),
                'requirements' => [
                    'Foto surat kematian dari Rumah Sakit/Puskesmas/Desa.',
                    'Foto KTP almarhum.',
                    'Foto KK almarhum.',
                    'Foto KTP pemohon (ahli waris/suami atau istri/anak almarhum).',
                    'Foto KTP saksi 1 (saudara/tetangga dengan alamat KTP Sidoarjo).',
                    'Foto KTP saksi 2 (saudara/tetangga dengan alamat KTP Sidoarjo).',
                    'Nama Ketua RT dan RW.',
                    'Email.',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Foto surat kematian dari Rumah Sakit/Puskesmas/Desa (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto KTP almarhum (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto KK almarhum (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto KTP pemohon (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Pemohon merupakan ahli waris, suami atau istri, atau anak almarhum.',
                    ],
                    [
                        'label' => 'Foto KTP saksi 1 (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Saudara atau tetangga dengan alamat KTP Sidoarjo.',
                    ],
                    [
                        'label' => 'Foto KTP saksi 2 (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => 'Saudara atau tetangga dengan alamat KTP Sidoarjo.',
                    ],
                    [
                        'label' => 'Nama Ketua RT dan RW',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Alamat email aktif',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                ],
                'procedures' => $plavonSteps,
                'special_notes' => [
                    'Layanan ini adalah pengajuan Akta Kematian via PLAVON (berbeda dengan Surat Keterangan Kematian di Kantor Desa Pepe).',
                    ...$plavonCommonNotes,
                ],
                'additional_info' => 'Siapkan foto asli seluruh dokumen termasuk KTP 2 orang saksi ber-KTP Sidoarjo serta nama Ketua RT dan RW.',
                'is_featured' => false,
                'sort_order' => 15,
            ],
            [
                'slug' => 'kartu-identitas-anak-kia',
                'title' => 'Kartu Identitas Anak (KIA) — Pengajuan Baru',
                'category' => VillageService::CATEGORY_POPULATION,
                'service_channel' => VillageService::CHANNEL_PLAVON,
                'external_url' => VillageService::PLAVON_URL,
                'short_description' => 'Panduan pengajuan baru Kartu Identitas Anak (KIA) secara mandiri melalui PLAVON Sidoarjo.',
                'description' => implode("\n\n", [
                    'Layanan Kartu Identitas Anak (KIA) untuk pengajuan baru dilakukan secara mandiri oleh orang tua melalui portal PLAVON Sidoarjo.',
                    'Foto formal anak bersifat bersyarat dan hanya diperlukan apabila anak berusia lebih dari 5 tahun.',
                ]),
                'requirements' => [
                    'Foto akta kelahiran.',
                    'Foto KTP ayah dan ibu.',
                    'Foto KK.',
                    'Foto formal anak (jika berusia lebih dari 5 tahun).',
                ],
                'requirement_items' => [
                    [
                        'label' => 'Foto akta kelahiran (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto KTP ayah dan ibu (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto KK (dokumen asli)',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ],
                    [
                        'label' => 'Foto formal anak',
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_CONDITIONAL,
                        'condition_note' => 'Wajib dilampirkan jika anak berusia lebih dari 5 tahun.',
                    ],
                ],
                'procedures' => $plavonSteps,
                'special_notes' => $plavonCommonNotes,
                'additional_info' => 'Foto formal anak hanya dipersyaratkan bagi anak yang berusia lebih dari 5 tahun.',
                'is_featured' => false,
                'sort_order' => 16,
            ],
        ];
    }
}
