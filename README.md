# Nunukan Smart Control

**Survey & Team Performance Monitoring — BPS Kabupaten Nunukan**

> _Everyone Has a Target, Everyone Is Measured, Everyone Can Be a Champion._

Aplikasi internal untuk memantau pelaksanaan kegiatan survei, target dan realisasi, tenggat waktu, serta kinerja tim BPS Kabupaten Nunukan. Aplikasi menghitung **Smart Performance Score (SPS)** secara transparan dan menyajikan leaderboard, laporan tren, serta ekspor Excel/PDF.

---

## Ringkasan Fitur

- **Dashboard monitoring** — ringkasan kegiatan, capaian keseluruhan, capaian per tim, kegiatan yang memerlukan perhatian, aktivitas terbaru, dan peringkat tim.
- **One Dashboard** - status pengendalian otomatis (selesai, berjalan sesuai jadwal, deadline ≤ 3 hari, melewati deadline, tidak diperbarui > 7 hari), pekerjaan prioritas, rekap rapat pimpinan Senin per tim, aspek pengendalian, mekanisme mingguan, dan lima aturan wajib.
- **Pembagian tugas 2027** — daftar 27 pegawai (nama samaran), 6 tim kerja, 154 butir tugas, pencarian, filter tim, dan rincian tugas per pegawai.
- **Monitoring survei** — daftar, pencarian, filter tim/status/jenis/periode, detail kegiatan, riwayat realisasi, catatan progres, penyelesaian kegiatan, dan pengelolaan data oleh Super Admin.
- **Data tim** — anggota tim, jumlah kegiatan, total target/realisasi, rata-rata capaian, SPS, dan halaman drill-down per tim.
- **Smart Performance Score (SPS)** — perhitungan target, ketepatan waktu, kualitas, dan kedisiplinan pelaporan dengan normalisasi bobot bila ada komponen yang belum tersedia.
- **Leaderboard** — peringkat tim yang memenuhi syarat, tim yang belum dapat dinilai, kartu tim terbaik dan tim yang perlu perbaikan, serta penyimpanan snapshot SPS.
- **Laporan & tren** — rekap per tim, kegiatan selesai, kegiatan terlambat, grafik target vs realisasi, tren realisasi bulanan, ekspor **Excel** dan **PDF**.
- **Manajemen pengguna** — tambah/ubah pengguna, peran, penempatan tim, status aktif, dan reset kata sandi.
- **Pengaturan** — profil, kata sandi, bobot SPS, penilaian kualitas/pelaporan, import Excel, dan informasi sistem.
- **Audit trail** — riwayat aktivitas pengguna dan perubahan data penting.
- **Keamanan dasar** — autentikasi, otorisasi berbasis peran, pembatasan percobaan login, blokir akun nonaktif, validasi server-side, CSRF, dan konfirmasi hapus.

---

## Teknologi

| Komponen | Keterangan |
|---|---|
| Backend | Laravel 12, PHP 8.3 |
| Database | MySQL 5.7+ / 8.x |
| Tampilan | Blade, Bootstrap 5.3, CSS aplikasi |
| Grafik | Chart.js 4 |
| Ikon | Komponen SVG Lucide lokal |
| Ekspor | PhpSpreadsheet (Excel), DomPDF (PDF) |
| Build frontend | Tidak diperlukan — aset disimpan lokal di `public/assets` |

---

## Peran Pengguna

| Peran | Akses Utama |
|---|---|
| **Super Admin** | Seluruh data, pengguna, tim, survei, target, tenggat, indikator, penilaian, import, dan audit log. |
| **Kepala BPS** | Dashboard, monitoring survei, data tim, leaderboard, laporan, dan ekspor (baca-saja). |
| **Ketua Tim** | Survei timnya, input realisasi, catatan progres, penyelesaian kegiatan, laporan, dan skor timnya. |
| **Operator** | Input realisasi sesuai penugasan, catatan progres, dan laporan tim. |

Akun nonaktif tidak dapat masuk. Percobaan login dibatasi 5 kali per menit per kombinasi akun/IP.

---

## Akun Demo

Jalankan seeder terlebih dahulu, lalu masuk melalui halaman `/login` menggunakan username **atau** email.

