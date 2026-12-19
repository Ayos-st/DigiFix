# PROJECT.md — DigiFix (Sistem Ticketing Perbaikan & Pemeliharaan)

Dokumen ini adalah *source of truth* arsitektur, alur bisnis, skema basis data, dan urutan eksekusi MVP untuk **DigiFix**. Seluruh implementasi kode harus mematuhi spesifikasi di bawah ini tanpa menambahkan fitur di luar cakupan MVP 30 hari.

**Aturan konflik:** tampilan akhir mengikuti folder `Desain Mockup` (Pelapor, Teknisi, Admin). Jika ada perbedaan antara mockup dan dokumen, mockup yang berlaku, kecuali hal yang secara eksplisit dikoreksi di dokumen ini (lihat bagian 7).

---

## 1. Ringkasan Proyek & Tech Stack

* **Nama Aplikasi:** DigiFix — Sistem Ticketing Perbaikan & Pemeliharaan Fasilitas (tampil sebagai "Digision DigiFix")
* **Objek Implementasi:** PT Digital Decision Indonesia (Digision), Pekanbaru
* **Target Waktu:** Kerja Praktik (KP) 30 Hari
* **Cakupan Fasilitas (5 Kategori):** IT & Perangkat, Listrik & Penerangan, AC & Tata Udara, Plumbing/Sanitasi, Furnitur/Ruangan
* **Prinsip Utama:** AI hanya memberikan rekomendasi prioritas (`Kritis`, `Tinggi`, `Sedang`, `Rendah`) beserta alasan klasifikasinya. API AI tidak boleh memblokir pengiriman tiket (timeout 5–10 detik dengan fallback manual). Tidak ada data pribadi sensitif yang dikirim ke API AI.

### Tech Stack yang Dikunci
| Lapisan | Teknologi | Catatan |
| :--- | :--- | :--- |
| **Framework & Backend** | Laravel (PHP) | Arsitektur MVC + Service Class & Policy terpisah |
| **Templating UI** | Laravel Blade | Layout shell per role + komponen tabel/tab/badge reusable |
| **Micro-Interactions** | Alpine.js (bawaan Breeze) | Pop-up/modal `+ Buat Laporan Baru`, konfirmasi tolak/setujui, sidebar toggle, toast |
| **Styling** | Tailwind CSS | Clean Swiss / Minimalist Enterprise, responsif |
| **Database** | MySQL (XAMPP) | Lingkungan pengembangan lokal |
| **Autentikasi** | Laravel Breeze (Blade Stack) | Registrasi publik **dinonaktifkan** |
| **Otorisasi** | Middleware & Laravel Policy | `TicketPolicy`, `TicketClaimPolicy`, `FeedbackPolicy` |
| **Integrasi AI** | HTTP API eksternal | Dibungkus di `App\Services\TicketPriorityAnalyzer` (lihat bagian 6) |
| **Grafik & Visualisasi** | CSS/Tailwind Progress Bar (+ Chart.js opsional) | Batang horizontal sederhana untuk distribusi kategori & rating |
| **Notifikasi UI** | Toast Alpine.js / SweetAlert2 | Feedback visual instan |
| **Pengujian** | Pest / PHPUnit | Feature test untuk workflow, klaim, otorisasi, fallback AI |

---

## 2. Aturan Desain / UI System

