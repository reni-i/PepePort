# Konvensi Arsitektur Media & Skema Konten Portal (Tahap 8D)

Dokumen ini menjadi acuan bersama untuk implementasi modul manajemen konten portal website PepePort (Tahap **8D-3** sampai **8D-8**) tanpa mengubah modul Basis Pengetahuan PepeBot (**Tahap 8C**).

---

## 1. Aturan Penyimpanan Path Gambar

- Seluruh file media yang diunggah admin disimpan menggunakan **Laravel Storage** pada disk `public` (`storage/app/public`), yang terekspos melalui symlink `public/storage`.
- Setiap modul menggunakan subdirektori terstruktur di bawah `portal/`:
    - Profil Desa / Pengaturan Portal: `portal/profil`
    - Berita & Pengumuman: `portal/berita`
    - Kegiatan & Galeri Kegiatan: `portal/kegiatan` dan `portal/kegiatan/galeri`
    - Katalog UMKM: `portal/umkm`
- **Yang disimpan di database hanyalah path relatif terhadap root disk `public`** dengan nama file acak/hash (dihasilkan otomatis oleh `PublicImageStorage::store()` via `$file->store($directory, 'public')`), contoh:
    - `portal/berita/9b1deb4d3b7d4bad9bdd2b0d7b3dcb6d.webp`
- **Jangan** menyimpan URL lengkap domain (`http://localhost:8000/storage/...`) maupun path fisik sistem operasi ke database.
- Untuk menampilkan ke frontend, controller atau presenter mengubah path database melalui `PublicImageStorage::url($record->image_path)` menjadi URL publik aman (`/storage/portal/...`) atau `null` jika kosong.
- Validasi file melalui `App\Services\Media\PublicImageStorage::validationRules()`, `removeFlagRules()`, dan `validationMessages()`:
    - Format diizinkan: `jpg`, `jpeg`, `png`, `webp` (`image/jpeg`, `image/png`, `image/webp`).
    - **SVG (`image/svg+xml`) dan format lain ditolak** untuk mencegah risiko XSS berbasis SVG.
    - Batas maksimal ukuran: **2 MB (`2048` KB)** per file.

---

## 2. Konvensi Penamaan Field Gambar & Flag Penghapusan

- Gunakan akhiran `_path` pada kolom database untuk menyimpan path relatif disk `public`:
    - Gambar utama entitas (Berita, Kegiatan, UMKM, Galeri Kegiatan): `image_path`
    - Gambar khusus pada Profil/Pengaturan Portal: `hero_image_path`, `history_image_path`, `logo_path`, `photo_path` (perangkat desa)
- Pada JSON props Inertia menuju halaman publik/admin:
    - Kirim URL siap pakai dengan nama `image_url` (atau `hero_image_url`, `photo_url`), bukan raw path internal, agar komponen React tetap bersih dan aman terhadap nilai `null`.
- Pada Form Request (`Store` / `Update`):
    - Input file: `image` (atau nama spesifik seperti `hero_image`, `photo`).
    - Flag penghapusan gambar lama saat edit tanpa mengunggah pengganti: `remove_image` (`boolean`, opsional, divalidasi dengan `PublicImageStorage::removeFlagRules()`).

---

## 3. Alur Upload Baru, Penggantian, dan Penghapusan Gambar

Gunakan `App\Services\Media\PublicImageStorage::persistWithImage()` di dalam controller untuk menjamin konsistensi database dan storage:

1. **Upload Baru (Create)**
    - File baru diunggah ke disk `public` (`$uploadedPath`).
    - Record database disimpan dalam `DB::transaction()`.
    - Jika penyimpanan database gagal/lempar exception, `$uploadedPath` **langsung dihapus** agar tidak meninggalkan _orphan file_.

2. **Penggantian Gambar (Update dengan file baru)**
    - File baru diunggah terlebih dahulu (`$uploadedPath`), lalu path baru disimpan ke database.
    - Jika penyimpanan database gagal, `$uploadedPath` dihapus dan gambar lama tetap utuh.
    - File gambar lama (`$currentPath`) **hanya dihapus setelah transaksi database berhasil**.

3. **Penghapusan Gambar saat Edit (`remove_image = true` tanpa file baru)**
    - Kolom `*_path` di database diperbarui menjadi `null`.
    - File lama dihapus dari disk `public` **setelah** transaksi database berhasil.

4. **Update tanpa mengubah gambar**
    - File tidak diunggah dan `remove_image = false` -> nilai `*_path` lama dipertahankan tanpa operasi file apa pun.

---

## 4. Aturan Pembersihan File pada Soft Delete dan Force Delete

- **Soft Delete (`delete()`)**: **DILARANG menghapus file gambar dari storage**. Entri yang berada di arsip terhapus sewaktu-waktu dapat dipulihkan (`restore()`) dan gambarnya tetap harus tersedia.
- **Restore (`restore()`)**: Tidak memerlukan pemulihan file karena file tidak pernah dihapus saat soft delete.
- **Force Delete (`forceDelete()`)**: Jika model dihapus permanen (dan diizinkan oleh Policy), controller atau observer wajib memanggil `PublicImageStorage::delete($model->image_path)` **setelah** record terhapus permanen dari database.

---

## 5. Pola Integrasi `ImageUploadField` dengan Inertia `useForm`

Komponen reusable `ImageUploadField` (`resources/js/components/admin/image-upload-field.tsx`) mengelola object URL pratinjau (`URL.createObjectURL` / `URL.revokeObjectURL`) secara otomatis.

