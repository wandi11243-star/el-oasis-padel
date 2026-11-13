# 08 — Testing

Framework: **Pest** (Unit + Feature). Database test: MySQL (test konkurensi & unique index); sisanya boleh SQLite in-memory jika lebih cepat. Gunakan factory untuk semua model.

## Unit

F3-08: `tests/Feature/Notifications/OperationalNotificationsTest.php`, 19 test BR-95 (Action sumber + HTTP): audience, tanggal, UUID dedup, sumber/izin dicabut, siklus baru, pemilik/Owner/investor, URL report, total unread/limit, CLI/scheduler. Test memastikan pengingat tidak mengubah ledger.

F3-07: `tests/Feature/Demo/DemoDataTest.php` membekukan KPI Juni: omset 270.505.000, pengeluaran 96.290.000, profit 174.215.000, 423 booking/574 jam, kapasitas 1.530/okupansi 37,5%, 27 sesi; anggota aktif 7 pada clock 16 Juli 2026. Memeriksa kategori tetap secara terpisah, HTTP dashboard, slot/relasi/payroll, isolasi random/waktu/auth, penolakan production/operasi terisi/pengaturan khusus/pengulangan, rollback dan sifat opt-in. Data contoh asli dimuat ke database demo terpisah, bukan DB development.

F3-06: `tests/Feature/Legacy/LegacyImportTest.php` memeriksa transaksi/dry-run/rollback settings/cache, marker impor sekali, lock, data operasional terisi, snapshot/status/payment, posting dan pemetaan kategori, linked/non-linked, referensi/enum/nominal/tanggal invalid, konflik booking/coach/reservasi sesi, permission CLI/aktor aktif, metadata Lunas yang disetujui dan perhitungan uang coach integer besar.

F3-05: `tests/Feature/Backup/ScheduledBackupTest.php` menguji jadwal 02.00 WIB/lock/tanpa cleanup, source/disk privat, ZIP nyata (dump MySQL + uploads), pengecualian berkas lain, kegagalan dump, uploads belum ada, opsi snapshot MySQL dan tidak ada notifikasi keluar. Siapkan `mysqldump` di PATH atau `MYSQL_DUMP_PATH`; semua test tetap dijalankan, tanpa skip. Restore bukan bagian test ini (F5-05).

F3-03: `tests/Feature/Reports/ExcelReportTest.php` menguji BR-90..92 lewat Action/job/HTTP dan membuka XLSX nyata: izin granular serta pencabutan, kepemilikan file termasuk Owner, irisan tanggal, semua mapper sheet, angka uang/nol/teks formula, lebih dari satu chunk (1.001 baris), ringkasan bulanan, status gagal, notifikasi database, dan whitelist riwayat pengguna.

F3-04: `tests/Feature/Reports/MonthlyPdfTest.php` menguji BR-93 dan penggunaan BR-50/52..56/59/70..75: PDF nyata, izin server/granular/dicabut, validasi periode Owner, Februari kabisat, ledger bulan vs BEP global, KPI lewat Action reservasi/blokir/sesi/member, investasi nol, escape HTML, format integer besar/negatif, activity log, tanpa posting/antrean, default bulan UI dan PDF beberapa halaman dengan kategori panjang.

| Test                                                                                           | Aturan              |
| ---------------------------------------------------------------------------------------------- | ------------------- |
| Harga weekday 1 jam slot Pagi = 150.000                                                        | BR-01, BR-03        |
| Harga weekend 1 jam slot Malam = 300.000                                                       | BR-02               |
| Booking Jumat 17:00 2 jam = 180.000 + 250.000                                                  | BR-03 (lintas slot) |
| Tanggal di `holidays` dihitung weekend                                                         | BR-02               |
| Raket 2 × 35.000 ditambahkan; diskon dikurangi; diskon > subtotal ditolak                      | BR-04, BR-05        |
| `formatRupiah`: juta/miliar/negatif tetap nominal penuh, tanpa singkatan atau pembulatan jutaan | BR-80               |
| PeriodResolver: weekly dari Rabu → Senin..Minggu; bucket ≤ 62 hari per hari, tahunan per bulan | BR-50, BR-57        |
| BreakEvenService: belum profitabel, tercapai, ± N bulan, ROI                                   | BR-70..75           |
| Perpanjang member aktif vs expired                                                             | BR-41               |