* **Gaya Visual:** **Clean Swiss / Minimalist Enterprise** — fokus pada keterbacaan tinggi, whitespace lega, border tipis (`1px`), bayangan minimal, dan hierarki tipografi yang tegas.
* **Palet Warna (diambil dari mockup final; daftarkan sebagai warna kustom di `tailwind.config.js`):**
  * **Background Utama:** `#F4F2FC` (lavender sangat muda)
  * **Surface / Card / Sidebar:** `#FFFFFF` dengan border `#C4C5D5`
  * **Teks Utama & Sekunder:** `#1A1B22` dan `#444653`
  * **Aksen Utama (Primary Action):** `#00288E` (biru tua) untuk tombol utama seperti `+ Buat Laporan Baru`, `Ajukan Ambil Tiket`, dan `Setujui sebagai Teknisi`
  * **Menu Sidebar Aktif / Chip Lembut:** `#DDE1FF`
  * **Badge Prioritas:** `Kritis` merah muda (`#FFDAD6`, teks merah tua), `Tinggi` kuning (`#FEF3C7`, teks cokelat), `Sedang` biru-lavender (`#DDE1FF`, teks biru tua), `Rendah` abu-abu (`#EEEDF7`, teks abu tua)
  * **Badge Status Tiket:** `Menunggu Penugasan` kuning (`#FEF3C7`), `Dalam Pengerjaan` biru muda (`#E0F2FE`), `Menunggu Verifikasi` biru-lavender (`#DDE1FF`), `Selesai` hijau muda (`#DCFCE7`)
  * Nilai hex di atas adalah hasil pengambilan warna dari tangkapan layar; ukur ulang di Stitch jika perlu presisi.
* **Pola Layout:**
  * Sidebar kiri tetap (*fixed/collapsible*) berisi logo, badge role, menu, dan profil user di bagian bawah; area konten dengan judul halaman dan deskripsi singkat di atas.
  * Perpindahan tab menggunakan query parameter standar (`?tab=semua`, `?tab=permintaan`, `?tab=tugas-saya`, `?tab=terbuka`) agar ringan dan stabil.
  * Tabel data berbaris lega (*spacious*), menampilkan badge notifikasi angka pada menu **Semua Tiket** dan tab **Permintaan Teknisi** serta label ringkas seperti *"2 pengaju menunggu"* di kolom Teknisi.
  * Form pembuatan laporan **Pelapor** dibuka sebagai modal/pop-up Alpine.js dari halaman *Tiket Saya* (bukan halaman terpisah di sidebar).

---

## 3. Role, Permission, & User Flow Utama

### Navigasi Sidebar per Role (mengikuti mockup)
* **Pelapor:** `Tiket Saya` (daftar tiket + tombol `+ Buat Laporan Baru` modal; badge jumlah tiket) dan `Beri Feedback` (daftar `Menunggu Penilaian` & `Sudah Dinilai` + form feedback; badge jumlah tiket selesai yang belum dinilai).
* **Teknisi:** `Dashboard` (kinerja pribadi), `Tiket & Tugas` (**2 tab**: `Tugas Saya`, `Tiket Terbuka`; status pengajuan tampil di tabel Tiket Terbuka dan kartu *Status Pengajuan Ambil Tiket* di Dashboard), `Riwayat Selesai`.
* **Admin:** `Dashboard`, `Semua Tiket` (badge notifikasi + tab: `Semua Tiket`, `Permintaan Teknisi`), `Verifikasi Selesai` (badge jumlah menunggu), `Analitik Kepuasan`, `Karyawan & Divisi`, `Kategori & Lokasi`.

### Matriks Hak Akses (Enforced via Policy & Middleware)
| Fitur | Pelapor | Teknisi | Admin |
| :--- | :---: | :---: | :---: |
| Login (tanpa registrasi mandiri) | Ya | Ya | Ya |
| Buat tiket (`+ Buat Laporan Baru`) | Ya (Modal) | Tidak | Opsional |
| Lihat daftar & detail tiket | Milik sendiri | Tugas & Terbuka | Semua |
| Ajukan klaim tiket (`claim`) | Tidak | Ya | Tidak |
| Lihat hasil analisis AI | Tidak | Tidak (hanya prioritas final; jika belum ada tampil "Belum ditetapkan") | Lengkap + alasan |
| Tetapkan / override prioritas final | Tidak | Tidak | Ya |
| Setujui klaim (hanya dari tab Permintaan Teknisi) / tunjuk manual PIC (dari Detail Tiket) | Tidak | Tidak | Ya (1 PIC aktif; prioritas final wajib sudah ditetapkan) |
| Update progres & ajukan verifikasi | Tidak | Tugas sendiri | Pantau |
| Verifikasi & tutup tiket (`Selesai`) / kembalikan ke `Dalam Pengerjaan` (alasan wajib) | Tidak | Tidak | Ya |
| Isi feedback (1x per tiket selesai, lewat menu `Beri Feedback`) | Ya | Tidak | Tidak |
| Dashboard & Analitik | Tidak | Kinerja pribadi | Lengkap |
| CRUD Master Data (soft deactivate) | Tidak | Tidak | Ya |

