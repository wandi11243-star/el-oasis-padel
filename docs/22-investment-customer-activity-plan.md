# 22 — Plan: Halaman Investasi & Aktivitas Pelanggan

Status: **sudah dikerjakan lokal** (24 November 2026), belum di-push; lihat F6-24. Nomor 21 dipakai plan POS F&B di branch `docs/pos-fnb-plan`.

## Permintaan pengguna

1. Halaman khusus **Investasi** berisi laporan keuangan serta laporan pendapatan dan pengeluaran.
2. Panel **BEP & ROI Investasi** dihapus dari Dashboard dan dipindah ke halaman Investasi. Aksesnya bisa dikelola.
3. Pelanggan dan member: sudah berapa kali datang, siapa yang paling sering main, dan berapa lama mainnya.

## Keputusan pengguna

| Pertanyaan | Jawaban |
| --- | --- |
| "Sering main siapa" | **Peringkat siapa yang paling sering main**, plus coach tersering. Teman main **tidak** dicatat; tanpa tabel baru. |
| Akses awal Investasi | **Owner, Manager, Investor** (sama dengan yang sekarang melihat BEP). |
| Detail laporan | **Ringkasan + rincian transaksi**, lihat saja. |
| Kapan dihitung datang | **Booking yang jamnya sudah lewat = datang**, kecuali batal atau ditandai Tidak Hadir. Beberapa booking sehari = satu kali datang. |
| Kode draft sebelumnya | **Dibuang.** Kerjakan dari nol mengikuti plan ini. |

## Bagian A — Halaman Investasi

### Izin (`app/Authorization/Permissions.php`)

Grup baru `investment` (label "Investasi", setelah `dashboard`):

| Permission | Isi | Owner | Manager | Investor | Lainnya |
| --- | --- | :-: | :-: | :-: | :-: |
| `investment.view` | Buka halaman, lihat BEP & ROI | ✅ | ✅ | ✅ | — |
| `investment.view-reports` | Laporan keuangan, pendapatan, pengeluaran, rincian | ✅ | ✅ | ✅ | — |

- Dua izin terpisah supaya Owner bisa memberi BEP saja tanpa laporan. Otomatis muncul di menu Peran & Izin.
- `manager` memakai "semua kecuali daftar", jadi otomatis dapat. `investor` perlu ditambah eksplisit.
- Label `dashboard.view-financials` menjadi "Lihat data keuangan di dashboard" (tanpa BEP & ROI).
- Seeder memberi izin baru hanya ke peran sistem. **Peran custom** yang dulu melihat BEP lewat dashboard harus diberi `investment.view` oleh Owner.

### Backend

- Route `GET /investment` → `InvestmentController@index`, name `investment.index`, middleware `can:investment.view`.
- `app/Services/Investment/InvestmentReportService.php`:
  - `period(from, to)` format `Y-m`, maksimal 120 bulan. Default: dari bulan mulai operasi (atau transaksi pertama bila lebih awal) sampai bulan ini (atau transaksi terakhir bila lebih akhir), agar profit default sama dengan akumulasi BEP (BR-70).
  - `statement()`: total, profit, margin, dan kategori beserta porsi %. Pakai ulang `MetricsService::financials` dan `DashboardDetailsService::categoryAmounts` dengan `new Period('custom', …)`.
  - `monthly()`: semua bulan dalam rentang termasuk yang kosong — pendapatan, pengeluaran, profit, akumulasi.
- Rincian transaksi: filter jenis dan kategori, 25 baris per halaman, `source_label` seperti di `TransactionController`.
- Tanpa `investment.view-reports`: `statement`, `monthly`, `transactions` dikirim **null** (termasuk saat partial reload), bukan hanya disembunyikan.
- `BreakEvenService` dan rumus BR-70..75 **tidak diubah**.
- `DashboardController`: hapus prop `breakEven` dan dependensinya.
- `HomeController::LANDING`: tambah `investment.view` → `investment.index`.
- **PDF bulanan** (`DownloadMonthlyPdf`, `resources/views/reports/monthly-investor.blade.php`) juga memuat BEP. Tampilkan bagian itu hanya bila punya `investment.view`; kalau tidak, pencabutan akses bisa dilewati lewat PDF.

### Frontend

- `resources/js/pages/investment/Index.vue`, urutan: panel BEP → filter bulan + pilihan cepat (Bulan ini / Tahun ini / Sejak mulai operasi) → 4 kartu (Pendapatan, Pengeluaran, Profit bersih, Margin) → grafik + tabel per bulan → Laporan Pendapatan dan Laporan Pengeluaran per kategori → Rincian Transaksi. Tombol Unduh Excel bila punya `report.export`.
- Pindahkan `components/app/dashboard/BreakEvenPanel.vue` ke `components/app/investment/`; ganti teks "tidak mengikuti filter periode dashboard".
- `Dashboard.vue`: hapus panel, prop, dan import BEP.
- `lib/navigation.ts`: menu "Investasi" di grup Utama, setelah Dashboard, izin `investment.view`.
- Warna grafik yang sudah lolos uji buta warna di latar terang: pendapatan `#1494A8`, pengeluaran `#D9701A`, profit `#6B4FBB`. Mode gelap belum diuji.

