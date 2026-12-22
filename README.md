# DigiFix — Sistem Ticketing Perbaikan & Pemeliharaan Fasilitas

Aplikasi web internal berbasis **Laravel**, **Blade**, **Tailwind CSS**, dan **Alpine.js** untuk pengelolaan laporan kerusakan fasilitas perusahaan (_IT & Perangkat_, _Listrik & Penerangan_, _AC & Tata Udara_, _Plumbing/Sanitasi_, dan _Furnitur/Ruangan_) dengan dukungan **rekomendasi prioritas berbasis AI** serta **analitik kepuasan layanan** statistik.

> **Catatan Arsitektur:** AI (`TicketPriorityAnalyzer`) hanya memberikan rekomendasi prioritas (`Kritis`, `Tinggi`, `Sedang`, `Rendah`) beserta alasannya dengan mekanisme _timeout_ & _fallback_ manual, sehingga tidak pernah memblokir pengiriman tiket. Seluruh keputusan prioritas final, penugasan teknisi PIC, dan verifikasi akhir tetap berada di tangan Admin.

---

## Tech Stack

- **Backend:** PHP 8.3+, Laravel 13 (MVC + Service Layer + Form Request + Policy)
- **Frontend:** Laravel Blade, Tailwind CSS v3, Alpine.js (Laravel Breeze Blade Stack)
- **Database:** MySQL (atau SQLite untuk pengujian otomatis)
- **Integrasi AI:** HTTP Client ke API Gemini (`App\Services\TicketPriorityAnalyzer`) dengan _field whitelist_ (tanpa data pribadi/sensitif) dan _fallback_ otomatis
- **Pengujian:** PHPUnit (`Feature` & `Unit` tests)

---

## Fitur Utama

### 1. Pelapor

- **Tiket Saya**: Daftar laporan pribadi dengan filter status dan modal `+ Buat Laporan Baru` (termasuk lampiran foto `jpg`/`jpeg`/`png` maksimal 2 MB per file) serta nomor tiket unik otomatis (`TKT-YYYY-XXXX`).
- **Detail Progres**: Pantau linimasa status, teknisi PIC, catatan perbaikan, dan lampiran (tanpa menampilkan analisis AI internal).
- **Beri Feedback**: Daftar tiket _Menunggu Penilaian_ dan _Sudah Dinilai_; form penilaian **4 aspek** skala 1–5 (_Kecepatan Penanganan_, _Kualitas Hasil Perbaikan_, _Pelayanan Teknisi_, _Komunikasi Progres_) + komentar opsional. `overall_rating` dihitung otomatis di server dan dibatasi 1 feedback per tiket selesai.

### 2. Teknisi

- **Dashboard Kinerja**: Ringkasan tugas selesai, tugas aktif, rata-rata waktu selesai dibanding target (`config/digifix.php`), rating pelapor, kontribusi per kategori, dan status pengajuan ambil tiket.
- **Tiket & Tugas**:
    - Tab **Tugas Saya**: Tata letak _master-detail_ untuk melihat keluhan, alasan pengembalian (jika pernah dikembalikan Admin), mencatat progres (`Simpan Catatan Progres`), dan mengajukan verifikasi (`Ajukan Verifikasi Selesai`).
    - Tab **Tiket Terbuka**: Pencarian dan filter kategori untuk mengajukan pengambilan tiket (`Ajukan Ambil Tiket`). Teknisi hanya melihat `final_priority` (atau `Belum ditetapkan`).
- **Riwayat Selesai**: Daftar pekerjaan yang telah diverifikasi selesai beserta catatan hasil perbaikan dan rating pelapor.

### 3. Admin

- **Dashboard Operasional**: Kartu ringkasan tiket, distribusi kategori, beban kerja aktif teknisi, komposisi prioritas final & akurasi rekomendasi AI, serta rata-rata waktu respon awal dan penyelesaian total.
- **Semua Tiket & Permintaan Teknisi**:
    - Tab **Semua Tiket**: Pencarian & filter kategori/prioritas/status beserta badge jumlah klaim menunggu.
    - Tab **Permintaan Teknisi**: Perbandingan beban kerja aktif pengaju, tombol `Setujui sebagai Teknisi` (otomatis menolak klaim pesaing dan mengubah status ke _Dalam Pengerjaan_) dan `Tolak`.
    - **Detail Tiket**: Hasil analisis & alasan AI lengkap, form penetapan/override prioritas final (wajib alasan jika berbeda dari AI), serta penugasan manual PIC. Persetujuan klaim maupun penugasan manual mewajibkan `final_priority` sudah ditetapkan.
- **Verifikasi Selesai**: Menyetujui penyelesaian tiket (`Verifikasi & Tandai Selesai`) atau mengembalikan ke _Dalam Pengerjaan_ dengan alasan wajib yang tersimpan di `ticket_status_logs`.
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

4. **Konfigurasi Database & AI di `.env`**
   Sesuaikan koneksi MySQL (mis. XAMPP) atau SQLite, serta isi konfigurasi AI jika ingin mengaktifkan rekomendasi prioritas otomatis:

    ```env
    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=digifix
    DB_USERNAME=root
    DB_PASSWORD=

    AI_PROVIDER=gemini
    AI_MODEL=gemini-2.5-flash-lite
    AI_API_KEY=
    AI_TIMEOUT=8
    ```

    _(Jika `AI_API_KEY` dikosongkan, sistem tetap berjalan normal menggunakan fallback penetapan prioritas manual oleh Admin.)_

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