### User Flow Utama
1. **Pengajuan:** Pelapor membuka *Tiket Saya* → klik `+ Buat Laporan Baru` → isi judul, deskripsi, kategori, lokasi, tingkat dampak (`Rendah`/`Sedang`/`Tinggi`), risiko keselamatan (`Ya`/`Tidak`), serta aset & foto opsional (jpg/jpeg/png, maksimal 2 MB per file) → tiket tersimpan dengan nomor unik (mis. `TKT-2026-0042`), status `Menunggu Penugasan`.
2. **Analisis AI:** Sistem memanggil `TicketPriorityAnalyzer` → simpan rekomendasi & alasan ke `ticket_ai_analyses`. Jika API timeout/gagal, tiket tetap tersimpan dan Admin menetapkan prioritas manual.
3. **Klaim & Penugasan:** Teknisi membuka tab *Tiket Terbuka* → klik `Ajukan Ambil Tiket` (`ticket_claims.status = pending`). Badge muncul di Admin. Admin membuka *Detail Tiket* untuk menetapkan prioritas final (wajib alasan jika override), lalu membuka tab *Permintaan Teknisi* untuk membandingkan beban kerja aktif pengaju dan menyetujui 1 PIC (`ticket_assignments`) atau menolak. **Persetujuan klaim hanya dari tab Permintaan Teknisi, dan baru bisa dilakukan setelah prioritas final ditetapkan** (tombol `Setujui` dinonaktifkan; server menolak dengan pesan "Tetapkan prioritas final terlebih dahulu"). Aturan yang sama berlaku untuk penunjukan manual. Klaim pesaing otomatis `rejected`. Admin juga dapat menunjuk PIC secara manual dari *Detail Tiket* (di luar pengaju). **Begitu PIC ditetapkan (approve klaim atau penunjukan manual), status tiket otomatis menjadi `Dalam Pengerjaan`** oleh `TicketWorkflowService`; `Menunggu Penugasan` berarti belum ada PIC.
4. **Pengerjaan:** Tiket pindah ke *Tugas Saya* milik PIC dengan status `Dalam Pengerjaan` (otomatis, tanpa aksi Teknisi) → catat tindakan di `ticket_work_logs` (`Simpan Catatan Progres`) → klik `Ajukan Verifikasi Selesai` (status `Menunggu Verifikasi`; catatan tindakan & hasil perbaikan wajib diisi).
5. **Verifikasi:** Admin memeriksa catatan di *Verifikasi Selesai* → jika sesuai klik `Verifikasi & Tandai Selesai` (`completed_at` terisi); jika belum klik `Kembalikan ke Pengerjaan` dengan **alasan wajib** yang dicatat di `ticket_status_logs.note` dan dapat dibaca Teknisi.
6. **Feedback & Analitik:** Setelah `Selesai`, Pelapor membuka menu *Beri Feedback* dan mengisi 1 feedback (**4 aspek** rating 1–5: Kecepatan Penanganan, Kualitas Hasil Perbaikan, Pelayanan Teknisi, Komunikasi Progres + komentar opsional). Kepuasan keseluruhan **dihitung otomatis** sebagai rata-rata keempat aspek. Data diagregasi secara statistik oleh `FeedbackAnalyticsService`.