## Bagian B — Aktivitas Pelanggan & Member

### Aturan hitung (usulan BR-110)

- **Datang** = jumlah tanggal berbeda dari reservasi yang: tidak batal, tidak dihapus, bukan `no_show`, dan sudah mulai (tanggal lewat, atau hari ini dengan jam mulai ≤ sekarang, atau sudah check-in). Ditambah sesi coach **Selesai yang tidak punya reservasi**, agar tidak dihitung dua kali.
- **Lama main** = total durasi booking (menit) + durasi sesi coach tanpa reservasi. Dua lapangan bersamaan dihitung dua kali karena yang dijumlah durasi booking.
- **Rata-rata** = lama main ÷ jumlah datang. **Per bulan** = jumlah datang ÷ jumlah bulan sejak pertama datang, bulan ini ikut dihitung.
- **Coach tersering** = dari sesi berstatus Selesai.
- Booking tanpa data pelanggan (walk-in tanpa no. HP, `customer_id` null) **tidak terhitung**.
- `Attendance` null tetap dihitung datang (di demo semuanya null).

### Backend

- `app/Services/Customers/CustomerActivityService.php`: satu subquery gabungan (reservasi `UNION ALL` sesi coach), di-`leftJoinSub` ke daftar agar tidak N+1. Metode: `aggregate`, `forCustomers`, `topPlayers`, `coaches`, `monthly`, `habits`.
- `CustomerController@index`: filter `sort` (name, visits, play_minutes, last_visit), `range` (all, 30, 90, 365 hari), `members` (member aktif saja), plus `topPlayers` (5 besar).
- `CustomerController@show` baru: `GET /customers/{customer}` (`whereNumber`, `can:customer.view`), name `customers.show`.
- `MemberController@index`: tambah data kunjungan per member.

### Frontend

- `customers/Index.vue`: kartu 5 besar "Paling sering main"; kolom Datang, Lama main (+ rata-rata), Coach tersering, Terakhir datang; pilihan urutan, rentang, dan member saja. Nama menjadi tautan ke profil. Kolom lama Booking dan Booking terakhir diganti.
- `customers/Show.vue` (baru): jumlah datang, lama main, terakhir datang, total belanja, grafik datang 12 bulan, hari/jam/lapangan tersering, coach tersering, riwayat booking.
- `members/Index.vue`: kolom kunjungan dan pilihan urutan; nama ke profil bila punya `customer.view`.
- `lib/format.ts`: `formatDuration(menit)` → "12 jam 30 mnt", dengan Vitest.

## Test wajib

- **Investasi:** akses per peran (200/403); izin dicabut dan diberikan; tanpa izin laporan datanya null termasuk partial; rentang bulan inklusif; default sama dengan BEP; filter tidak valid; dashboard tanpa `breakEven`; PDF dengan/tanpa BEP.
- **Pelanggan:** sehari banyak booking = 1; batal/no-show/terhapus/belum mulai tidak dihitung; sesi coach tidak dobel; coach tersering; urutan, rentang, member; profil + izin; `customers/search` tidak tertimpa route `show`; daftar member.
- **Pindahkan** 4 test terakhir di `tests/Feature/Dashboard/BreakEvenTest.php` (yang memakai route `dashboard`) ke `investment.index`.

## Urutan kerja

1. Branch `feature/investment-page-customer-activity` dari `origin/main` terbaru.
2. Bagian A: izin → backend → test → frontend.
3. Bagian B: service → test → controller → frontend.
4. `php artisan wayfinder:generate --with-form`, lalu Pint, PHPStan, Pest, `npm run check:fix`, `npm run types:check`, `npm test`, build.
5. Lokal demo: `php artisan db:seed --class=RolesAndPermissionsSeeder --env=demo`, lalu cek browser 390px dan 1366px.
6. Dokumen: docs/02 (izin), 04 (BR-109 Investasi, BR-110 kunjungan), 05 (modul), 07 (roadmap), 09 (ADR). Cek nomor terakhir karena plan POS memakai F7-01..F7-11.
7. Push branch + PR. **Pengguna yang merge** (docs/16); merge ke `main` otomatis deploy.

Tanpa migrasi database; produksi hanya perlu seeder izin, yang dijalankan saat deploy.

## Catatan lingkungan

- PHP belum di PATH: `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64`.
- `ScheduledBackupTest` gagal lokal bila `mysqldump` tidak ada di PATH. Tambahkan `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin`.
- Server lokal: http://127.0.0.1:8000 (database `el_oasis_demo`, port 8001 dipakai proyek lain).
- Hindari heredoc bash panjang; pernah terpotong. Pakai penulisan file langsung.