## Feature

| Test                                                                                                         | Aturan       |
| ------------------------------------------------------------------------------------------------------------ | ------------ |
| Booking melewati jam tutup ditolak                                                                           | BR-10        |
| Booking overlap di lapangan sama ditolak; lapangan berbeda boleh                                             | BR-11        |
| Booking overlap dengan reservasi batal diperbolehkan                                                         | BR-13        |
| Dua penyimpanan bersamaan untuk slot sama → hanya satu sukses (simulasi insert slot duplikat)                | BR-12        |
| Edit booking menghitung ulang harga & memindahkan slot                                                       | BR-06        |
| Buat booking → transaksi `court_rental` & `racket_rental`; batal → transaksi hilang                          | BR-31        |
| Pembayaran DP lalu pelunasan → status berubah ke Lunas                                                       | BR-20..22    |
| Pembayaran 3× bertahap; total melebihi tagihan ditolak                                                       | BR-22        |
| Mode `full`: booking DP 0 → omset = total di tanggal main                                                    | BR-31        |
| Mode `paid`: DP 100rb tgl 1 + pelunasan tgl 5 → 2 transaksi sesuai tanggal bayar, alokasi raket proporsional | BR-31        |
| Ganti mode `full` → `paid` → `full`: total omset kembali sama (resync idempoten)                             | BR-31a       |
| Batal dengan refund penuh → tidak ada omset; batal hangus → income `forfeited_deposit`                       | BR-23, BR-31 |
| Sesi coach Selesai → 2 transaksi; dikembalikan ke Terjadwal → transaksi hilang                               | BR-32        |
| Sesi coach bentrok dengan sesi coach yang sama ditolak                                                       | BR-14        |
| Sesi coach dengan lapangan membuat reservasi; batal sesi → reservasi batal                                   | BR-15        |
| Posting event 2× tidak menggandakan transaksi                                                                | BR-30, BR-33 |
| Payroll periode sama 2× ditolak                                                                              | BR-36        |
| Payroll hanya karyawan aktif; posting kategori salary bertanggal hari ini; snapshot tetap setelah master berubah/dihapus | BR-36 |
| Pelanggaran indeks unik payroll setelah pengecekan awal menjadi error validasi; kegagalan posting membatalkan run dan log | BR-36 |
| Transaksi otomatis tidak bisa diedit/dihapus via menu Keuangan                                               | BR-37        |
| Hapus coach yang punya sesi ditolak                                                                          | BR-46        |
| Dashboard: KPI sesuai data factory untuk periode monthly                                                     | BR-52..56    |
| Komposisi ledger positif urut terbesar, filter rentang, sumber booking non-batal/terhapus, pendapatan selain sewa | BR-59..60 |
| Event mendatang maksimal 5 dan promo aktif maksimal 6; whitelist data tanpa nominal; tidak mengikuti filter periode | BR-61 |
| Detail keuangan deferred hanya untuk yang berizin, termasuk partial langsung dan izin dicabut setelah halaman awal | dashboard.view-financials |
| BEP seluruh ledger, bulan inklusif minimal 1, profit negatif/nol, tercapai/lebih 100%, pembulatan rata-rata, estimasi eksak dan investasi nol | BR-70..75 |
| BEP tetap independen dari filter dan tersedia tanpa data operasional; kasir/izin dicabut tidak dapat mengambil prop deferred/partial | dashboard.view-financials |
| Okupansi memperhitungkan lapangan nonaktif & court block                                                     | BR-55        |
| Blokir menolak overlap booking aktif/blokir lain, menerima waktu bersambung dan booking batal; hapus memulihkan kapasitas | BR-11a, BR-55 |
| Booking berulang 4 minggu dengan 1 konflik → 3 dibuat, 1 dilaporkan; pembayaran hanya pada keberhasilan pertama; maksimal 12 termasuk tanggal awal | BR-16 |
| Batch berulang menghitung tarif libur per tanggal, mengikuti dua mode omset, dan rollback seluruh batch bila validasi non-bentrok atau kegagalan tak terduga | BR-16, BR-31 |
| Hadir/no-show/reset, idempotensi log, penolakan booking batal (termasuk Owner), field hadir wajib, serta slot/pembayaran/posting tetap | BR-17 |
| Jumlah no-show pelanggan mengecualikan hadir, batal, terhapus dan pelanggan lain; kehadiran lama tetap tersimpan sesudah batal | BR-17 |

