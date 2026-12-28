# 07 — Roadmap & Checklist

Centang `[x]` saat task selesai (kode + test + dokumen diperbarui). Setiap task merujuk modul (M) di [05](05-modules.md) dan aturan (BR) di [04](04-business-rules.md).

## Fase 0 — Fondasi

- [x] **F0-01** Install environment: Laravel Herd/Laragon (PHP 8.3+, Composer, MySQL/MariaDB). Node 24 sudah ada.
- [x] **F0-02** `laravel new` dengan **Vue starter kit**, init Git, `.env` (`APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, MySQL). Catat isi starter kit di [01](01-tech-stack.md).
- [x] **F0-03** Install package backend (permission, activitylog, settings, laravel-data, typescript-transformer, excel, dompdf, backup) & frontend (vue-chartjs, chart.js, @tanstack/vue-table, date-fns, komponen shadcn-vue yang dibutuhkan).
- [x] **F0-04** Larastan, Pint, Pest, ESLint/Prettier; skrip `composer run dev`; isi bagian "Perintah" di CLAUDE.md.
- [x] **F0-05** Matikan registrasi publik; tambah `phone`, `is_active`, `last_login_at` di users; tolak login user nonaktif. _(64 test lolos di MySQL 8.4)_
- [x] **F0-06** Permission seeder (dengan `group` & `label`) + 5 peran sistem (`is_system`) sesuai §02, `Gate::before` owner, shared props `auth.permissions`, `usePermission()`. Semua pengecekan via permission, bukan nama peran (ADR-014). _(64 test lolos di MySQL 8.4)_
- [x] **F0-07** Tema warna prototype (§06), layout sidebar + navigasi berbasis izin, halaman login bergaya prototype. _(disetujui owner 2026-11-11: font Plus Jakarta Sans, logo resmi, menu lengkap)_
- [x] **UI-01** Area utama selalu terang, sidebar mempertahankan gradien gelap (permintaan pengguna 2026-11-11, ADR-028).
- [x] **UI-02** Sidebar menandai halaman aktif secara tepat; Jadwal Lapangan dan Reservasi tidak terpilih bersamaan (diverifikasi di browser lokal).
- [x] **F0-08** Komponen dasar: PageHeader, KpiCard, StatusBadge, MoneyInput, MoneyText, EmptyState, ConfirmDialog, DataTable, toast flash; `lib/format.ts` (BR-80, BR-81) + test unit-nya.
- [x] **F0-09** Semua Enum (§03) + shared `enums` + generate tipe TS.
- [x] **F0-10** Activity log dasar (login/logout) + halaman M13 sederhana. _(64 test lolos di MySQL 8.4)_

## Fase 1 — MVP Operasional

- [x] **F1-01** `ClubSettings` + migration settings default (§00 profil klub).
- [x] **F1-02** Courts, price_slots, holidays, transaction_categories (+ seeder) & halaman Pengaturan tab Operasional/Lapangan/Tarif/Hari Libur/Kategori (M11) + validasi slot tarif.
- [x] **F1-03** `PricingService` (BR-01..06) + unit test.
- [x] **F1-04** `AvailabilityService` + `reservation_slots` unique (BR-10..13) + test konkurensi.
- [x] **F1-05** Customers (M3) + `customers.search` + CustomerCombobox.
- [x] **F1-06** `FinancePostingService` + trait `HasFinancialPostings` (BR-30) + test.
- [x] **F1-07** Reservasi: Create/Update/Cancel/Payment/Refund actions (BR-20..23), posting omset dua mode `full`/`paid` (BR-31) + job resync saat ganti mode (BR-31a), endpoint quote (BR-07).
- [x] **F1-08** Halaman Jadwal (ScheduleGrid + ReservationForm + PriceQuoteBox + ConflictAlert) & Daftar Reservasi (M2). _(smoke test server lolos; menunggu cek visual owner)_
- [x] **F1-09** Keuangan: Pendapatan & Pengeluaran manual (M8, BR-37).
- [x] **F1-10** Dashboard v1: PeriodResolver, KPI, tren, okupansi (BR-50..58).
- [x] **F1-11** Kelola User (M12).
- [x] **F1-11b** Halaman Peran & Izin: buat/duplikat/edit/hapus peran custom, checklist permission per modul, reset peran sistem (M12b, ADR-014).
- [x] **F1-12** Activity log untuk semua mutasi Fase 1.

## Fase 2 — Modul Lengkap

- [x] **F2-01** Coach (M4, BR-45..47) + upload foto.
- [x] **F2-02** Sesi coach + auto-posting (BR-14, BR-32) + reservasi lapangan otomatis (BR-15).
- [x] **F2-03** Role coach: akun terhubung, scope sesi sendiri, tandai selesai.
- [x] **F2-04** Event & Turnamen + posting (M5, BR-33, BR-38).
- [x] **F2-05** Promo & Partner + posting (M6, BR-34).
- [x] **F2-06** Member + membership_periods + perpanjang (M7, BR-35, BR-40..42).
- [x] **F2-07** Karyawan + payroll anti dobel (M9, BR-36).
- [x] **F2-08** Court blocks (blokir lapangan) di jadwal & okupansi.
- [x] **F2-09** Booking berulang mingguan (`recurring_group`), dengan laporan tanggal yang bentrok.
- [x] **F2-10** Check-in / no-show reservasi.

## Fase 3 — Investor & Laporan

- [x] **F3-01** Dashboard lengkap: donut omset & pengeluaran, sumber booking, pendapatan lain, event mendatang, promo aktif (BR-59..61), deferred props, izin `dashboard.view-financials`.
- [x] **F3-02** `BreakEvenService` + BreakEvenPanel (BR-70..75).
- [x] **F3-03** Export Excel multi-sheet (M10) via queue.
- [x] **F3-04** Laporan PDF bulanan investor.
- [x] **F3-05** Backup terjadwal (spatie/laravel-backup) + scheduler.
- [x] **F3-06** Importer data prototype `eloasis:import-legacy` (M14).
- [x] **F3-07** DemoDataSeeder (M15) + test paritas angka dashboard.
- [x] **F3-08** Notifikasi in-app: member akan habis (H-3), booking DP belum lunas di hari main.

## Fase 4 — Pengembangan (opsional, butuh keputusan)

- [ ] **F4-01** Portal booking pelanggan (role `player`, lihat slot kosong, pesan).
- [ ] **F4-02** Payment gateway Midtrans/Xendit (QRIS/VA) + webhook.
- [ ] **F4-03** Notifikasi WhatsApp (konfirmasi, pengingat H-1, member habis).
- [ ] **F4-04** Open match / Americano + split payment.
- [ ] **F4-05** Paket jam & saldo member.
- [ ] **F4-06** POS kiosk & pro shop dengan stok.
- [ ] **F4-07** Pendaftaran event per peserta/tim.
- [ ] **F4-08** Multi cabang (`branch_id`).

## Fase 5 — Deploy (shared hosting Rumahweb, ADR-017)

- [ ] **F5-01** Cek paket Rumahweb: versi PHP (≥ yang dibutuhkan Laravel), ekstensi, akses SSH/Terminal cPanel, Git Version Control, versi MySQL/MariaDB, batas memori. Catat hasil di [01](01-tech-stack.md).
- [ ] **F5-02** Buat database & user MySQL di cPanel, akun email SMTP, root subdomain `team.eloasispadel.com` ke `public_html/team.eloasispadel.com` (source privat `eloasis-team`), SSL (AutoSSL/Let's Encrypt).
- [ ] **F5-03** Pipeline deploy manual GitHub Actions → gerbang kualitas → vendor production + build → artifact/unggah FTPS tanpa menghapus file persisten. Workflow dan [panduan tanpa Terminal](15-manual-deployment.md) sudah disiapkan; migrasi/optimize via cron sementara atau dukungan hosting, belum diverifikasi remote. Mengikuti pilihan pengguna, tidak mensyaratkan deploy.sh/SSH.
- [ ] **F5-04** Cron cPanel tiap menit `php artisan schedule:run` (menjalankan queue & backup); verifikasi job export & resync berjalan.
- [ ] **F5-05** Backup harian + uji restore.
- [ ] **F5-06** Import data riil dari prototype, verifikasi angka bersama owner, buat akun semua user.

Progres 2026-11-12: pengguna sudah membuat subdomain/root, SSL Let's Encrypt, database/user dan folder privat/.env melalui cPanel. PHP 8.4 dipertahankan (ADR-042). CI matrix 8.3/8.4 dan deploy 8.4 disiapkan; belum ada repository GitHub sehingga belum dijalankan. F5-01 masih menunggu ekstensi/CLI/memori/DB version; F5-02 masih menunggu SMTP dan uji konfigurasi nyata. Checkbox tetap terbuka sampai hasil lengkap terbukti.

Progres lanjutan: repository Private sudah di-push; **CI 43176693942 PHP 8.3/8.4 hijau**, masing-masing 428 Pest dan semua gerbang. **Build manual 43176694965 PHP 8.4 sukses**, deploy=false, ZIP 11.768 file diperiksa SHA-256 manifest. Belum ada koneksi FTPS/upload/migrasi hosting. F5-03 masih terbuka sampai prosedur hosting benar-benar terverifikasi; hasil dan tautan lengkap di docs/10.

Progres berikutnya: Terminal/CLI 8.4.27, ekstensi dan memori 256M terkonfirmasi; cron rutin ditunda pengguna. FTPS read-only check 43178893650 hijau. Run 43183732671 sukses upload ZIP privat pertama; belum ekstraksi/aktivasi/migrasi/Owner. CI 43183732603 hijau: 433 Pest per versi 8.3/8.4 dan semua gerbang. Langkah Terminal masih diperlukan sebelum F5-03 selesai.

## Fase 6 — Penyempurnaan operasional yang diminta pengguna

- [x] **F6-01** Jadwal Lapangan: pilihan Lapangan/Tabel dan Hari/Minggu/Bulan (M2, BR-18). Query/rentang/summary server, tabel 25 baris, kalender dan preset booking, permission yang sama; 16 test Pest baru dan smoke browser demo termasuk mobile. Kode selesai; aktivasi pembaruan hosting tetap melalui prosedur deploy.
- [x] **F6-02** Alur kontribusi sesuai pilihan pengguna: branch per task dan PR untuk review/merge pengguna, tanpa direct push main atau auto-merge oleh agent. Aturan disinkronkan pada AGENTS/CLAUDE, panduan docs/16; deployment tetap manual. Perubahan alur ini sendiri diajukan melalui PR.

- [ ] **F6-03** Deploy otomatis setelah merge ke main melalui SSH/SCP tanpa ZIP: workflow/skrip, validasi manifest, maintenance/migrasi/cache dan panduan disiapkan melalui PR. Selesai setelah secrets, koneksi SSH dan aktivasi nyata website terverifikasi. Cron rutin tetap ditunda.

- [x] **F6-04** Jadwal live seperti kalender: timeline harian, jam WIB, garis sekarang, fase/countdown dengan batas 15 menit, follow-up draf WhatsApp manual dengan izin server dan polling aman saat form. Pest BR-19, Vitest interval/countdown dan smoke browser desktop/mobile lulus; tersedia lokal untuk review, belum di-merge/deploy ke produksi.

- [x] **F6-05** Coaching opsional pada setiap booking: harga coach per peserta per sesi, fee per jam, pembayaran lapangan/raket terpisah, snapshot historis, satu booking + satu sesi aktif, bentrok coach, siklus pembatalan dan booking berulang. Migration additive/factory, Action/Service, permission, quote server, Vue, Pest dan smoke demo lokal selesai. Belum di-merge/deploy; branch bergantung F6-04/PR #5.

- [x] **F6-06** Bil cetak/PDF: pilihan gabung atau pisah, data tersimpan dari server, izin reservation.view, tombol dari detail booking. Pembayaran tetap terpisah. Implementasi lokal selesai; tes sistem tidak diulang atas permintaan pengguna, belum diklaim lolos ulang/di-deploy.

- [x] **F6-07** Dialog booking tengah, input jam selesai dan durasi saling menyesuaikan, durasi lebih dari 4 jam sampai jam tutup.

- [x] **F6-08** Inventaris umum: master barang/kategori/satuan/lokasi, tersedia/rusak, stok minimum, pergerakan, audit dan izin server; preview lokal dan validasi selesai.
- [x] **F6-09** Academy seluruh alur prototype dengan tema Team, identitas/sesi bersama, portal/calon, kelas/blokir Team, paket/absensi/makeup/evaluasi/rating/turnamen dan posting pembayaran. Implementasi dan preview lokal selesai; aktivasi produksi menunggu review/konfigurasi subdomain. 124 Pest terkait, statis/build dan browser lokal lulus, bukan deploy produksi.

- [x] **F6-10** Branding Academy bernuansa biru pada sidebar/menu aktif/badge; tulisan ACADEMY lebih besar dari EL OASIS, termasuk header halaman calon. Tema Team tetap. Lint/types/build dan smoke desktop/mobile lulus; lokal saja.

- [x] **F6-11** Ikhtisar menjadi Dashboard; kalender latihan Hari/Minggu/Bulan, warna kelas/kegiatan, lajur sesi beririsan, detail dan izin dari sesi. Scope coach/murid tetap server; preview desktop/mobile lokal lulus.
- [x] **F6-12** Event dan turnamen Team–Academy memakai satu event bersama dalam database yang sama, sinkronisasi atomik, tautan pengaturan kompetisi dan migrasi data lama. 96 Pest terkait/505 assertions, Pint/PHPStan, lint/types/build dan smoke alur lintas portal lulus. Migrasi hanya demo/test; belum push/deploy.

- [x] **F6-13** Aktivasi Academy Rumahweb atas instruksi pengguna: subdomain/SSL, sesi bersama, migrasi dan data awal non-demo, aset kedua portal. PR #8 di-merge; deploy dipulihkan via SSH setelah JSON bawaan terlewat di paket. Perbaikan allowlist dan regression test disiapkan pada fix/academy-release-data; rincian docs/19.

- [x] **F6-14** Rekonstruksi website utama HTML menjadi Laravel/Inertia/Vue dengan desain/aset asli dan Academy publik terintegrasi. Preview lokal, katalog/form bersama, redirect/host/flag serta persiapan salinan tiga document root selesai. Penggantian website lama belum diaktifkan; panduan docs/20.

- [x] **F6-15** Perbaikan karakter rusak pada formulir publik: contoh nomor WhatsApp menjadi teks jelas, pemisah jumlah sesi/pengganti dinormalisasi UTF-8. Lokal saja, tanpa perubahan alur pengajuan.

- [x] **F6-16** Seluruh nominal ditampilkan Rupiah penuh tanpa jt/M pada dashboard/target, ringkasan dan grafik. Formatter ringkas dihapus, kartu responsif disesuaikan. 17 Vitest, lint/types/build dan browser dashboard tahunan desktop/mobile lulus; lokal saja.

- [x] **F6-17** Tombol WhatsApp follow-up calon murid pada Permintaan masuk dan Tanggapi. Draf dari server sesuai nama/paket/harga/sesi, nomor dinormalisasi, hanya academy.manage untuk prospect pending; nomor invalid tanpa tautan. 50 Pest terkait/336 assertions, Pint/PHPStan, lint/types/build dan browser desktop/mobile lulus; lokal saja, tanpa mengirim pesan.

- [x] **F6-18** Setujui calon murid langsung memproses profil dan pendaftaran paket dalam transaksi yang sama, pilihan kelas atau menunggu, pakai profil lama eksplisit agar tidak duplikat. Dialog prefill dan redirect ke Murid, pengajuan terhubung ke profil. 56 Pest terkait/371 assertions, Pint/PHPStan, lint/types/build dan browser pengajuan → proses → Murid lulus; lokal saja.

- [x] **F6-19** Batasi seluruh route /academy internal, promosi lama dan mutasi ke host Academy; host Team ditolak 404 termasuk owner. Pengecualian loopback hanya untuk demo lokal/testing. URL switch/login/landing memakai domain Academy. Form publik memakai /academy-enquiries agar website utama tidak mendapat akses portal. 80 Pest terkait/467 assertions, Pint/PHPStan dan lint/types/build lulus lokal.

F6-19 tindak lanjut: URL tes Academy dibuat eksplisit agar benar pada workflow deploy dengan APP_URL Team; 80 Pest/467 assertions lulus pada konfigurasi yang sama. Kegagalan run 43401732060 terjadi sebelum menghubungi hosting.

- [x] **F6-20** Aktifkan website utama Laravel terbaru di eloasispadel.com/www dari rilis 754d7f6 tervalidasi: backup lengkap/konfigurasi privat, flag/marker, salin aset dan optimize/up. Academy publik kini di website utama, portal tetap subdomain, Team /academy 404. HTTPS/browser desktop/mobile, aset, canonical/indexing dan validasi formulir tanpa membuat pengajuan lulus.

- [x] **F6-21** Hapus 20 file website HTML lama dan folder assets lama dari root publik sesuai permintaan pengguna, setelah verifikasi backup/path/hash aset aktif. Laravel/aset baru/TLS/config tetap utuh; main 200, index lama 404 dan smoke browser produksi lulus. Backup privat dipertahankan.


- [x] **F6-22 revisi review operasional (lokal):** alokasi/blokir event atomik dan sinkron Team/Academy, keuangan event berdasarkan transaksi aktual dengan rekonsiliasi legacy eksplisit, hapus scheduler operasional dan ekspor sinkron, inbox permintaan berfilter/riwayat, konfirmasi kontak wali bersama, batch query dan payload Academy per bagian, satu navigasi Pelanggan & Member serta arahkan sesi coach baru ke booking per peserta/sesi. Migrasi baru hanya demo/test; belum diterapkan ke produksi.

- [x] **F6-23 laporan fitur dan pensiun prototype:** buat laporan-fitur-el-oasis.html mengikuti susunan contoh HRIS, gambar demo tertanam, cetak/PDF dan zoom. Hapus dua HTML prototype dari Git sesuai instruksi pengguna; riwayat Git tetap menyimpan versi sebelumnya, importer JSON tidak terpengaruh.

- [x] **F6-24 halaman Investasi dan aktivitas pelanggan (lokal):** halaman Investasi dengan izin `investment.view`/`investment.view-reports`; BEP & ROI dipindah dari Dashboard; laporan keuangan per bulan/kategori/rincian; PDF bulanan menyembunyikan BEP tanpa izin. Pelanggan dan Member memuat jumlah datang, lama main, coach tersering, peringkat, dan profil pelanggan. Tanpa migrasi. Pest 599, Pint/PHPStan, lint/types/Vitest/build lulus; belum push/PR. Rencana: docs/22.


## F8 — Komunitas

- [x] F8-01 Direktori komunitas, pengurus, anggota, catatan kontak, tindak lanjut, dan izin.
- [x] F8-02 Riwayat main manual, kehadiran, peringkat, tren dan pola aktual.
- [x] Tambahan analisa dari spesifikasi: tujuh kondisi peringatan, promo, pembooking, dan asal kota.
- [x] Direktori Personal dan Komunitas terpadu, dengan grafik dashboard analisa komunitas.
- [x] F8-03 Booking komunitas dan sinkronisasi riwayat.
- [ ] F8-04 Gabungan aktivitas personal dan komunitas.

- [x] **F6-25 pembayaran terlihat jelas di jadwal dan detail reservasi (fase R0 [24](24-revisi-tampilan-plan.md)):** panel pembayaran di atas dialog booking, badge keadaan bayar dan sisa di linimasa/kalender/tabel/daftar (BR-114, ADR-068). Test Pest keadaan bayar; dicek di browser 390 px dan 1366 px pada data demo. Menunggu review PR.
- [x] **F6-26 semua yang bisa diklik berbentuk tombol dan area klik penuh:** tautan bergaris bawah, teks berwarna, dan tombol tanpa bingkai diganti; baris tabel pelanggan, member, reservasi, jadwal, dan riwayat gaji serta kartu linimasa/pemain bisa diklik di seluruh areanya (ADR-069). 28 halaman dicek di browser 390 px dan 1366 px pada data demo. Menunggu review PR.
- [x] **F6-27 tampilan Member & Komunitas (fase R1 [24](24-revisi-tampilan-plan.md)):** nama menu baru, ringkasan berikon, kartu/tabel, kartu komunitas, profil bertab (BR-115, ADR-070). Test Pest ringkasan, keadaan iuran, dan izin; dicek di browser 360, 390, dan 1366 px pada data demo, termasuk akun yang hanya boleh melihat pelanggan. Menunggu review PR.
- [x] **F6-28 tampilan Inventaris (fase R2 [24](24-revisi-tampilan-plan.md)):** ringkasan berikon, panel perlu perhatian, kartu/tabel, ikon kategori, linimasa riwayat, dan dialog catat stok bertombol (BR-116, ADR-071). Test Pest keadaan stok, ringkasan, urutan, dan izin; alur tambah, barang masuk, rusak, tolak berlebih, dan nonaktif dicek di browser pada data demo, 360 sampai 1920 px. Menunggu review PR.
- [x] **F6-29 denah 3 lapangan di Jadwal Lapangan (fase R3 [24](24-revisi-tampilan-plan.md)):** Denah jadi tampilan bawaan dengan pengatur jam, keadaan dan pembayaran per lapangan, garis jadwal sehari, dan kartu di layar sempit (BR-18, ADR-072). Test Pest tampilan bawaan/satu hari/izin dan Vitest keadaan lapangan; dicek di browser 360 sampai 1920 px pada data demo, termasuk sedang main, belum bayar, DP, blokir, pembayaran dari denah, muat ulang 30 detik, dan akun lihat saja. Menunggu review PR.
- [x] **F6-30 tampilan Event & Turnamen (fase R4 [24](24-revisi-tampilan-plan.md)):** grid poster, kalender, daftar, panel rincian bertautan, unggah poster, dan penyaringan data keuangan di server (BR-117, ADR-073; migrasi `poster_path`). Test Pest kalender, izin keuangan, dan poster; alur buat/ganti/hapus poster, tautan, tolak hapus, kalender, dan akun lihat saja dicek di browser 360 sampai 1920 px pada data demo. Menunggu review PR.
- [x] **F6-31 perbaikan dialog konfirmasi:** tombol konfirmasi sebelumnya menutup dialog lebih dulu sehingga hapus dan aksi konfirmasi lain tidak mengirim apa pun; kini aksi berjalan sebelum dialog menutup (PR #24, juga ada di branch ini).
- [x] **F6-32 tampilan Dashboard (fase T1 [26](26-revisi-tampilan-lanjutan-plan.md)):** ringkasan berikon dua kelompok, pemilih periode dengan "Periode ini", grafik dan daftar yang dirapikan, event mendatang bisa dibuka (ADR-074). Test Pest periode berjalan dan Vitest proporsi; dicek di browser 360 sampai 1920 px dengan akun Owner, Kasir, dan Investor pada data demo. Menunggu review PR. Panel "Hari ini" belum dibuat (menunggu persetujuan).
- [x] **F6-33 Daftar Reservasi (fase T2 [26](26-revisi-tampilan-lanjutan-plan.md)):** ringkasan, filter pembayaran, kartu di layar sempit, tabel diringkas, filter tanggal membaca nilai terbaru (BR-118, ADR-075). Test Pest filter/ringkasan/tautan lama; dicek di browser 360 sampai 1920 px pada data demo termasuk akun lihat saja.
- [x] **F6-34 GitHub Actions hanya manual:** merge ke main tidak lagi menjalankan test atau deploy (ADR-076, [17](17-auto-deployment.md)).

- [x] **HRIS H0 uji kelayakan wajah ([25](25-hris-absensi-plan.md) §10):** halaman statis sementara di hris.eloasispadel.com, lulus di iPhone (iOS 18, ±0,1 s/foto) dan Android 10 RAM 2 GB (±1,4 s/foto); wajah sama ≤ 0,35, wajah lain ≥ 0,91. Halaman uji dihapus setelah uji.
- [x] **HRIS H1 akun karyawan dan pengaturan absensi (lokal):** `employees.user_id`, peran Karyawan (`staff`), izin `attendance.*`, halaman Absensi (akun karyawan, pengaturan lokasi/aturan), `AttendanceSettings` (BR-120, ADR-080).
- [x] **HRIS H2 shift dan jadwal mingguan (lokal):** tabel `shifts` dan `shift_assignments`, tab Jadwal shift dan Master shift, salin minggu lalu, shift lewat tengah malam (BR-121).
- [x] **HRIS H3 host HRIS dan daftar wajah (lokal):** host/middleware HRIS, layout HP, beranda karyawan, daftar wajah 3 pose dengan persetujuan, `employee_faces` terenkripsi, tolak wajah karyawan lain, batas percobaan, reset dan foto di admin (BR-122, ADR-081).
- [x] **HRIS H4 absen masuk dan pulang (lokal):** `attendance_punches`, aturan shift (shift malam, jendela, telat, pulang awal, pasangan 18 jam), radius/akurasi, wajah, urutan alasan menunggu + alasan wajib, penanda curiga, halaman absen dan beranda HP; perbaikan redirect pengguna login di halaman tamu (BR-123).
- [x] **HRIS H5 persetujuan dan rekap (lokal):** tab Hari ini, Persetujuan, Rekap bulanan; catat manual/koreksi dengan jejak nilai lama; foto absen berizin; hapus foto absen lama (BR-124).
- [x] **HRIS H6 siap deploy (lokal):** rilis tanpa `public/hris-assets`, salin ke subdomain HRIS di balik marker `hris-enabled`, skrip pemasang aset dengan sha256, langkah aktivasi dan rollback (docs/25 §13, ADR-082).
- [x] **Nama Membership (tahap 1):** atas permintaan pengguna (2026-12-01), semua tulisan "Iuran" di layar, ekspor Excel, pesan, dan keterangan transaksi otomatis diganti "Membership" (tab "Iuran personal" menjadi "Membership"). Hanya tulisan: route, izin, tabel, dan aturan BR-35/40/42/115 tidak berubah. Tahap 2 di bawah.
- [x] **Membership tahap 2, jatah main gratis (BR-125, ADR-083):** `ClubSettings.member_free_plays` (bawaan 4) dan `reservations.member_id`; booking member aktif bisa memakai jatah sehingga sewa lapangan Rp 0, semua jam dan berapa pun lamanya, sisa hangus setiap bulan membership. Kotak pilihan di form booking dengan sisa jatah, pengaturan di tab Operasional. Test Pest jatah habis, batal mengembalikan jatah, perpanjangan, bukan member, booking berulang, ubah booking, quote, dan izin; dicek di browser 1366 dan 360 px pada data demo dengan member uji yang sudah dihapus. Belum ada tampilan sisa jatah di halaman Membership.
- [x] **Hapus akun di Kelola User (BR-129):** permintaan pengguna 2026-12-02. `DeleteUser` menolak akun sendiri, Owner aktif terakhir, dan akun Academy; data buatan akun tetap ada. Test Pest empat skenario.
- [x] **Karyawan & Akun dalam satu halaman (BR-128, ADR-084):** permintaan pengguna 2026-12-02. Halaman Karyawan menampilkan akun login, peran, akses Team/HRIS, dan wajah per orang; buat akun dengan pilihan peran, pakai akun yang ada, ubah, aktif/nonaktif, reset wajah, lepas akun; tambah karyawan sekaligus akun. Tab Akun karyawan di Absensi dihapus (diarahkan). Kelola User bawaan akun non-karyawan dengan kolom Karyawan. Test Pest peran, izin, data tersembunyi, transaksi tambah+akun, filter Kelola User.
- [x] **Kompetitor padel (BR-127):** permintaan pengguna 2026-12-02, menu baru "Kompetitor" berisi data lapangan padel lain (lokasi, lapangan, jam buka, harga, fasilitas, kontak, catatan) dengan ringkasan pembanding tarif El Oasis. Tabel `competitors`, izin `competitor.view`/`competitor.manage` (perlu `RolesAndPermissionsSeeder`, sudah dijalankan saat aktivasi deploy). Test Pest simpan/ubah/hapus, validasi, urutan dan pembanding, izin.
- [x] **Login tetap di host (BR-126):** laporan pengguna 2026-12-02, login akun baru di team.eloasispadel.com malah dibawa ke hris.eloasispadel.com. Penyebab: sesi dipakai bersama subdomain sehingga tujuan dari halaman login HRIS terbawa. `StayOnHostLoginResponse` (login dan 2FA) mengabaikan tujuan di host lain. Test Pest tiga skenario.
- [x] **Kontak komunitas:** atas permintaan pengguna (2026-12-01), jendela "Tambah member → Komunitas" kini berisi Nomor telepon/WhatsApp, Instagram, dan TikTok; profil komunitas menambah kolom `communities.phone` dan tombol WhatsApp. Instagram/TikTok harus berupa @akun atau tautan https agar tombolnya bisa dibuka (isian lama yang tidak diubah tetap diterima). Nomor telepon hanya dikirim untuk `community.manage`/`community.contact`, sama dengan nomor pengurus.
- [ ] **HRIS H7 aktivasi produksi** (menunggu perintah pengguna).
- [x] **Kelola User dirapikan + modul per akun (BR-130, ADR-085):** satu daftar semua akun, centang modul per orang di atas peran; akun Karyawan bisa diberi akses Team tanpa kehilangan absen HRIS.
- [x] **Login dengan username + password default (BR-131, ADR-086):** email opsional, password default diatur Owner, wajib ganti password saat login pertama atau setelah reset.
- [ ] **Academy di HP, akses dari Team, pasang aplikasi, notifikasi** — rencana [27](27-academy-mobile-akses-notifikasi-plan.md) fase A1–A7, jawaban pengguna masuk (§8): A6 cron dibatalkan, urutan A1→A2→A4→A5→A3→A7.
- [x] **Academy A1 (plan 27): akses Academy diatur dari Team → Kelola User** (BR-132, ADR-087): preset peran, tautan akun ke murid, filter akun Academy. Menunggu review PR.
- [x] **Academy A2 (plan 27): Academy di HP untuk murid** (BR-133): menu bawah, Beranda ringkas dari server, agenda per hari, dialog layar penuh. Menunggu review PR.

- [x] **Academy A4 PWA dan panduan pemasangan (lokal, BR-134):** tiga manifest, ikon El Oasis sesuai host, panduan /install, ajakan di HP, service worker dengan halaman luring.

- [x] **Perbaikan Simpan di Kelola User (BR-130):** simpan identitas akun dengan modul terkunci tanpa mengubah izin. Panel menampilkan status simpan dan ringkasan validasi di dekat tombol.

- [x] **Tautan Reclub komunitas:** kolom HTTPS opsional di form tambah dan ubah, serta tombol Reclub di profil bila ada tautan.

- [x] **Ekspor Membership dan penawaran kompetitor:** unduh daftar membership sebagai Excel dan catat beberapa promo serta beberapa coach dengan harga per sesi secara opsional di tiap kompetitor (BR-127, BR-135).

- [x] **F6-35 analitik coach:** panel Analitik Coach di Sesi Coach: total panggilan, jam coaching, customer dan member per coach, peserta; bulan dipilih atau semua waktu. Tanpa migrasi. Dipindahkan dari pekerjaan lokal 24 November 2026 yang belum pernah di-commit.

- [x] **F6-36 audit pagination:** Membership, Event (kartu/daftar), dan tabel Sesi Coach kini berhalaman di server; urutan stabil (id) untuk Reservasi, Jadwal tabel, Inventaris, Kelola User, Main komunitas; `PaginationBar` ramah HP; Log Aktivitas menampilkan isi daftar/objek dan kolom Detail terlipat. Academy (workspace satu halaman) belum berhalaman, menunggu keputusan (BR-137, ADR-091).

- [x] **F6-37 Academy per halaman:** data dimuat per bagian; Kelas, Murid, Evaluasi, Paket murid, dan Laga persahabatan berhalaman di server; profil murid dimuat saat dibuka (BR-138, ADR-092).

- [x] **F6-38 event internal & private:** sifat event di kalender Event Team, data klien, jenis kegiatan baru, dan buat event dari tanggal kalender. Migrasi menambah `visibility`, `client_name`, `client_phone` (BR-139, ADR-093).

- [x] **F6-39 booking trial & follow-up WhatsApp:** tanda Trial di form booking, halaman Follow-up Trial dengan pesan siap kirim/salin, salin semua nomor untuk broadcast, dan template pesan yang bisa diedit. Migrasi menambah `is_trial`, `trial_followed_up_at`, `trial_followed_up_by`; settings `club.trial_follow_up_message` (BR-140, ADR-094).

- [x] **F6-40 harga baru & paket jam member:** tarif Desember 2026 (06–24) dengan promo pre-opening 20% yang bisa dinyalakan/dimatikan, iuran member diganti paket 10/20 jam dibayar di muka (berlaku 1 bulan, semua jam), jam paket dipakai per booking. Migrasi menambah `membership_periods.hours`/`discount_percent`, `reservations.membership_period_id`/`promo_amount`, menghapus `members.monthly_fee`; settings `club.member_packages`, `club.promo_*` (BR-141, BR-142, ADR-095).

- [x] **F6-41 trial gratis:** booking trial (lapangan, raket, coaching) Rp 0 dan tidak masuk Keuangan agar laporan tidak membingungkan. Tanpa migrasi (BR-140, ADR-096).
