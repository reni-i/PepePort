# Panduan Pembuatan Akun Administrator PepePort

Dokumen ini menjelaskan prosedur resmi untuk membuat akun administrator pertama maupun akun administrator tambahan pada portal **PepePort**.

---

## Prasyarat & Keamanan

- Pembuatan akun administrator **hanya** tersedia melalui Artisan CLI. Tidak ada halaman registrasi publik maupun endpoint HTTP untuk membuat akun admin.
- Perintah ini **harus dijalankan langsung oleh operator atau pengelola sistem yang memiliki akses terminal server dan koneksi database aplikasi**.
- Jangan membagikan kata sandi secara terbuka atau menuliskannya ke dalam seeder, `.env`, maupun log.

---

## Cara Menjalankan Command

Jalankan perintah berikut dari direktori root proyek (`pepeport`):

```bash
php artisan admin:create
```

Ikuti prompt interaktif di terminal:

1. **Nama administrator** — masukkan nama lengkap pengelola.
2. **Alamat email administrator** — masukkan email unik yang belum terdaftar di tabel `users`.
3. **Kata sandi** — ketik kata sandi (input disembunyikan di terminal).
4. **Konfirmasi kata sandi** — ulangi kata sandi yang sama.

### Contoh Sesi Terminal

```text
$ php artisan admin:create

 Nama administrator:
 > Budi Santoso

 Alamat email administrator:
 > budi.admin@desa.pepe.id

 Kata sandi:
 >

 Konfirmasi kata sandi:
 >

Akun administrator berhasil dibuat untuk email: budi.admin@desa.pepe.id
```

---

## Perilaku Validasi & Hak Akses

- Email yang sudah terdaftar (termasuk dengan perbedaan huruf kapital) akan ditolak, dan role pengguna yang sudah ada tidak akan diubah.
- Kata sandi divalidasi sesuai aturan `Password::default()` aplikasi (minimal 8 karakter pada lingkungan pengembangan, dan minimal 12 karakter kombinasi huruf besar/kecil, angka, simbol, serta pemeriksaan _uncompromised_ pada `APP_ENV=production`) dan disimpan menggunakan hashing Laravel (`Hash::make`).
- Akun yang dibuat otomatis diberi `role = admin` serta `email_verified_at` terisi sehingga dapat langsung masuk melalui halaman `/login` untuk mengakses `/admin`.