---

## 4. Skema Database

### Tabel & Kolom Utama
1. **`divisions`**: `id`, `division_code` (unique), `name`, `description`, `is_active`
2. **`users`**: `id`, `employee_code` (unique), `name`, `email` (unique), `password`, `role` (`admin`/`teknisi`/`pelapor`), `division_id` (FK → `divisions.id`), `specialization` (nullable, diisi untuk Teknisi, mis. "AC & Listrik"), `is_active`
3. **`ticket_categories`**: `id`, `name`, `description`, `is_active`
4. **`locations`**: `id`, `name`, `building`, `floor`, `detail`, `is_active`
5. **`tickets`**: `id`, `ticket_number` (unique), `reported_by` (FK → `users.id`), `category_id` (FK → `ticket_categories.id`), `location_id` (FK → `locations.id`), `asset_name` (nullable), `title`, `description`, `impact`, `safety_risk`, `ai_priority` (nullable), `final_priority` (nullable), `priority_override_reason` (nullable), `priority_set_at` (nullable; waktu Admin pertama kali menetapkan prioritas final), `status`, `submitted_at`, `completed_at` (nullable)
6. **`ticket_ai_analyses`**: `id`, `ticket_id` (FK → `tickets.id`), `provider`, `model_name`, `recommended_priority` (nullable), `rationale` (nullable), `processing_status` (`success`/`timeout`/`failed`), `duration_ms` (nullable), `error_message` (nullable), `created_at`
7. **`ticket_claims`**: `id`, `ticket_id` (FK → `tickets.id`), `technician_id` (FK → `users.id`), `note` (nullable), `status` (`pending`/`approved`/`rejected`), `reviewed_by` (nullable FK → `users.id`), `reviewed_at` (nullable), `created_at`
8. **`ticket_assignments`**: `id`, `ticket_id` (FK → `tickets.id`), `technician_id` (FK → `users.id`), `assigned_by` (FK → `users.id`), `assigned_at`, `ended_at` (nullable), `notes` (nullable)
9. **`ticket_status_logs`**: `id`, `ticket_id` (FK → `tickets.id`), `from_status`, `to_status`, `changed_by` (FK → `users.id`), `note` (nullable; **wajib** saat Admin mengembalikan tiket ke `Dalam Pengerjaan`), `created_at`
10. **`ticket_work_logs`**: `id`, `ticket_id` (FK → `tickets.id`), `technician_id` (FK → `users.id`), `work_description`, `result`, `created_at`
11. **`ticket_attachments`**: `id`, `ticket_id` (FK → `tickets.id`), `uploaded_by` (FK → `users.id`), `path`, `original_name`, `mime_type`, `size`
12. **`feedbacks`**: `id`, `ticket_id` (unique FK → `tickets.id`), `submitted_by` (FK → `users.id`), `rating_response_time`, `rating_quality`, `rating_technician`, `rating_communication` (keempatnya input form, 1–5), `overall_rating` (decimal 2,1; **dihitung otomatis** = rata-rata keempat rating, bukan input form), `comment` (nullable), `submitted_at`

### Relasi Kunci
* `divisions` 1—N `users`
* `users` 1—N `tickets` (via `reported_by`)
* `tickets` 1—N `ticket_ai_analyses`, `ticket_claims`, `ticket_assignments`, `ticket_status_logs`, `ticket_work_logs`, `ticket_attachments`
* `tickets` 1—1 `feedbacks` (enforced via unique constraint pada `ticket_id`)

---

## 5. Daftar Route / Halaman Utama

Seluruh route Teknisi berprefix `/technician` dan Admin berprefix `/admin`, masing-masing dalam grup middleware `role:teknisi` dan `role:admin`.

### Umum & Autentikasi
* `GET /login`, `POST /login`, `POST /logout` (registrasi publik dimatikan)
* `GET /dashboard` (redirect sesuai role: Admin → `/admin/dashboard`, Teknisi → `/technician/dashboard`, Pelapor → `/tickets`)

