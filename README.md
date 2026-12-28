# DigiFix — Sistem Ticketing Perbaikan & Pemeliharaan Fasilitas

Aplikasi web internal berbasis **Laravel**, **Blade**, **Tailwind CSS**, dan **Alpine.js** untuk pengelolaan laporan kerusakan fasilitas perusahaan (_IT & Perangkat_, _Listrik & Penerangan_, _AC & Tata Udara_, _Plumbing/Sanitasi_, dan _Furnitur/Ruangan_) dengan alur pengambilan tiket langsung oleh teknisi, verifikasi penyelesaian oleh pelapor pemilik, penolakan tiket oleh Admin, serta analitik kepuasan layanan.

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13 (MVC + Service Layer + Form Request + Policy)
- **Frontend:** Laravel Blade, Tailwind CSS v3, Alpine.js (Laravel Breeze Blade Stack)
- **Database:** MySQL (atau SQLite untuk pengujian otomatis)
- **Pengujian:** PHPUnit (`Feature` & `Unit` tests)

---

## Fitur Utama

### 1. Pelapor

- **Tiket Saya**: Daftar laporan pribadi dengan tab status (`Semua`, `Menunggu Penugasan`, `Dalam Pengerjaan`, `Menunggu Verifikasi`, `Selesai`, `Ditolak`), urutan prioritas otomatis, dan modal `+ Buat Laporan Baru` (termasuk lampiran foto `jpg`/`jpeg`/`png` maksimal 2 MB per file) serta nomor tiket unik otomatis (`TKT-YYYY-XXXX`).
- **Detail Progres**: Pantau linimasa status, prioritas final (jika sudah ditetapkan Admin), teknisi PIC, catatan perbaikan, lampiran, dan alasan penolakan (jika tiket ditolak).
- **Verifikasi Selesai**: Meninjau catatan tindakan & hasil perbaikan dari teknisi untuk tiket berstatus _Menunggu Verifikasi_, lalu menyetujui (`Verifikasi & Tandai Selesai`) atau mengembalikan ke _Dalam Pengerjaan_ dengan alasan wajib.
- **Beri Feedback**: Daftar tiket _Menunggu Penilaian_ dan _Sudah Dinilai_; form penilaian **4 aspek** skala 1–5 (_Kecepatan Penanganan_, _Kualitas Hasil Perbaikan_, _Pelayanan Teknisi_, _Komunikasi Progres_) + komentar opsional. `overall_rating` dihitung otomatis di server dan dibatasi 1 feedback per tiket selesai.

### 2. Teknisi

- **Dashboard Kinerja**: Ringkasan `Tugas Selesai` dan `Tugas Aktif` (dengan tautan langsung ke halaman terkait), rata-rata waktu selesai dibanding target (`config/digifix.php`), rating pelapor, dan kontribusi per kategori.
- **Tiket & Tugas**:
    - Tab **Tugas Saya**: Tata letak _master-detail_ untuk melihat keluhan, alasan pengembalian (jika dikembalikan Pelapor), mencatat progres (`Simpan Catatan Progres`), dan mengajukan verifikasi (`Ajukan Verifikasi Selesai`).
    - Tab **Tiket Terbuka**: Pencarian dan filter kategori untuk mengambil tiket secara langsung (`Ambil Tiket`) dengan proteksi transaksi database agar tidak terjadi pengambilan ganda. Pengambilan tiket tidak mensyaratkan prioritas final.
- **Riwayat Selesai**: Daftar pekerjaan yang telah diverifikasi selesai beserta catatan hasil perbaikan dan rating pelapor.

### 3. Admin

- **Dashboard Operasional**: Kartu ringkasan tiket (`Belum Diambil`, `Dalam Pengerjaan`, `Menunggu Verifikasi`, `Kepuasan Layanan`) yang terhubung ke halaman terkait, distribusi kategori kerusakan, beban kerja aktif teknisi, komposisi prioritas final, serta rata-rata waktu respon awal dan penyelesaian total (mengecualikan tiket `Ditolak`).
- **Semua Tiket**: Pencarian, filter kategori & prioritas, serta tab status terpadu dengan urutan prioritas (`Kritis` → `Tinggi` → `Sedang` → `Rendah` → `Belum ditetapkan`).
- **Detail Tiket**: Penetapan/pembaruan prioritas final secara manual, penugasan manual teknisi PIC (tanpa syarat prioritas final), serta fitur **Tolak Tiket** (berlaku pada status _Menunggu Penugasan_ atau _Dalam Pengerjaan_ dengan alasan wajib).
- **Analitik Kepuasan**: Agregasi rata-rata kepuasan umum (`overall_rating`), rata-rata 4 aspek layanan, tingkat partisipasi pelapor, dan pencarian komentar.
- **Master Data**: Pengelolaan Karyawan, Divisi, Kategori Kerusakan, dan Lokasi Kantor dengan mekanisme penonaktifan (`is_active`), tanpa registrasi publik.

---

## Cara Instalasi Lokal

1. **Clone repository & masuk ke direktori proyek**

    ```bash
    git clone <repository-url>
    cd DigiFix
    ```

2. **Install dependensi PHP dan Node.js**

    ```bash
    composer install
    npm install
    ```

3. **Salin file environment dan generate application key**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

4. **Konfigurasi Database di `.env`**
   Sesuaikan koneksi MySQL (mis. XAMPP) atau SQLite pada `.env`:

    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=digifix
    DB_USERNAME=root
    DB_PASSWORD=
    ```

5. **Jalankan migrasi, seeder, dan storage link**

    ```bash
    php artisan migrate --seed
    php artisan storage:link
    ```

6. **Build aset frontend dan jalankan server lokal**

    ```bash
    npm run build
    php artisan serve
    ```

    Buka aplikasi di browser pada `http://localhost:8000`.

---

## Akun Demo (Hasil Seeder)

| Peran       | Nama   | Email                | Password    | Keterangan                              |
| :---------- | :----- | :------------------- | :---------- | :-------------------------------------- |
| **Admin**   | Ilham  | `ilham@digision.id`  | `ilham123`  | Operasional & Sarana                    |
| **Teknisi** | Farhan | `farhan@digision.id` | `farhan123` | Spesialis AC & Listrik                  |
| **Teknisi** | Tinto  | `tinto@digision.id`  | `tinto123`  | Spesialis Plumbing, Furnitur & Jaringan |
| **Pelapor** | Fikri  | `fikri@digision.id`  | `fikri123`  | Divisi Keuangan                         |
| **Pelapor** | Labib  | `labib@digision.id`  | `labib123`  | Divisi Keuangan                         |
| **Pelapor** | Nurul  | `nurul@digision.id`  | `nurul123`  | Sumber Daya Manusia                     |
| **Pelapor** | Zahra  | `zahra@digision.id`  | `zahra123`  | Teknologi Informasi                     |

---

## Pengujian

Jalankan seluruh suite pengujian otomatis (menggunakan SQLite in-memory sesuai `phpunit.xml`):

```bash
php artisan test
```