## Izin

- Investor: semua route non-GET → 403 (loop otomatis dari `Route::getRoutes()`).
- Kasir: `/settings`, `/users`, `/employees`, `/expenses` → 403; boleh buat pendapatan kategori F&B saja.
- Kasir di dashboard: props tidak berisi data keuangan.
- Coach: hanya melihat sesi miliknya; tidak bisa menandai sesi coach lain.
- User nonaktif tidak bisa login.
- Peran custom baru (mis. "Akuntan" dengan `income.view`, `expense.view`, `report.export`) langsung bisa mengakses route terkait dan ditolak di route lain — tanpa ubah kode (ADR-014).
- Peran sistem tidak bisa dihapus; peran yang masih dipakai user tidak bisa dihapus; peran `owner` tidak bisa diedit.
- Grep guard (arch test Pest): tidak ada pemanggilan `hasRole(`/`role ===` di luar `Gate::before` dan seeder.

## Paritas dengan prototype

Dengan `DemoDataSeeder` (seed tetap), simpan snapshot angka dashboard bulan Juni 2026 (omset, pengeluaran, profit, okupansi) dan pastikan stabil antar perubahan kode.

## Kompatibilitas PHP dan CI

F6-01 / BR-18: 16 test ScheduleViews mencakup default hari ini/grid, enam kombinasi view/periode, batas minggu lintas tahun, bulan kabisat/padding, pengecualian batal/soft delete/luar periode, blokir dan lapangan nonaktif pada kapasitas, flag hari libur, pagination server dengan ringkasan tetap, izin lihat saja vs investor dan filter invalid. Fixture reservasi/blokir/batal/hapus memakai Action. Smoke Chrome headless pada DB demo terpisah: login Owner, semua mode, preset tanggal/court dari minggu/bulan, pagination, drill-down harian, viewport 390px dan tidak ada error JS; tidak memutasi booking. Screenshot lokal di dist/browser-check (ignored); Playwright hanya tooling sementara di dist, bukan dependency aplikasi.

- `.github/workflows/tests.yml` menjalankan job terpisah PHP **8.3 dan 8.4** pada push main, pull request, atau Run workflow. Tiap job memiliki service MySQL 8.4 sendiri, mysql-client untuk test backup, serta konfigurasi DB test eksplisit. Tidak memakai SQLite atau database hosting.
- Kedua versi wajib melewati Composer install dari lock + `check-platform-reqs`, Pint, PHPStan level 7, Pest, format/lint, type-check, Vitest dan build. `fail-fast: false` mempertahankan hasil kedua versi bila salah satunya gagal.
- Deploy manual membangun dan menguji pada PHP **8.4**, sesuai pilihan runtime hosting; pemeriksaan platform vendor production tetap wajib sebelum ZIP. Tidak mengubah batas minimum proyek `^8.3`, tidak menjalankan composer update, dan tidak mematikan test.
- Baseline lokal terakhir PHP 8.3.36: 428 Pest/2.487 assertions, PHPStan nol, Pint dan frontend bersih, 9 Vitest/build sukses. Ini **bukan** bukti kelulusan PHP 8.4.
- Percobaan runtime Windows PHP 8.4.27-1 resmi pada 2026-11-12: ZIP diunduh dari metadata PHP Windows resmi dengan verifikasi SHA-256, diekstrak hanya ke dist/php84 (ignored). Windows Code Integrity menolak php8.dll (event 3077/3033); PHP belum dapat mulai sehingga test 8.4 belum dijalankan lokal. Tidak mengubah kebijakan keamanan atau instalasi Laragon; hasil kompatibilitas 8.4 menunggu GitHub CI setelah repo dibuat/push.
- CI GitHub pertama sudah berjalan setelah repo diubah Private dan commit awal di-push. Pada run 43175904977, **masing-masing PHP 8.3 dan 8.4 lulus 428 Pest/2.487 assertions serta PHPStan**, tetapi status run gagal pada startup Vitest. Penyebabnya konfigurasi test memakai plugin HMR Laravel yang menolak CI; bukan kegagalan test bisnis.
- `npm test` kini memakai `vitest.config.ts` tersendiri: transform Vue dan alias @, tanpa plugin Laravel/Inertia/Wayfinder yang dipakai build/development. Tidak menambah LARAVEL_BYPASS_ENV_CHECK, tidak mematikan test, dan tidak mengubah konfigurasi build. Reproduksi lokal `CI=true npm test`: sebelumnya startup error, setelah perbaikan 9 test lulus. CI juga generate Wayfinder sebelum type-check pada fresh clone. Periksa hasil run terbaru untuk kelulusan keseluruhan.
- Hasil akhir [CI 43176693942](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43176693942), commit 18f3172: **PHP 8.3 dan 8.4 keduanya success**, masing-masing 428 Pest/2.487 assertions, PHPStan nol, Pint/lint/types bersih, 9 Vitest dan build lulus. [Build manual PHP 8.4](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43176694965) juga success dengan deploy=false; vendor production lolos platform check dan ZIP/artifact terverifikasi. Ini memverifikasi runtime CI, bukan ekstensi/konfigurasi hosting sebenarnya.