### Pelapor (`role:pelapor`)
* `GET /tickets` — Halaman *Tiket Saya* (+ modal Alpine.js `+ Buat Laporan Baru`, filter status)
* `POST /tickets` — Simpan tiket baru + trigger analisis AI
* `GET /tickets/{ticket}` — Detail/progres tiket milik sendiri (aksi `Lihat Progres`)
* `GET /feedback` — Halaman *Beri Feedback* (tiket `Selesai` yang menunggu penilaian & yang sudah dinilai)
* `POST /tickets/{ticket}/feedback` — Simpan 1 feedback final (4 rating + komentar; `overall_rating` dihitung server)

### Teknisi (`role:teknisi`)
* `GET /technician/dashboard` — Dashboard kinerja & statistik pribadi
* `GET /technician/tickets?tab=tugas-saya|terbuka` — Daftar *Tiket & Tugas*
* `GET /technician/history` — *Riwayat Selesai*
* `POST /technician/tickets/{ticket}/claims` — Ajukan ambil tiket (`claim`)
* `POST /technician/tickets/{ticket}/work-logs` — Catat progres pekerjaan (status sudah `Dalam Pengerjaan` sejak PIC ditetapkan)
* `POST /technician/tickets/{ticket}/request-verification` — Ajukan status `Menunggu Verifikasi`

### Admin (`role:admin`)
* `GET /admin/dashboard` — Ringkasan operasional & beban kerja
* `GET /admin/tickets?tab=semua|permintaan` — Daftar *Semua Tiket* & *Permintaan Teknisi* (dengan badge)
* `GET /admin/tickets/{ticket}` — Detail tiket, analisis AI lengkap, override prioritas, penugasan manual (**tanpa** persetujuan klaim)
* `PATCH /admin/tickets/{ticket}/priority` — Tetapkan / override prioritas final (alasan wajib jika berbeda dari rekomendasi AI)
* `POST /admin/tickets/{ticket}/assign` — Penugasan manual teknisi PIC; ditolak (422) jika `final_priority` belum terisi
* `POST /admin/claims/{claim}/approve` — Setujui klaim (klaim lain otomatis `rejected`); hanya dipanggil dari tab *Permintaan Teknisi*; ditolak (422) jika `final_priority` belum terisi
* `POST /admin/claims/{claim}/reject` — Tolak klaim
* `GET /admin/verifications` — Halaman *Verifikasi Selesai*
* `POST /admin/tickets/{ticket}/verify` — Verifikasi: `decision=selesai` atau `decision=kembalikan` (field `note` wajib jika `kembalikan`)
* `GET /admin/analytics` — *Analitik Kepuasan* & performa teknisi
* `GET /admin/employees` — Halaman gabungan *Karyawan & Divisi*; `POST/PUT/PATCH /admin/employees...` dan `POST/PUT/PATCH /admin/divisions...` untuk tambah, ubah, dan toggle `is_active` (via modal)
* `GET /admin/master-data` — Halaman gabungan *Kategori & Lokasi*; `POST/PUT/PATCH /admin/categories...` dan `/admin/locations...` untuk tambah, ubah, dan toggle `is_active` (via modal)
* Semua master data memakai penonaktifan (`is_active`), tidak ada hapus permanen.

---

## 6. Struktur Kode & Spesifikasi Teknis

