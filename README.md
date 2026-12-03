# ATMOSFERA LAMPUNG — Portal WebGIS Kolom NO₂ Troposferik

Portal WebGIS publik dan sistem pengelolaan data berbasis **Laravel 13**, **Blade**, **Tailwind CSS v4 (Vite)**, **Alpine.js**, **Leaflet**, **Chart.js**, dan **PostgreSQL/PostGIS** untuk menjelajahi sebaran dan dinamika kolom NO₂ troposferik di **37 kecamatan** Kota Bandar Lampung dan Kabupaten Lampung Selatan.

---

## 1. Persyaratan Sistem (Windows)

- **PHP 8.3+** dengan ekstensi: `pdo_pgsql`, `pgsql`, `mbstring`, `xml`, `zip`, `gd`, `fileinfo`, `intl`, `bcmath`, `openssl`
- **Composer 2.x**
- **Node.js 20+** dan **npm** (`npm.cmd` jika PowerShell execution policy membatasi `npm.ps1`)
- **PostgreSQL 14+** (dengan ekstensi **PostGIS 3.x** untuk kolom `geometry` & indeks `GiST`)

---

## 2. Instalasi & Konfigurasi

1. Masuk ke folder aplikasi:
   ```powershell
   cd "c:\Users\LENOVO\Downloads\files (3)\atmosfera-web"
   ```
2. Salin `.env.example` menjadi `.env` (jika belum ada) dan sesuaikan kredensial PostgreSQL serta path sumber data GIS:
   ```ini
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=atmosfera_lampung
   DB_USERNAME=postgres
   DB_PASSWORD=

   GIS_SOURCE_PATH="C:/Users/LENOVO/Downloads/files (3)/PROYEK_GIS_NO2_SIAP_QGIS/PROYEK_GIS_NO2_SIAP"
   ```
3. Pasang dependency PHP & JavaScript:
   ```powershell
   composer install
   npm.cmd install
   ```
4. Buat database PostgreSQL (`atmosfera_lampung` dan `atmosfera_lampung_testing`) lalu jalankan migrasi:
   ```powershell
   php artisan key:generate
   php artisan migrate
   ```
5. Impor data GIS & NO₂ asli (idempoten):
   ```powershell
   php artisan gis:import
   ```
   > Gunakan opsi `--skip-all-roads` jika ingin melewati impor 42.333 fitur `jalan_semua` saat pengujian cepat.
6. Buat akun administrator secara interaktif (tidak ada registrasi publik):
   ```powershell
   php artisan admin:create
   ```
7. Build aset frontend dan jalankan server:
   ```powershell
   npm.cmd run build
   php artisan serve
   ```
   Akses portal publik di `http://127.0.0.1:8000` dan panel admin di `http://127.0.0.1:8000/admin/login`.

---

## 3. Dokumentasi Endpoint

### Halaman Publik
- `GET /` — Beranda (pratinjau peta Leaflet, cakupan data, tren tahunan, sorotan wilayah)
- `GET /peta` — Jelajahi Peta (Leaflet, preset P1–P5, mode Rata-rata/Tahunan/Bulanan/Perubahan, linimasa, filter buffer 5 km, drawer profil)
- `GET /tren-data` — Tren & Data (perbandingan maks. 3 kecamatan, grafik tahunan & klimatologi bulanan, tabel paginasi, ekspor CSV)
- `GET /tentang` — Tentang Platform, Metodologi, Sumber Data & Statistik Dasar (cakupan 2021–2025)

### API Publik (`/api/v1/*` — Hanya Data Terpublikasi)
- `GET /api/v1/districts?q=...` — Daftar & pencarian 37 kecamatan
- `GET /api/v1/districts/{id}?data_type=OBSERVASI|SIMULASI` — Profil lengkap & deret waktu kecamatan
- `GET /api/v1/periods?data_type=OBSERVASI|SIMULASI` — Daftar periode terpublikasi
- `GET /api/v1/layers/{slug}` — GeoJSON WGS84 (`kecamatan`, `fasilitas_pelabuhan`, `pelabuhan_buffer5km`, `spbu`, `kawasan_industri`, `jalan_utama`, `jalan_semua`)
- `GET /api/v1/choropleth?mode=average|yearly|monthly|change&data_type=...&buffer_basis=edge|centroid&buffer_group=all|inside|outside` — Nilai choropleth (`µmol/m²`) & batas kelas tetap
- `GET /api/v1/trends?level=average|yearly|monthly&data_type=...&year_from=2021&year_to=2025&compare_ids[]=...` — Grafik & tabel terpaginasi
- `GET /api/v1/export.csv?...` — Unduhan CSV sesuai filter aktif (dengan proteksi CSV formula injection)