| Peran | Username | Kata Sandi |
|---|---|---|
| Super Admin | `admin` | `admin123` |
| Kepala BPS | `kepala` | `kepala123` |
| Ketua Tim Statistik Sosial | `ketua.sosial` | `ketua123` |
| Ketua Tim Statistik Produksi | `ketua.produksi` | `ketua123` |
| Ketua Tim Neraca Wilayah dan Analisis Statistik | `ketua.neraca` | `ketua123` |
| Ketua Tim Integrasi Pengolahan dan Diseminasi Statistik | `ketua.ipds` | `ketua123` |
| Ketua Tim Umum dan Kepegawaian | `ketua.umum` | `ketua123` |
| Operator Statistik Sosial | `operator.sosial` | `operator123` |
| Operator Statistik Produksi | `operator.produksi` | `operator123` |
| Operator Neraca Wilayah | `operator.neraca` | `operator123` |
| Operator Pengolahan Data | `operator.ipds` | `operator123` |
| Operator Umum dan Keuangan | `operator.umum` | `operator123` |

> **Penting:** ganti seluruh kata sandi demo sebelum aplikasi digunakan di lingkungan produksi.

---

## Instalasi

### Kebutuhan

- PHP 8.2 atau lebih baru (disarankan 8.3) dengan ekstensi `mbstring`, `openssl`, `pdo_mysql`, `zip`, `gd`
- Composer
- MySQL 5.7+ atau 8.x
- Tidak memerlukan Node.js/npm

### Langkah

```bash
composer install
copy .env.example .env
php artisan key:generate
```

Buat database MySQL, lalu sesuaikan `.env`:

```dotenv
APP_NAME="Nunukan Smart Control"
APP_URL=http://localhost:8000
APP_LOCALE=id
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nunukan_smart_control
DB_USERNAME=root
DB_PASSWORD=
```

Pada lingkungan Laragon di proyek ini, MySQL berjalan di **port 3307**, sehingga `DB_PORT=3307`. Sesuaikan dengan konfigurasi server Anda.

Jalankan migrasi dan data awal:

```bash
php artisan migrate --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

> `migrate:fresh --seed` akan **menghapus seluruh data**. Gunakan hanya untuk instalasi/demo baru, bukan pada database produksi.

---

## Sumber Data dan Catatan Penting

Data nama kegiatan mengacu pada spreadsheet perencanaan kegiatan BPS Kabupaten Nunukan:

<https://docs.google.com/spreadsheets/d/1XOdn_Olh71_F-RHRM4QCJ1uZOkUGs9f_P0Zo4b6z3lc/edit?usp=sharing>

Spreadsheet tersebut **hanya memuat nama kegiatan survei**, tanpa target, realisasi, tim penanggung jawab, atau tenggat waktu resmi. Karena itu:

- Seeder memuat **26 kegiatan**: 11 kegiatan ilustratif tahun 2026 dan 15 rencana tahun 2027.
- **Target, realisasi, tenggat, dan penilaian pada data awal adalah contoh perencanaan untuk mendemonstrasikan aplikasi — bukan angka resmi BPS.**
- Data contoh dapat diubah melalui aplikasi atau diganti melalui import Excel.
- Halaman **One Dashboard** mengikuti rancangan `One_Dashboard_BPS_Nunukan.docx`. Status dihitung dari data monitoring survei yang tersedia.
- Halaman **Pembagian Tugas 2027** mengikuti `Pembagian_Tugas_BPS_2027_Nama_Samaran.docx` dan bersifat referensi rencana penugasan; belum memiliki target, realisasi, atau deadline resmi.
- Jangan menjalankan seeder data contoh pada database produksi. Gunakan import untuk memasukkan data resmi.

---

## Metode Smart Performance Score (SPS)

SPS menggunakan skala 0–100:

```text
SPS = (Target × 50%) + (Ketepatan Waktu × 25%) + (Kualitas × 15%) + (Kedisiplinan Pelaporan × 10%)
```

| Komponen | Bobot | Cara Perolehan |
|---|---:|---|
| Pencapaian target | 50% | Total realisasi terhadap total target, dibatasi maksimal 100%. |
| Ketepatan waktu | 25% | Progres aktual dibandingkan jadwal linier; kegiatan selesai tepat waktu bernilai 100; keterlambatan dikenakan penalti proporsional. |
| Kualitas hasil | 15% | Dinilai manual oleh Super Admin per tim dan periode. |
| Kedisiplinan pelaporan | 10% | Dinilai manual oleh Super Admin per tim dan periode. |

Ketentuan tambahan:

- Bila komponen kualitas atau pelaporan belum diisi, bobot komponen yang tersedia **dinormalisasi ulang** sehingga total bobot tetap 100%. Komponen yang tidak tersedia tidak dianggap nol.
- Tim hanya diberi peringkat bila memiliki kegiatan, target > 0, dan setidaknya satu komponen SPS yang dapat dihitung.
- Tim tanpa data yang memadai ditampilkan terpisah sebagai **Belum Dinilai**, bukan diperingkatkan di bawah tim lain.
- Label kinerja: **90–100 Excellent**, **80–89 Very Good**, **70–79 Good**, **60–69 Needs Improvement**, **<60 Poor**.
- Filter periode dan jenis kegiatan memengaruhi perhitungan SPS dan leaderboard.
- Tombol **Hitung Ulang & Simpan** pada leaderboard menyimpan snapshot SPS; tampilan leaderboard selalu dapat menghitung ulang data secara langsung.

Nilai SPS dapat dihitung untuk kegiatan dengan tim sebagai penanggung jawab utama maupun tim pendukung pada penugasan survei.

---

## Import dan Ekspor

### Import Excel

1. Masuk sebagai **Super Admin**.
2. Buka **Pengaturan → Import Data**.
3. Unduh template Excel.
4. Isi data sesuai kolom template, lalu unggah berkas.

Format yang diterima: `.xlsx`, `.xls`, `.csv` (maksimal 10 MB).

Kolom utama:

- **Kode** dan **Nama** — wajib.
- **Tim**, **Ketua**, **Jenis**, **Tahun**, **Target**, **Satuan**, **Realisasi**.
- **Indikator**, **Tanggal Mulai**, **Deadline**, **Status**, **Catatan**, **Tim Pendukung** (pisahkan dengan koma).

Baris dengan kode yang sudah ada akan diperbarui; kode baru akan menambah kegiatan. Kesalahan per baris ditampilkan setelah proses import. Perubahan realisasi dicatat sebagai riwayat penyesuaian.

### Ekspor Laporan

Pada halaman **Laporan & Tren**, gunakan tombol:

- **Export Excel** — rekap tim, rincian kegiatan, dan ringkasan.
- **Export PDF** — laporan siap cetak berformat lanskap dengan ringkasan, rekap tim, dan rincian kegiatan.

Ekspor mengikuti filter periode, jenis kegiatan, dan tim yang sedang aktif.

---

## Struktur Database Utama

- `users`
- `teams`
- `team_members`
- `surveys`
- `survey_assignments`
- `performance_indicators`
- `realizations`
- `quality_assessments`
- `performance_scores`
- `activity_logs`

Relasi utama: satu tim memiliki banyak survei; satu survei dapat memiliki banyak tim pendukung melalui `survey_assignments`. Realisasi disimpan sebagai riwayat penambahan dan disinkronkan ke total realisasi survei.

---

## Pengujian

```bash
php artisan test
```

Test menggunakan SQLite in-memory dan **tidak mengubah database MySQL aplikasi**. Cakupan saat ini mencakup autentikasi, blokir akun nonaktif, otorisasi peran, perhitungan SPS, normalisasi komponen, tim tanpa data, serta akses dan pembatasan data pada One Dashboard.

Pemeriksaan kode:

```bash
vendor\bin\pint --test
php artisan route:list
php artisan view:cache
```

Alur yang telah diuji secara manual: login semua peran, dashboard, CRUD survei, realisasi, catatan, selesai/buka kembali, anggota tim, penilaian, leaderboard dan hitung ulang, filter laporan, ekspor Excel/PDF, CRUD pengguna, status/reset kata sandi, bobot, import Excel, validasi, CSRF, serta respons desktop/tablet/mobile.

---

## Struktur Proyek Singkat

```text
app/
  Http/Controllers/       Controller halaman dan aksi
  Http/Middleware/        Middleware peran dan status aktif
  Models/                 Model Eloquent
  Services/               SPS, progres survei, laporan, ekspor, import, audit
database/
  migrations/             Skema database
  seeders/                Data awal/demo
resources/views/          Blade: dashboard, survei, tim, laporan, pengaturan
public/assets/            Bootstrap, Chart.js, CSS, JavaScript, logo BPS
routes/web.php            Peta route dan otorisasi
tests/Feature/            Test autentikasi, SPS, dan One Dashboard
```

---

## Catatan Keamanan Produksi

- Ubah kata sandi semua akun demo.
- Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` yang benar.
- Gunakan kredensial database khusus aplikasi, bukan `root`.
- Jalankan di balik HTTPS dan aktifkan cookie aman.
- Lindungi berkas `.env` dan lakukan backup database secara berkala.
- Batasi akses folder server hanya ke direktori `public`.
- Jangan menjalankan `php artisan migrate:fresh --seed` pada data produksi.

---

© 2026 Badan Pusat Statistik Kabupaten Nunukan. Aplikasi internal untuk kebutuhan monitoring kinerja.