## F6-04 — Jadwal live (BR-19)

ScheduleLiveTest memeriksa batas 15 menit/WIB, snapshot historis vs waktu server, pembatalan/soft delete, no ledger/status/attendance mutation, normalisasi nomor dan URL encoding, serta HTTP permission view/update berikut pencabutannya pada grid/tabel. Vitest memilih interval server pada batas inklusif/eksklusif dan countdown tanpa negatif. Smoke Chrome demo mencakup enam mode, WIB pada browser Los Angeles, detik berjalan, garis sekarang, fase segera mulai/selesai/selesai, tautan draf/manual, form dan lebar 390px tanpa overflow body/error JS. Untuk fase near-boundary, snapshot clock hanya disimulasikan pada respons browser; tidak memundurkan clock server, mengubah booking demo atau mengirim WhatsApp.

## F6-05 — Coaching booking

BookingCoachingTest memeriksa harga peserta/sesi versus durasi, fee per jam, snapshot saat master/count/durasi/coach berubah, null/inaktif/count invalid/overflow, rollback penuh konflik, sesi bersambung, satu reservasi, posting idempoten via FinancePostingService, pembatalan/hapus dari dua arah, model stale tidak menghidupkan sesi batal, guard Owner, harga server anti-tampering, izin HTTP create/update/quote, diskon/raket terpisah, bentrok pada booking berulang dan pembayaran pertama berhasil, serta kompatibilitas sesi per jam lama. Seluruh test coaching lama tetap dipertahankan. Smoke Chrome demo mengatur dua tarif contoh (150.000/200.000) tanpa menimpa nilai yang sudah terisi, mencoba dua coach/tiga peserta/satu-dua jam, menyimpan satu booking, memeriksa satu sesi tertaut dan pembayaran court-only, edit, proteksi geometry, dan mobile. Hanya DB demo lokal yang diubah; tidak mengirim WhatsApp atau menyentuh produksi.

## Inventaris / Academy

Pest: InventoryTest (saldo, kondisi, rollback, tanggal, permission, filter, tanpa ledger); AcademyTest (batch/konflik/cancel, kuota/kelas/makeup, snapshot/posting, consent/promotion, scope portal/coach, publik tanpa akun, tanggal WIB, cookie Secure lintas host, nonaktif, Americano/Mexicano/tim). Uji relevan regresi: ReservationHttpTest, CourtBlocks, Coaching, Auth dan Authorization. Browser lokal: sepuluh menu staf, tujuh menu murid, dialog, inventaris, formulir calon, desktop/mobile. Seluruh suite sistem/Vitest tidak diulang mengikuti batasan sebelumnya; hasil task lama tidak dianggap validasi baru. Uji browser lintas nama subdomain lokal belum dilakukan karena helper ditolak pemeriksaan otomatis; HTTP secure-session diuji terpisah dan hosting tetap perlu smoke setelah DNS/SSL.

## Website publik (BR-103)

PublicWebsiteTest mencakup preview tanpa data privat, host/flag dan redirect, portal tetap berizin, katalog aktif, pengajuan pending tanpa akun/ledger dan penolakan program nonaktif. Regresi Academy/deployment ikut diuji. Browser memeriksa isi/aset, Academy terintegrasi, menu mobile, 1440/1024/768/390 dan JS error. Tidak menguji akun nyata atau menulis produksi.