### Panel & Endpoint Admin (`/admin/*`, memerlukan autentikasi admin + CSRF)
- `GET /admin/login`, `POST /admin/login` (dengan rate limiting)
- `GET /admin` — Dashboard pengelola
- `GET /admin/data-no2` — Daftar periode & status versi/revisi
- `GET /admin/data-no2/tambah`, `POST /admin/data-no2` — Tambah periode (manual 37 kecamatan atau unggah CSV)
- `GET /admin/data-no2/template-csv` — Unduh template CSV resmi (memakai kode internal stabil, membedakan `KBL-RAJABASA` dan `LSL-RAJA-BASA`)
- `GET /admin/data-no2/{dataset}` — Detail periode & riwayat versi
- `GET /admin/data-no2/{dataset}/edit`, `PUT /admin/data-no2/{dataset}` — Edit draft atau buat draft revisi baru (dengan optimistic locking `lock_version`)
- `GET /admin/data-no2/{dataset}/validasi`, `POST /admin/data-no2/{dataset}/validasi` — Validasi server
- `GET /admin/data-no2/{dataset}/pratinjau` — Pratinjau publikasi & perbandingan nilai
- `POST /admin/data-no2/{dataset}/publikasi` — Publikasi atomik (memerlukan validasi lolos + `content_hash` cocok)
- `POST /admin/data-no2/{dataset}/tarik` — Tarik dari tampilan publik (unpublish)
- `DELETE /admin/data-no2/{dataset}` — Soft delete ke Sampah (geometri kecamatan tetap utuh)
- `GET /admin/sampah`, `POST /admin/sampah/{id}/pulihkan` — Pemulihan sebagai Draft
- `GET /admin/data-spasial` — Inventaris layer spasial & pratinjau Leaflet
- `GET /admin/riwayat` — Riwayat perubahan (audit log baca-saja)

---

## 4. Panduan Demo End-to-End (Dataset SIMULASI)

1. Masuk ke `/admin/login` menggunakan akun yang dibuat via `php artisan admin:create`.
2. Buka **Tambah Periode** (`/admin/data-no2/tambah`), pilih Tahun `2026`, Bulan `2` (Februari), Jenis `SIMULASI`, Satuan `µmol/m²`. Isi nilai untuk 37 kecamatan (atau unggah CSV dari template).
3. Klik **Simpan Draft & Lanjut Validasi** → jalankan **Validasi Server** → klik **Lanjut ke Pratinjau Publikasi** → klik **Publikasikan Sekarang**.
4. Klik tautan **Lihat di Peta** pada notifikasi sukses: pilih jenis `SIMULASI` dan mode `Bulanan` (`2026-02`) untuk melihat data pada peta Leaflet dan di `/tren-data`.
5. Kembali ke `/admin/data-no2`, buka detail `2026-02 (SIMULASI)` → klik **Edit sebagai Revisi Draft** → ubah nilai salah satu kecamatan → simpan → validasi ulang → publikasikan revisi → cek perubahan di peta/API.
6. Buka detail `2026-02 (SIMULASI)` → klik **Hapus Periode** → konfirmasi → pastikan `2026-02 (SIMULASI)` hilang dari peta & `/api/v1/periods`.
7. Buka **Sampah & Pemulihan** (`/admin/sampah`) → klik **Pulihkan sebagai Draft** → pastikan dataset kembali sebagai Draft (belum otomatis dipublikasikan).

---

## 5. Pengujian Otomatis

```powershell
php artisan test
```

---

## 6. Keterbatasan Saat Ini

- Pada lingkungan PostgreSQL 14.5 Laragon lokal saat build ini dijalankan, ekstensi `postgis` belum terpasang (`pg_available_extensions` tidak memiliki `postgis`). Migrasi dan perintah `gis:import` sudah menyiapkan dukungan otomatis kolom `geometry(..., 4326)` + indeks `GiST` + `ST_MakeValid` begitu ekstensi PostGIS 3.x untuk PostgreSQL 14 dipasang, sambil tetap menyimpan geometri WGS84 dalam kolom `jsonb` agar aplikasi berjalan penuh.
- Statistik dasar penelitian (`Moran's I`, `Spearman`, `Mann-Whitney`) di halaman `/tentang` merepresentasikan hasil audit statis cakupan **2021–2025** dan tidak otomatis dihitung ulang ketika periode baru/simulasi ditambahkan.
