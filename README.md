# UAS Praktikum Pemrograman Web (INF1197) — Paket A: Katalog Buku Laboratorium

**Identitas** (isi sebelum dikumpulkan): Nama `........................`, NIM `........................`, Kelas `........................`, Paket **A**

**Video demonstrasi:** `........................................................................` (YouTube, unlisted)

---

## 1. Cara menjalankan secara lokal

Kebutuhan: PHP 8.3+, Composer, MySQL (atau SQLite), ekstensi `pdo_mysql`/`pdo_sqlite`, `mbstring`, `openssl`.

```bash
composer install
cp .env.example .env
php artisan key:generate
# Pastikan database ujian terisolasi sudah dibuat, mis. uas_ppw_paket_a (jangan menghapus DB bersama)
php artisan migrate --seed
php artisan serve
```

Buka `http://localhost:8000`. Untuk basis data SQLite lokal, ganti di `.env`:
`DB_CONNECTION=sqlite` dan `DB_DATABASE=database/database.sqlite` (buat file kosongnya bila belum ada).

**Akun uji (password di-hash dengan bcrypt):**

| Peran | Email | Kata sandi | Hak akses |
|---|---|---|---|
| admin | `admin@lab.test` | `admin123` | Melihat, mencari/filter, menambah, mengubah, menghapus |
| pembaca | `pembaca@lab.test` | `pembaca123` | Hanya melihat daftar dan mencari/filter |

Data awal sesuai soal:

| Kode | Judul | Kategori |
|---|---|---|
| BK001 | Dasar PHP | Pemrograman |
| BK002 | Belajar Laravel | Framework |

Data uji CRUD: `BK003 - Pengantar MVC`.

## 2. Alur MVC

| Lapisan | Berkas | Peran |
|---|---|---|
| Route | `routes/web.php` | `GET /login`, `POST /login`, `POST /logout`, `GET /buku` (auth), resource `buku` kecuali `index`/`show` (auth + `can:kelola-buku`) |
| Middleware/Gate | `app/Providers/AppServiceProvider.php` | Gate `kelola-buku` hanya untuk `role === 'admin'`; penolakan route tulis terjadi di server (HTTP 403) |
| Model | `app/Models/Kategori.php`, `app/Models/Buku.php`, `app/Models/User.php` | `Kategori::bukus()` (`hasMany`), `Buku::kategori()` (`belongsTo`), `fillable`, `hidden` password |
| Migration | `database/migrations/` | `users.role`, `kategoris`, `bukus` dengan `kode` unik dan `foreignId('kategori_id')->constrained('kategoris')` |
| Seeder | `database/seeders/` | `UserSeeder`, `KategoriSeeder`, `BukuSeeder` (idempoten via `firstOrCreate`, tanpa `migrate:fresh`) |
| Controller | `app/Http/Controllers/Auth/LoginController.php`, `app/Http/Controllers/BukuController.php` | Login/logout session, `index` (pencarian + filter AND), `create`, `store`, `edit`, `update`, `destroy`, validasi |
| View | `resources/views/auth/login.blade.php`, `resources/views/buku/index.blade.php`, `resources/views/buku/form.blade.php` | Blade polos tanpa CSS; `{{ }}` untuk keluaran aman, `@csrf` & `@method('PUT'/'DELETE')` pada form tulis |

Pencarian/filter: `GET /buku?q=Laravel&kategori_id=<id>` (dropdown menampilkan nama kategori).
Parameter `kategori=<nama>` juga didukung, mis. `GET /buku?kategori=Framework`.

## 3. Hasil pengujian (`php artisan test`)

| # | Skenario | Hasil |
|---|---|---|
| 1 | Admin membuka `/buku` | BK001/Pemrograman & BK002/Framework tampil beserta aksi tulis |
| 2 | Pembaca cari `q=Laravel` | Hanya BK002; tombol/route tulis tidak tampil |
| 3 | Admin filter `kategori_id=Framework` (dan `kategori=Framework`) | Hanya BK002 dengan aksi tulis |
| 4 | Admin menggabungkan `q=Laravel` + filter `Framework`; `q=PHP` + filter `Framework` | BK002 saja; gabungan yang bertolak belakang menghasilkan tabel kosong |
| 5 | Admin tambah `BK003 - Pengantar MVC`, ubah, hapus | Tersimpan, berubah, lalu baris hilang dari daftar |
| 6 | Admin kirim `kode=BK001` (duplikat), judul kosong, `kategori_id` tidak ada | Validasi menolak; 2 data awal tetap utuh |
| 7 | Pembaca akses `create`/`store`/`edit`/`update`/`destroy` | HTTP 403 dari server; data tidak berubah |
| 8 | Tamu akses `/buku` & `/buku/create`; login/logout; cek hash & CSRF; input `<script>` | Redirect ke `/login`, `intended()` bekerja, hash bcrypt, token CSRF ada, output di-escape |

## 4. Kesalahan yang ditemukan dan perbaikan

Saat pengujian kombinasi filter, implementasi awal `BukuController::index()` memakai `if (... q ...) elseif (... kategori_id ...)`.
Akibatnya `GET /buku?q=PHP&kategori_id=<Framework>` hanya memakai pencarian judul dan tetap menampilkan `BK001` (Pemrograman), bukan hasil irisan.
**Perbaikan:** kedua kondisi (serta `kategori` berdasarkan nama induk) diterapkan terpisah dengan `->when()` sehingga tergabung dengan `AND`, ditambah validasi parameter filter. Bukti perbaikan ada pada commit `697a1c9` dan tes `test_admin_filter_framework_dan_kombinasi_pencarian_filter`.

## 5. Riwayat commit

```text
697a1c9 Perbaikan: gabungkan pencarian judul dan filter kategori dengan AND (bug elseif)
6e4a0da Implementasi MVC, CRUD, otorisasi route, view dan tes skenario UAS
99b25ab Starter Paket A: migration, relasi model, gate admin, seeder akun dan data awal
```