### Contoh pada Mode Create (`POST`)

```tsx
const form = useForm<{
    title: string;
    image: File | null;
}>({
    title: '',
    image: null,
});

const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    form.post(storeRoute.url);
};

<ImageUploadField
    label="Gambar Sampul"
    value={form.data.image}
    onChange={(file) => form.setData('image', file)}
    error={form.errors.image}
    loading={form.processing}
/>;
```

### Contoh pada Mode Edit (`PUT` dengan Method Spoofing)

> **Catatan teknis PHP/Laravel:** PHP tidak mem-parsing body `multipart/form-data` pada request HTTP `PUT` atau `PATCH` murni. Saat formulir edit menyertakan `ImageUploadField`, kirim sebagai `POST` dengan `_method: 'put'` menggunakan `form.transform(...)`:

```tsx
const form = useForm<{
    title: string;
    image: File | null;
    remove_image: boolean;
}>({
    title: item.title,
    image: null,
    remove_image: false,
});

const handleSubmit = (e: FormEvent) => {
    e.preventDefault();
    form.transform((data) => ({
        ...data,
        _method: 'put',
    }));
    form.post(updateRoute.url, {
        forceFormData: true,
    });
};

<ImageUploadField
    label="Gambar Sampul"
    value={form.data.image}
    onChange={(file) => form.setData('image', file)}
    existingImageUrl={item.image_url}
    removeExisting={form.data.remove_image}
    onRemoveExistingChange={(remove) => form.setData('remove_image', remove)}
    error={form.errors.image}
    loading={form.processing}
/>;
```

---

## 6. Rekomendasi Struktur Database Modul Konten Portal (Tahap 8D-3 s.d. 8D-7)

Seluruh tabel konten portal menerapkan:

- `slug` unik (`string(160)->unique()`) untuk modul ber-URL detail,
- pemisahan status publikasi (`status`: `'draft' | 'published'`, `published_at`),
- penanda verifikasi resmi (`is_verified` / status placeholder bila belum diverifikasi),
- audit fields (`created_by`, `updated_by` foreignId ke `users` `nullOnDelete`), dan
- `SoftDeletes` (`deleted_at`).

1. **Profil Desa & Pengaturan Portal (Tahap 8D-3)**
    - `village_profiles` (atau `portal_settings` singleton): identitas desa (`village_name`, `district_name`, `regency_name`, `postal_code`, `region_code`), teks beranda (`hero_subtitle`, `hero_title`, `hero_description`, `hero_image_path`), sejarah (`history_title`, `history_paragraphs` JSON, `history_image_path`), visi & misi (`vision_text`, `missions` JSON), statistik ringkas (`area_size`, `population_summary`, `territory_divisions`), kontak & lokasi (`office_address`, `service_hours`, `official_phone`, `official_email`, `map_latitude`, `map_longitude`), serta `is_verified` & audit fields.
    - `village_officials`: `id`, `name`, `role_title`, `category` (`Unsur Pimpinan`, `Unsur Sekretariat`, `Perangkat Pelaksana`), `scope`, `photo_path`, `sort_order`, `is_active`, `is_verified`, audit fields, `SoftDeletes`.
    - `village_potentials` & `village_facilities` _(opsional terpisah atau JSON terstruktur dalam `village_profiles`—diputuskan final saat implementasi 8D-3)_.

2. **Informasi Layanan Desa (Tahap 8D-4)**
    - `village_services`: `id`, `code`, `slug`, `name`, `category`, `summary`, `description` (JSON paragraf atau text), `requirements` (JSON list), `steps` (JSON list), `estimated_time`, `fee_info`, `additional_info`, `is_featured`, `status` (`draft`/`published`), `is_verified`, `published_at`, audit fields, `SoftDeletes`.

3. **Berita & Pengumuman (Tahap 8D-5)**
    - `news_articles`: `id`, `slug`, `title`, `category` (`Pengumuman`, `Layanan`, `Ekonomi Desa`, `Kegiatan`), `excerpt`, `content` (JSON paragraf atau longText), `image_path`, `author_name`, `read_time_minutes`, `is_featured`, `status` (`draft`/`published`), `is_verified`, `published_at`, audit fields, `SoftDeletes`.

4. **Kegiatan & Agenda Desa (Tahap 8D-6)**
    - `village_activities`: `id`, `slug`, `title`, `category` (`Sosial`, `Musyawarah`, `Pemberdayaan`, `Kesehatan`), `activity_status` (`akan_datang`/`selesai`), `activity_date` (`date`), `time_label`, `location`, `organizer`, `summary`, `description`, `image_path`, `status` (`draft`/`published`), `is_verified`, `published_at`, audit fields, `SoftDeletes`.
    - `village_activity_galleries`: `id`, `village_activity_id` (`constrained()->cascadeOnDelete()`), `image_path`, `caption`, `sort_order`, timestamps.

5. **Katalog UMKM (Tahap 8D-7)**
    - `umkm_businesses`: `id`, `slug`, `name`, `category` (`Makanan dan Minuman`, `Kerajinan`, `Produk Pertanian`, `Fashion`, `Jasa`), `owner_name`, `location`, `contact`, `short_description`, `full_description`, `image_path`, `is_featured`, `status` (`draft`/`published`), `is_verified`, `published_at`, audit fields, `SoftDeletes`.
    - `umkm_products`: `id`, `umkm_business_id` (`constrained()->cascadeOnDelete()`), `name`, `note`, `price_range`, `sort_order`, timestamps.