### Struktur Kode (controller per area)
| Komponen | Tanggung Jawab |
| :--- | :--- |
| **Models & Enums** | `User`, `Division`, `TicketCategory`, `Location`, `Ticket`, `TicketAiAnalysis`, `TicketClaim`, `TicketAssignment`, `TicketStatusLog`, `TicketWorkLog`, `TicketAttachment`, `Feedback`; enum `Role`, `TicketStatus`, `Priority`, `ClaimStatus` |
| **Controllers: Umum & Pelapor** | `DashboardController` (redirect sesuai role), `TicketController` (index, store, show), `FeedbackController` (index, store); autentikasi dari Breeze |
| **Controllers: Teknisi** (`App\Http\Controllers\Technician`) | `DashboardController`, `TicketController` (tab Tugas Saya & Tiket Terbuka, history), `TicketClaimController` (store), `WorkLogController` (store, requestVerification) |
| **Controllers: Admin** (`App\Http\Controllers\Admin`) | `DashboardController`, `TicketController` (index tab semua/permintaan, show, updatePriority, assign), `ClaimController` (approve, reject), `VerificationController` (index, verify), `AnalyticsController`, `EmployeeController`, `DivisionController`, `CategoryLocationController` (halaman gabungan), `CategoryController`, `LocationController` |
| **Policies** | `TicketPolicy`, `TicketClaimPolicy`, `FeedbackPolicy` |
| **Services** | `TicketWorkflowService` (satu-satunya pintu perubahan status: validasi transisi, tulis `ticket_status_logs`, isi `completed_at`, akhiri assignment), `TicketClaimService` (approve + auto-reject pesaing, reject), `TicketPriorityAnalyzer` (AI), `FeedbackAnalyticsService` (agregasi rating), `DashboardMetricsService` (metrik operasional) |
| **Blade Views & Partials** | Layout shell per role (`layouts/app`), komponen tabel/tab/badge reusable, partial modal Alpine.js (`modals/create-ticket`, `modals/reject-claim`, `modals/return-ticket`, dll.) |

### Spesifikasi Integrasi AI (`TicketPriorityAnalyzer`)
* **Pemicu:** setelah tiket tersimpan (`POST /tickets`). Tiket disimpan lebih dulu, baru analisis dipanggil, sehingga kegagalan AI tidak pernah membatalkan tiket.
* **Data yang dikirim:** hanya `title`, `description`, nama kategori, `impact`, dan `safety_risk`. **Tidak dikirim:** identitas pelapor, divisi, lokasi, nama aset, dan lampiran.
* **Format jawaban:** JSON `{"priority": "Kritis|Tinggi|Sedang|Rendah", "rationale": "alasan singkat Bahasa Indonesia"}`. Jawaban divalidasi; nilai di luar empat prioritas dianggap gagal.
* **Pedoman prioritas (draf prompt):** `Kritis` = ada risiko keselamatan dan/atau layanan inti berhenti total; `Tinggi` = gangguan besar tanpa risiko keselamatan; `Sedang` = mengganggu sebagian dan masih ada solusi sementara; `Rendah` = tidak mendesak atau kosmetik. Disempurnakan di Tahap 5 dan diuji dengan dataset sintetis.
* **Timeout & fallback:** timeout 8 detik (konfigurasi 5–10 detik). Jika timeout, error, atau jawaban tidak valid: simpan baris `ticket_ai_analyses` dengan `processing_status` `timeout`/`failed` + `error_message`, biarkan `tickets.ai_priority` kosong, Admin menetapkan prioritas manual.
* **Penyimpanan hasil:** jika berhasil, simpan `provider`, `model_name`, `recommended_priority`, `rationale`, `processing_status = success`, `duration_ms`, lalu isi `tickets.ai_priority`.
* **Konfigurasi:** `AI_PROVIDER`, `AI_MODEL`, `AI_API_KEY`, `AI_TIMEOUT` di `.env` (jangan di-commit; `.env.example` dikosongkan). **Provider dan model AI belum ditentukan.**
* **Visibilitas:** rekomendasi dan alasan hanya terlihat oleh Admin. Teknisi dan Pelapor hanya melihat prioritas final.

### Rumus Metrik Dashboard & Analitik
| Metrik | Rumus / Aturan Perhitungan |
| :--- | :--- |
| Tugas aktif (beban kerja teknisi) | Jumlah tiket dengan `ticket_assignments` aktif (`ended_at` kosong) dan status `Dalam Pengerjaan` atau `Menunggu Verifikasi` |
| Akurasi persetujuan rekomendasi AI | (tiket dengan `final_priority` = `ai_priority` ÷ tiket yang memiliki keduanya) × 100%, pada periode filter |
| Respon Awal Admin | Rata-rata (`priority_set_at` − `submitted_at`) |
| Penyelesaian Total (Admin) | Rata-rata (`completed_at` − `submitted_at`) tiket `Selesai` |
| Rata-rata Selesai (Teknisi) | Rata-rata (`completed_at` − `assigned_at`) tiket `Selesai` milik teknisi; dibanding target (default 4,5 jam, di `config/digifix.php`) |
| Kepuasan keseluruhan per tiket | `overall_rating` = rata-rata 4 rating aspek, 1 desimal, disimpan otomatis saat feedback dikirim |
| Kepuasan umum & rata-rata per aspek | Rata-rata `overall_rating` dan tiap kolom rating pada periode filter |
| Tingkat partisipasi Pelapor | (jumlah feedback ÷ jumlah tiket `Selesai`) × 100% |
| Rating Teknisi | Rata-rata `overall_rating` tiket `Selesai` yang ditangani teknisi (assignment terakhir) |
| Pekerjaan selesai per kategori | Jumlah tiket `Selesai` milik teknisi per kategori + persentase |
| Distribusi kategori & komposisi prioritas | Jumlah tiket per kategori dan per `final_priority` pada periode filter |

### Aturan Lampiran
* Foto bukti: format jpg/jpeg/png, maksimal **2 MB** per file; divalidasi di server dan disimpan di `storage/app/public`, metadata di `ticket_attachments`.

---

## 7. Koreksi terhadap Mockup & Catatan Implementasi

* **Koreksi desain:** Teknisi hanya melihat **prioritas final**. Pada mockup *Tiket Terbuka*, tiket yang prioritasnya belum ditetapkan harus menampilkan "Belum ditetapkan", bukan nilai rekomendasi AI.
* **Koreksi desain:** dropdown *Perbarui Status Pekerjaan* pada mockup Tugas Saya tidak lagi perlu memilih status awal, karena tiket otomatis `Dalam Pengerjaan`; cukup tampilkan status sebagai label.
* **Koreksi desain:** pada tab *Permintaan Teknisi* dan panel *Tugaskan Teknisi* (Detail Tiket), tombol `Setujui sebagai Teknisi` / `Tugaskan Teknisi` tampil nonaktif beserta petunjuk "Tetapkan prioritas final terlebih dahulu" selama prioritas final belum terisi; kartu menampilkan "Prioritas: Belum ditetapkan".
* **Koreksi desain:** form feedback hanya **4 aspek**; baris "5. Kepuasan Keseluruhan" di mockup dihapus. Pada *Analitik Kepuasan*, batang "Kepuasan Keseluruhan" dihapus; angka kepuasan umum tetap tampil dari rata-rata `overall_rating`.
* **Ditambahkan saat implementasi (tanpa mockup baru):** modal alasan pada `Kembalikan ke Pengerjaan`; modal `+ Buat Laporan Baru` (termasuk unggah foto); halaman detail tiket Pelapor (`Lihat Progres`); lupa password, profil, dan posisi tombol logout. Seluruhnya mengikuti gaya mockup yang ada.
* Data dummy pada mockup (beban kerja teknisi, nomor tiket, jumlah badge) belum konsisten satu sama lain dan akan diperbaiki; seeder harus memakai satu set data yang konsisten.

---

## 8. Urutan Eksekusi MVP (Checklist Bertahap)

- [ ] **Tahap 1 — Fondasi & Auth:** Inisialisasi Laravel + Breeze (Blade), matikan route registrasi publik, buat enum (`Role`, `TicketStatus`, `Priority`, `ClaimStatus`), setup Tailwind (warna kustom dari bagian 2) & Alpine.js.
- [ ] **Tahap 2 — Database & Seeder:** Buat seluruh migration (12 tabel, termasuk `users.specialization`, `locations.is_active`, `tickets.priority_set_at`, `ticket_ai_analyses.duration_ms`), relasi Model Eloquent, serta Seeder (divisi, 5 kategori, lokasi, akun dummy Admin/Teknisi/Pelapor dengan spesialisasi teknisi).
- [ ] **Tahap 3 — Master Data & Otorisasi:** Implementasi `TicketPolicy`, `TicketClaimPolicy`, `FeedbackPolicy`, middleware role, serta CRUD Admin (*Karyawan & Divisi*, *Kategori & Lokasi*) dengan penonaktifan `is_active`.
- [ ] **Tahap 4 — Layout Shell & Pelapor:** Bangun layout sidebar per role, halaman *Tiket Saya*, modal Alpine.js `+ Buat Laporan Baru`, upload lampiran opsional (jpg/jpeg/png ≤ 2 MB), dan pembuatan nomor tiket unik.
- [ ] **Tahap 5 — Integrasi AI & Fallback:** Bangun `TicketPriorityAnalyzer` sesuai spesifikasi bagian 6 (timeout 5–10 detik), simpan ke `ticket_ai_analyses`, pastikan tiket tetap tersimpan saat API gagal/timeout. Susun dataset evaluasi sintetis 30–50 laporan berlabel acuan dan ukur kesesuaian rekomendasi AI.
- [ ] **Tahap 6 — Mekanisme Klaim & Penugasan:** Bangun `TicketClaimService`, halaman *Tiket & Tugas* (Teknisi, 2 tab), badge notifikasi + tab *Permintaan Teknisi* (Admin), override prioritas wajib alasan, approve 1 PIC dari tab Permintaan Teknisi (auto-reject pesaing), dan penugasan manual dari Detail Tiket; keduanya mewajibkan prioritas final sudah terisi (tombol disabled di UI + validasi server).
- [ ] **Tahap 7 — Pengerjaan & Verifikasi:** Implementasi `TicketWorkflowService`, pencatatan `ticket_work_logs` dan `ticket_status_logs`, pengajuan `Menunggu Verifikasi`, halaman *Verifikasi Selesai* Admin dengan alasan wajib saat mengembalikan tiket.
- [ ] **Tahap 8 — Feedback & Analitik:** Menu *Beri Feedback* Pelapor (4 aspek, `overall_rating` otomatis, unique constraint 1 tiket = 1 feedback), `FeedbackAnalyticsService`, `DashboardMetricsService`, *Analitik Kepuasan* (Admin), dan *Dashboard Kinerja* (Teknisi).
- [ ] **Tahap 9 — Pengujian & Poles Akhir:** Jalankan skenario UAT-01 s.d. UAT-17 (Feature test + uji manual), validasi responsivitas UI, dan siapkan data uji/skenario demo presentasi KP.

### Skenario UAT Tambahan (selain UAT-01 s.d. UAT-13 pada dokumen Rincian Proyek)
* **UAT-14:** Admin mengembalikan tiket ke `Dalam Pengerjaan` tanpa alasan → ditolak; dengan alasan → status kembali dan alasan tersimpan di `ticket_status_logs`.
* **UAT-15:** Pelapor mengunggah foto > 2 MB atau bukan jpg/jpeg/png → ditolak dengan pesan validasi.
* **UAT-16:** Teknisi membuka *Tiket Terbuka* untuk tiket tanpa prioritas final → tampil "Belum ditetapkan", rekomendasi AI tidak terlihat.
* **UAT-17:** Admin menyetujui klaim atau menugaskan manual pada tiket tanpa prioritas final → tombol nonaktif / server menolak dengan pesan "Tetapkan prioritas final terlebih dahulu"; setelah prioritas disimpan, berhasil.
