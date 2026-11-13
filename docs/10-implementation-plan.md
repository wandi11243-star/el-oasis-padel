# 10 — Implementation Plan & Serah Terima (Handoff)

> **Status terbaru:** F6-22 sudah produksi melalui merge PR #14 (71f3d1a), deployment 43417753741 sukses. Migrasi, ketiga build publik, layanan dashboard/inbox dan smoke browser publik lulus; total transaksi, jumlah murid dan permintaan lama tetap sama. Scheduler kosong sesuai pilihan pengguna. Backup database privat sebelum deployment tersedia.

> **F6-23:** laporan HTML mandiri laporan-fitur-el-oasis.html dibuat mengikuti contoh HRIS dengan gambar demo lokal; dua file prototype dihapus dari Git sesuai instruksi terbaru pengguna. Laporan dan penghapusan diajukan melalui branch docs/feature-report-and-retire-prototypes.

> **F6-22 lokal selesai:** revisi review operasional, tarif coach per peserta per sesi. 568 Pest / 3.603 assertions, 17 Vitest, Pint/PHPStan/lint/types/build lulus. Browser inbox/filter, alokasi event, keuangan aktual dan mobile lulus. Detail perubahan dan batas migrasi produksi di bagian F6-22 paling bawah.

> **F6-21 pembersihan legacy selesai:** pengguna meminta website lama dihapus. Setelah backup/path/hash terverifikasi, index.html, dua gambar sheet dan 17 aset legacy di folder assets lama dihapus dari document root utama; folder kosong juga dihapus. Aset aktif website/assets identik dan tetap utuh. Main HTTP 200, index lama 404; browser main/www/Academy/mobile/form lulus. Backup privat dan log daftar penghapusan dipertahankan, detail docs/20. Tidak mengubah aplikasi, database, konfigurasi PHP/TLS atau rilis aktif.

> **F6-20 website utama produksi aktif:** pengguna meminta eloasispadel.com diperbarui. Rilis aktif 754d7f6 dari deploy sukses 43403059939 diverifikasi manifest, backup penuh website lama/env privat dibuat, PUBLIC_WEBSITE_ENABLED=true dan marker public-website-enabled diaktifkan. Salinan public rilis yang sama dipasang ke domain utama, optimize/up sukses; tidak mengubah APP_KEY/database/akun atau mengulang migrasi/seed. Main/www 200; promosi Academy menuju /#academy pada main; portal Academy root menuju login; Team /academy tetap 404. Browser desktop/mobile/www, gambar, canonical/indexing dan POST kosong ber-CSRF valid menghasilkan 422 tanpa pengajuan, semua lulus. Backup/rollback dan bukti docs/20. Rilis berikut memperbarui ketiga document root.

> **F6-19:** branch fix/academy-domain-access dari main cffbe85. /academy GET/mutasi serta promosi lama ditolak pada Team dengan middleware hostname server; owner tidak dikecualikan. Loopback hanya local/testing/demo. Switch/login/landing memakai domain Academy; website inquiry pindah ke academy-enquiries, tetap CSRF/throttle/Action yang sama. 80 Pest terkait/467 assertions, Pint/PHPStan, lint/types/build lulus lokal. PR/deploy lanjutan mengikuti alur commit/merge yang diminta pengguna sebelumnya.

> **F6-18 lokal:** branch feature/academy-prospect-enrollment. Menyetujui prospect sekarang langsung membuat/menghubungkan profil aktif dan mendaftarkan paket, lalu redirect ke Murid. Dialog prefill identitas/paket, program/tanggal/kelas opsional; tanpa kelas enrollment waiting. Nomor existing dipilih eksplisit, tidak menimpa profil; request student_id tertaut, replay/kuota/program dijaga atomik. Akun/pembayaran/consent tidak otomatis. 56 Pest terkait/371 assertions, Pint/PHPStan, lint/types/build dan smoke browser pengajuan publik → proses → satu profil di Murid, desktop/mobile lulus. Demo memiliki Contoh Proses Murid Lokal dengan paket menunggu; bukan data produksi. Belum push/deploy, sesuai pilihan mencoba lokal.

> **F6-17 lokal:** branch feature/academy-whatsapp-followup (mencakup rekonstruksi website, perbaikan teks dan Rupiah penuh sebelumnya). Dashboard Permintaan masuk dan dialog Tanggapi menampilkan WhatsApp untuk calon prospect pending kepada academy.manage. Service membuat draf personal nama/paket/harga lengkap/sesi, normalisasi nomor, fallback nomor invalid/paket hilang. Tidak membuka/mengirim WA atau mengubah status saat render. 50 Pest terkait/336 assertions, Pint/PHPStan, lint/types/build dan smoke browser desktop/mobile lulus. Semua perubahan lanjutan masih lokal sesuai pilihan pengguna.

> **F6-14 rekonstruksi lokal:** branch feature/public-website-laravel (berdasar fix/academy-release-data, memuat perbaikan paket JSON PR #9). Pengguna meminta halaman publik Academy digabung ke eloasispadel.com dan situs HTML lama dibuat ulang dengan Laravel, lalu diganti setelah versi baru siap. Pilihan desain: semirip mungkin dengan website sekarang. Markup/gambar/font/warna/isi asli dipindah ke website/Home.vue dan public/website/assets; Academy menjadi bagian utama dengan katalog/Action pengajuan yang sama. Preview http://127.0.0.1:8001/website-preview, noindex. Flag PUBLIC_WEBSITE_ENABLED=false dan marker public-website-enabled belum dibuat di produksi, sehingga situs lama/portal produksi tetap seperti sebelumnya. 50 Pest terkait/307 assertions, 18 Vitest, Pint/PHPStan, lint/types/build dan browser desktop/tablet/mobile lulus; bash -n skrip aktivasi lulus tanpa menjalankannya. Tidak mengklaim full suite/CI baru; belum push/deploy versi website ini. Panduan penggantian/backup/rollback docs/20.

> **Academy produksi aktif setelah merge yang diizinkan pengguna:** PR #8 → main 431cb5c. Subdomain academy.eloasispadel.com dan SSL valid, root → /academy/start, Team /login 200. Keduanya berbagi source/database/sesi parent Secure. Run 43390640219 gagal setelah migrasi sukses karena JSON bawaan Academy terlewat dari release; file exact rilis ditambahkan lewat SSH, seed non-demo/optimize/up sukses, active-release dicatat. Workflow historis tetap merah meskipun pemulihan sukses. Backup SQL privat sebelum migrasi tersedia. Branch fix/academy-release-data memperbaiki allowlist tepat satu JSON dengan regression test; 10 test deployment/30 assertions, Pint/PHPStan hijau. Lihat docs/19. Jangan menganggap browser login lintas domain akun nyata telah diuji; tidak memakai kredensial demo di produksi.

> **F6-11/F6-12 lokal selesai:** branch `feature/academy-calendar-shared-events`. Ikhtisar menjadi Dashboard; kalender latihan Hari/Minggu/Bulan WIB dengan warna kelas/kategori, detail sesi, lajur beririsan dan scope coach/murid. Event & Turnamen menggunakan satu `club_events` di Team–Academy; konfigurasi kompetisi ditautkan unik, perubahan tersinkron atomik dan tanpa ledger otomatis. Database tetap satu koneksi default: `el_oasis_demo` untuk kedua portal lokal, bukan database Academy terpisah. Migration `2026_11_17_000000` hanya diterapkan demo/test; produksi belum disentuh.
>
> **Validasi:** 96 Pest terkait / 505 assertions (Academy, Events, CourtBlocks, Coaching, ReservationHttp), Pint, PHPStan level 7 nol, lint/types/build lulus. Chrome menguji Dashboard, kalender Hari/Minggu/Bulan, detail, mobile tanpa overflow/JS error dan alur buat event Academy → ubah Team → atur kompetisi pada event yang sama. Tidak mengklaim seluruh Pest/Vitest sistem diuji ulang. Demo memuat `Contoh kalender bersama - Revisi` tanpa posting keuangan. Server tetap `http://127.0.0.1:8001`, kalender `/academy?section=schedule`; pengguna memilih lokal dahulu sehingga belum push/PR/CI/deploy.

> **F6-10 lokal:** branch fix/academy-blue-branding, sidebar Academy biru navy dengan menu/badge biru, label ACADEMY 21px dan EL OASIS 12px; header halaman calon mengikuti hierarki yang sama. Team tetap hijau. Lint/types/build lulus; Chrome desktop/mobile membuktikan biru pada sidebar portal, ukuran label, tema Team tetap, tanpa JS error. Tidak mengulang Pest/Vitest karena perubahan visual saja. Tetap lokal tanpa push/PR/deploy sesuai pilihan pengguna.

> **F6-08/F6-09 preview lokal selesai (13 November 2026):** inventaris general dan seluruh alur Academy dari `el-oasis-academy.html`, tema Team, satu identitas/sesi, portal murid dan calon publik. Pengguna memilih seluruh fitur, sekali login, dan kelas otomatis memblokir Team (90 menit memakai blok 2 jam). Branch `feature/inventory-academy` bergantung revisi booking `70c66ef` serta rangkaian branch bil/coaching/jadwal sebelumnya. Pilihan terbaru pengguna: "Coba lokal dulu". Jangan push, membuat PR, memicu CI, merge atau deploy sebelum pengguna meminta melanjutkan. Server demo tetap berjalan untuk review lokal.
>
> **Validasi F6-08/09:** 124 Pest terkait / 546 assertions (Inventory, Academy, ReservationHttp, CourtBlocks, Coaching, Auth, Authorization) lulus; termasuk dua test booking panjang F6-07 yang kini ikut dijalankan. Pint bersih, PHPStan level 7 nol, format/lint/types/build sukses. Bukan klaim seluruh suite sistem/Vitest dijalankan ulang. Chrome: sepuluh menu staf, tujuh portal murid, dialog create/edit, pengajuan calon, stok masuk/rusak, desktop/mobile tanpa JS error. Cookie Secure domain induk, pemakaian sesi pada host lain, dan nonaktif diuji lewat HTTP test. Peluncuran helper untuk smoke browser dua subdomain lokal ditolak pemeriksaan otomatis (`blocked by policy`), sehingga bukti browser lintas subdomain aktual tetap menunggu setup hosting/SSL.
>
> **Lokal:** server `http://127.0.0.1:8001` memakai `--env=demo --no-reload`; `/inventory`, `/academy`, `/academy/start`. Migrasi/seed hanya `el_oasis_demo` dan test, bukan DB utama/produksi. `--no-reload` diperlukan agar proses anak tidak memuat `.env` utama (APP_ENV dalam .env.demo lama bernilai local). Owner `owner@eloasis.test`, murid `student@eloasis.test`, coach `academy-coach@eloasis.test`, semua password demo `password`. 8 murid, 2 kelas/32 sesi, 16 evaluasi, Americano/6 laga, 4 barang awal; smoke menambah satu barang contoh dan inquiry contoh, tanpa pembayaran/pesan riil. Default produksi tidak memuat akun/contoh. Lihat [18](18-inventory-academy.md) dan [19](19-academy-hosting.md); DNS/SSL/folder Academy dan cookie produksi belum diaktifkan. Deploy script hanya menyalin aset Academy bila marker privat `storage/app/academy-enabled` sudah disiapkan operator setelah setup; cron tetap ditunda.

> **F6-05 preview lokal:** coaching opsional di booking (BR-17/ADR-050), tarif menurut coach × peserta per sesi tanpa pengali durasi, fee per jam, pembayaran court/raket terpisah. Migration 2026_11_15_000000 diterapkan hanya pada el_oasis_demo; null tarif baru tidak diisi dari tarif per jam. SaveBooking atomik, sesi lama tetap hourly, snapshot/lock/permission/posting dan siklus batal teruji. Baseline 460 Pest; terbaru 484 Pest/3070 assertions, PHPStan level 7 = 0, 18 Vitest dan lint/types/build bersih. Demo 13 November 2026 memiliki booking Contoh Coaching Lokal (RSV-20261113-0662), 3 peserta, 2 jam, Coach Dimas Rp150.000 per peserta/sesi, coaching Rp450.000 ditambah court Rp360.000; pembayaran court Rp360.000. Coach Miguel contoh Rp200.000 per peserta/sesi. Tidak ada pengiriman pesan/ubah produksi. Feature branch booking-coaching bergantung pada live-court-schedule/PR #5; jangan merge/deploy sebelum review lokal pengguna.

> **F6-04 preview lokal:** jadwal timeline harian, jam/garis WIB, fase 15 menit dan draf WhatsApp manual (BR-19/ADR-049). Service server menghasilkan interval/tautan, polling 30 detik dijeda saat form. Kode belum di-merge/deploy: pengguna ingin mencoba lokal terlebih dahulu. Baseline 450 Pest/2848 assertions; setelah perubahan 460 Pest/2930 assertions, 18 Vitest, PHPStan level 7 = 0 dan lint/types/build bersih; smoke enam mode serta jam/status/WA/mobile lulus. Demo tetap http://127.0.0.1:8001, data contoh Juni 2026.

> Pilihan deploy terbaru: pengguna meminta PR, merge, lalu website otomatis berubah tanpa ZIP. F6-03 memakai workflow deploy-team-auto.yml dan SSH/SCP; lihat [docs/17](17-auto-deployment.md). Public key Authorized; fingerprint dicocokkan dengan Terminal cPanel, SSH/SFTP lokal berhasil (PHP 8.4.27, cp dan flock tersedia). Lima secrets SSH dipasang; pemeriksaan SSH/SFTP/runtime/folder dari GitHub runner lulus (43238902794) tanpa mutasi. PR #2 sudah di-merge, deploy pertama 43240205598 dibatalkan pada transfer staging SCP karena terlalu lambat; belum aktivasi. Perbaikan memakai streaming tar langsung lewat SSH (tanpa file arsip), diuji biner/checksum pada staging terpisah. Menunggu PR perbaikan dan deploy ulang. rsync tidak tersedia, tidak diperlukan. Jangan menganggap otomatisasi siap sebelum uji nyata lulus. Cron rutin tetap ditunda.

> Dokumen ini untuk **agent AI / developer yang melanjutkan proyek**. Baca ini dulu, lalu dokumen 00–09 sesuai kebutuhan.
> Status lanjutan **2026-11-12**: Fase 0 ✅, Fase 1 ✅, Fase 2 ✅, Fase 3 ✅. Berikutnya persiapan deploy Fase 5; Fase 4 opsional dan membutuhkan keputusan tersendiri.
> Kualitas lokal setelah F6-01 **2026-11-12**: **449 Pest (2.843 assertions)**, Pint bersih, PHPStan level 7 = 0 error, lint/format/type-check bersih, 9 Vitest dan build sukses. Baseline sebelum fitur 433 Pest (2.493 assertions), sudah hijau pada PHP 8.3/8.4 di CI. Test backup memerlukan binary mysqldump di PATH atau MYSQL_DUMP_PATH.

---

## 1. Ringkasan proyek

Aplikasi web manajemen klub padel **El Oasis** (Laravel 13 + Inertia 3 + Vue 3 + shadcn-vue + Tailwind 4), dibangun ulang dari prototype `El Oasis Padel - Sistem Monitoring.html` (acuan historis; dua file HTML prototype dihapus dari repository sesuai permintaan pengguna 13 November 2026, versi lama tetap tersedia melalui riwayat Git). Produksi: shared hosting Rumahweb (cPanel). Bahasa UI Indonesia, kode Inggris.

Sumber kebenaran:

| Butuh | Buka |
|---|---|
| Aturan wajib coding | [CLAUDE.md](../CLAUDE.md) / [AGENTS.md](../AGENTS.md) (isi sama) |
| Rumus & aturan bisnis (ID `BR-xx`) | [04-business-rules.md](04-business-rules.md) |
| Skema tabel & enum | [03-database.md](03-database.md) |
| Halaman/route per modul (ID `Mx`) | [05-modules.md](05-modules.md) |
| Peran & permission | [02-roles-permissions.md](02-roles-permissions.md) + kode `app/Authorization/Permissions.php` |
| Checklist task (ID `Fx-yy`) | [07-roadmap.md](07-roadmap.md) |
| Keputusan arsitektur (ADR) | [09-decisions.md](09-decisions.md) |

---

## 2. Menjalankan proyek (Windows + Laragon)

```powershell
# PATH (Laragon belum ditambahkan ke PATH sistem):
$env:Path = "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64;C:\laragon\bin\composer;C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin;" + $env:Path

# Laragon → Start All (MySQL 8.4, root tanpa password). DB: el_oasis (dev), el_oasis_test (test).
composer install; npm install
php artisan migrate --seed          # peran/izin, kategori, 3 lapangan, 4 slot tarif, akun demo
php artisan serve                   # http://127.0.0.1:8000  (atau: composer run dev)
npm run build                       # atau npm run dev
```

Akun demo (non-production): `owner@ / manager@ / cashier@ / investor@ / coach@eloasis.test`, password `password`. `coach@` terhubung ke profil "Coach Rafa".

**Gerbang kualitas — wajib hijau sebelum task dianggap selesai:**

```bash
php artisan test                                   # Pest, DB MySQL el_oasis_test
vendor/bin/pint --parallel                         # format PHP
vendor/bin/phpstan analyse --memory-limit=1G       # level 7, JANGAN pakai @phpstan-ignore / baseline
npm run check:fix && npm run types:check && npm test && npm run build
```

Catatan environment yang sudah terbukti bikin error:
- Plugin Vite Wayfinder menjalankan `php artisan` → **`php` harus ada di PATH** saat `npm run build/dev/test`.
- Setelah menambah/ubah **route** → `php artisan wayfinder:generate --with-form` (otomatis saat `vp dev`).
- Setelah menambah/ubah **enum atau DTO `app/Data`** → `php artisan typescript:transform` (output `resources/js/generated/generated.d.ts`).
- Menambah komponen shadcn-vue: `npx shadcn-vue@latest add <nama> -y` lalu **ganti `from "cn"` → `from "@/lib/utils"`** di file baru (bug generator). Jangan `-o` tanpa backup (menimpa `button`).
- `@tanstack/vue-table` harus **v8** (v9 API berbeda).
- Test PHP memakai `$this->withoutVite()` (di `tests/TestCase.php`) — tidak perlu build untuk test.

---

## 3. Arsitektur & pola yang WAJIB diikuti

### 3.1 Alur request
`routes/web.php` (middleware `can:<permission>`) → Controller tipis (validasi via FormRequest / `$request->validate` + konversi tipe eksplisit `$request->integer()` dll., karena `strict_types`) → **Action** (`app/Actions/<Modul>/…`) di dalam `DB::transaction` → `Inertia::flash('toast', ['type'=>'success','message'=>'…'])` + `back()`.

Contoh paling lengkap untuk ditiru:
- Action & aturan bisnis: `app/Actions/Reservations/*`, `app/Actions/Coaching/SaveCoachSession.php`
- Controller CRUD sederhana: `app/Http/Controllers/Events/ClubEventController.php`
- Controller dengan scope per user: `app/Http/Controllers/Coaching/CoachSessionController.php`
- Policy (bila aturan izin lebih dari 1 permission): `app/Policies/TransactionPolicy.php`

### 3.2 Izin (ADR-014)
- Cek **permission**, JANGAN nama peran. Satu-satunya pengecualian `User::isOwner()` di `Gate::before` (Owner lolos semua Gate).
- Karena Owner lolos semua Gate, **aturan bisnis yang berlaku untuk semua orang harus divalidasi di Action/controller**, bukan hanya di Policy (contoh: BR-37 di `TransactionController::ensureManual`).
- Permission baru: tambah di `app/Authorization/Permissions.php` (CATALOG + `defaultsFor()`), update tabel di docs/02, jalankan `php artisan db:seed --class=RolesAndPermissionsSeeder`. Ada arch test yang gagal bila kode memanggil `hasRole(`.

### 3.3 Uang & buku besar (ADR-002, ADR-003, ADR-021)
- Uang = integer Rupiah. Tidak ada float/decimal.
- Semua uang masuk/keluar = tabel `transactions`. Transaksi otomatis ditulis **hanya** lewat `App\Services\Finance\FinancePostingService::sync($source, list<PostingEntry>)` (idempoten: hapus semua milik source → tulis ulang).
- Model sumber posting: `implements App\Contracts\PostsToLedger` + `use App\Models\Concerns\HasFinancialPostings` + method `financialSourceLabel()`.
- Kategori sistem dirujuk lewat konstanta slug di `App\Models\TransactionCategory` (`::idFor($slug)`); seed di `database/seeders/ClubDefaultsSeeder.php`.

### 3.4 Morph map (ADR-020)
`AppServiceProvider` memakai `Relation::enforceMorphMap`. **Setiap model baru** yang punya `LogsActivity`, diposting ke keuangan, atau punya `payments` WAJIB didaftarkan (mis. `'member' => Member::class`). Tanpa ini aplikasi error saat runtime.

### 3.5 Activity log
- Model master: trait `LogsActivity` + `getActivitylogOptions()` (lihat `Coach`, `ClubEvent`).
- Aksi bisnis penting: log eksplisit bermakna di Action (`activity('modul')->performedOn()->causedBy()->event()->log('…')`), lihat ADR-019.

### 3.6 Frontend
- Halaman: `resources/js/pages/<modul>/Index.vue`, `<script setup lang="ts">`, tipe enum dari `App.Enums.*` (generated).
- Komponen domain siap pakai di `resources/js/components/app/`: `PageHeader, KpiCard, StatusBadge (enumKey+value), MoneyInput (integer), MoneyText, EmptyState, ConfirmDialog, DataTable (TanStack v8, kolom kanan: meta.align='right'), PaginationBar, CustomerCombobox`.
- Composable: `usePermission().can()` (hanya kosmetik), `useEnums().options/label`, `useSettingsHours`, `usePriceQuote`.
- Format: `resources/js/lib/format.ts` (`formatRupiah`, `formatRupiahShort`, `formatDate`, `formatHour`, `MONTHS_ID`).
- Route di TS: Wayfinder, mis. `import { index, store } from '@/routes/events'`. Upload file + PUT: `form.transform(d => ({...d, _method:'put'})).post(url, {forceFormData:true})`.
- Menu sidebar: `resources/js/lib/navigation.ts`. Modul belum jadi diberi `soon: 'Fase N'` & `href: '#'` → ganti dengan route & hapus `soon` saat selesai.
- Pola halaman CRUD + dialog + posting untuk ditiru: `resources/js/pages/events/Index.vue`.
- Tema & warna: token di `resources/css/app.css` (`bg-brand-gradient`, `text-success-strong`, dll.). Jangan ubah `components/ui/*` kecuali tema/bug.

### 3.7 Test
- Pest di `tests/Feature/<Modul>/…`. `TestCase` otomatis seed `EssentialDataSeeder` (peran, izin, kategori, 3 lapangan, 4 slot tarif).
- Factory user per peran: `User::factory()->withRole('cashier')->create()`.
- Test aturan bisnis lewat **Action** (bukan factory) agar slot/posting terbentuk; test izin lewat HTTP.
- Tanggal acuan test: `2026-11-11` = Rabu (weekday), `2026-11-14` = Sabtu.
- Jangan beri nama helper test yang bentrok dengan helper global Laravel (`session()`, `route()`, dll.).

---

## 4. Status modul

| Modul | Status | Lokasi utama |
|---|---|---|
| Auth, peran & izin, log aktivitas, tema, error page | ✅ | `app/Authorization`, `app/Http/Middleware`, `pages/ErrorPage.vue` |
| M11 Pengaturan (operasional, lapangan, tarif, libur, kategori, investasi) | ✅ | `Http/Controllers/Settings/*`, `pages/club-settings` |
| M2 Reservasi (jadwal, daftar, quote, bayar bertahap, batal/refund/hangus, 2 mode omset) | ✅ | `Actions/Reservations`, `pages/reservations` |
| M3 Pelanggan | ✅ (tanpa halaman detail riwayat) | `CustomerController`, `pages/customers` |
| M8 Pendapatan/Pengeluaran manual | ✅ | `Finance/TransactionController`, `pages/finance` |
| M1 Dashboard (7 KPI, tren, okupansi, kategori, sumber, aktivitas, BEP/ROI) | ✅ F3-02 | `Services/Dashboard/*`, `pages/Dashboard.vue` |
| M12 Kelola User, M12b Peran & Izin | ✅ | `UserController`, `RoleController` |
| M4 Coach & Sesi Coach (+ reservasi otomatis, scope akun coach) | ✅ | `Actions/Coaching`, `pages/coaches`, `pages/coach-sessions` |
| M5 Event, M6 Promo & Partner | ✅ | `Http/Controllers/Events/*` |
| M7 Member | ✅ F2-06 | `Actions/Members`, `Services/Members`, `pages/members` |
| M9 Karyawan & Payroll | ✅ F2-07 | `Actions/Employees`, `Actions/Payroll`, `Services/Payroll`, `pages/employees` |
| Blokir lapangan | ✅ F2-08 | `Actions/CourtBlocks`, `Services/Dashboard/CourtCapacityService`, `CourtsTab`, `ScheduleGrid` |
| Booking berulang mingguan | ✅ F2-09 | `Actions/Reservations/CreateRecurringReservations`, `ReservationFormSheet`, `RecurringReservationResultDialog` |
| Check-in/no-show | ✅ F2-10 | `Actions/Reservations/SetAttendance`, `AttendanceControl`, `CustomerMetricsService` |
| M10 Laporan Excel & PDF bulanan | ✅ F3-04 | `Exports`, `Actions/Reports`, `Services/Reports`, `Jobs/BuildExcelReport`, `pages/reports`, `views/reports` |
| Backup harian DB + uploads | ✅ F3-05 | `config/backup.php`, `routes/console.php`, `docs/11-backup-operations.md` |
| Importer prototype JSON | ✅ F3-06 | `Actions/Legacy`, `Services/Legacy`, `Console/Commands/ImportLegacyBackup`, `docs/12-legacy-import.md` |
| Data contoh deterministik | ✅ F3-07 | `Actions/Demo/LoadDemoData`, `seeders/DemoDataSeeder`, `docs/13-demo-data.md` |
| Notifikasi in-app | ✅ F3-08 | `Actions/Notifications`, `Services/Notifications`, `Notifications`, `components/app/NotificationBell` |
| Deploy Rumahweb | ❌ Fase 5 | — |

---

## 5. Rencana implementasi sisa pekerjaan

Kerjakan **berurutan**. Setiap task: migration → model (+factory, +morph map) → Action → controller + route + permission → halaman Vue + menu → test Pest → gerbang kualitas → centang di docs/07 → catat keputusan baru di docs/09.

### F2-06 — Member (M7) · BR-35, BR-40..42 ✅

Selesai: daftar/ubah/hapus, perpanjang, riwayat periode, posting otomatis, potensi iuran, KPI Member Aktif dan menu aktif. Migrasi Member sudah diterapkan ke DB development. Terdapat 21 test Member (Action + HTTP); penghapusan pelanggan yang masih menjadi member ditolak. Edit mempertahankan riwayat/posting dan penambahan bulan tanpa overflow (ADR-026). Pencarian pelanggan khusus form member memakai `member.manage`, tanpa ketergantungan `customer.view`.

Catatan environment: PowerShell menjalankan `npm.cmd` karena `npm.ps1` terblokir execution policy. Test upload, Pint dan PHPStan membutuhkan akses direktori temporary PHP; pemeriksaan sandbox awal gagal karena akses temporary, pengulangan dengan izin yang sesuai hijau. Build masih memberi pemberitahuan opsional `fontaine` (sudah ada di baseline).

Catatan Git: saat task ini dimulai, branch `main` belum memiliki commit dan seluruh proyek untracked. Belum dibuat commit F2-06 terpisah karena baseline proyek belum tercatat di Git.
- **Migration**: `members` (customer_id FK, monthly_fee, start_date, end_date index, created_by) & `membership_periods` (member_id, period_start, period_end, amount, kind `registration|renewal`, is_paid bool, created_by) — lihat docs/03.
- **Model**: `Member` (LogsActivity, relasi customer, periods, `isActive()` = end_date ≥ today), `MembershipPeriod implements PostsToLedger` (morph `membership_period`). Daftarkan `member` & `membership_period` di morph map.
- **Actions** (`app/Actions/Members/`):
  - `RegisterMember(data, by)`: pelanggan via `CustomerResolver`; default start = hari ini, end = start + 1 bulan, fee = `ClubSettings.default_member_fee`; buat period `registration`; bila "catat iuran bulan pertama" → `is_paid=true` + posting income `membership` bertanggal start_date.
  - `RenewMember(member, by)`: base = end_date ≥ today ? end_date : today; end_date = base + 1 bulan; period `renewal`; posting income `membership` bertanggal **hari ini** (BR-35/41).
  - Hapus member → hapus posting semua period (BR-38).
- **Controller/route**: `members.index|store|update|destroy`, `members.renew` (POST) — permission `member.view/manage/renew`.
- **UI** `pages/members/Index.vue`: badge "N aktif" & "N total · potensi iuran Rp X/bln" (Σ fee member aktif), form (CustomerCombobox, iuran, mulai, aktif sampai, checkbox catat iuran), tabel (Nama, HP, Iuran, Mulai, Aktif sampai, Status Aktif/Expired, aksi 🔄 Perpanjang dengan konfirmasi nominal, ubah, hapus), riwayat period (dialog).
- **Dashboard**: tambah KPI "Member Aktif" (BR-56) di `MetricsService::operations` & `Dashboard.vue`.
- **Test**: perpanjang member aktif vs expired (tanggal), posting income tanggal benar, potensi iuran, izin kasir boleh/investor tidak.

### F2-07 — Karyawan & Payroll (M9) · BR-36 ✅

Selesai: CRUD karyawan, status aktif, baris total gaji aktif, pilihan periode (default bulan ini), konfirmasi pencatatan gaji, riwayat dan rincian snapshot. Menu Karyawan aktif; izin `employee.view/manage` dan `payroll.run` sudah tersedia di katalog sebelumnya. Migrasi `2026_11_12_120000_create_employee_payroll_tables` sudah diterapkan di DB development. Payroll memakai transaksi atomik, UNIQUE periode, serta error validasi saat bentrok (ADR-027); snapshot dan posting lama tetap setelah master berubah/dihapus. Tidak tersedia edit/hapus payroll.

Validasi: 25 test Payroll (Action + HTTP) termasuk total aktif/tanggal posting, duplikat periode dan simulasi benturan indeks, rollback kegagalan posting, snapshot historis, izin granular, kasir/investor/coach 403, validasi Owner, dan perlindungan pengeluaran otomatis. Full suite 202 test Pest lolos; semua gerbang kualitas hijau. Belum diuji manual melalui browser. Kondisi Git masih seperti catatan F2-06 (belum ada commit awal), sehingga belum dibuat commit task terpisah.
- **Migration**: `employees` (name, position, monthly_salary, start_date, is_active), `payroll_runs` (period char(7) **unique**, total_amount, employee_count, details json, posted_by).
- **Model**: `Employee` (LogsActivity), `PayrollRun implements PostsToLedger` (morph `payroll_run`).
- **Action** `RunPayroll(period 'Y-m', by)`: Σ gaji karyawan aktif; tolak bila 0 atau periode sudah ada (tangkap juga `UniqueConstraintViolationException`); simpan snapshot `details`; posting expense `salary` "Gaji bulan Jul 2026 (5 karyawan)" bertanggal hari ini.
- **UI** `pages/employees/Index.vue`: tabel + baris TOTAL GAJI (aktif), form, tombol "📥 Catat gaji bulan ini" (disabled + info bila sudah), riwayat payroll run. Permission `employee.view/manage`, `payroll.run`.
- **Test**: payroll dobel ditolak, hanya karyawan aktif, posting benar, kasir 403.

### F2-08 — Blokir lapangan (court_blocks) ✅

Selesai: migrasi development sudah diterapkan, model/factory/morph map tersedia. Action buat/hapus blokir dan route `club-settings.court-blocks.store|destroy` memakai `settings.operational`. Form/daftar/konfirmasi hapus tersedia di Pengaturan → Lapangan. Availability dan penyimpanan slot reservasi menolak jam blokir; Create/UpdateReservation dan mutasi blokir mengambil lock lapangan yang sama sebelum menyimpan. `CourtCapacityService` menghitung kapasitas aktif dikurangi gabungan jam blokir dalam jam operasional, dipakai KPI dan tren. Jadwal menampilkan blokir abu bergaris dengan alasan dan memakai ringkasan server (rumus okupansi frontend dihapus).

Keputusan pengguna: **tolak blokir bertumpuk dengan booking aktif dan blokir lain**; waktu yang bersambung boleh (BR-11a/ADR-029). Booking batal tidak menghalangi blokir. Penghapusan memulihkan ketersediaan dan kapasitas. Terdapat 32 test CourtBlock (Action + HTTP), termasuk overlap, waktu bersambung, rollback edit booking, kapasitas harian/bulanan/tahunan/nol, izin granular, logging, dan pemulihan setelah hapus. Fixture bisnis normal memakai Action; factory langsung hanya untuk data historis bertumpuk dalam test ketahanan kapasitas. Seluruh gerbang kualitas hijau; belum diuji manual melalui browser. Kondisi Git masih belum memiliki commit awal sehingga commit task terpisah belum dibuat.

Tema terang sudah selesai lebih dahulu (UI-01/ADR-028): render Blade dan inisialisasi browser terang, sidebar tetap gradien gelap, preferensi dark/system lama tidak menggelapkan area kerja.
- **Migration** `court_blocks` (court_id, date, start_hour, end_hour, reason, created_by).
- **Aturan**: `AvailabilityService::hasCourtConflict` juga cek blok; `ManagesReservationState::writeSlots` tolak bila overlap blok (ValidationException "Lapangan diblokir: {alasan}"); `MetricsService` kapasitas dikurangi jam blok (BR-55); `ReservationController::schedule` kirim `blocks` → `ScheduleGrid` tampilkan sel abu bergaris.
- **UI**: di tab Lapangan (`CourtsTab.vue`) tambah daftar & form blokir. Permission `settings.operational`.
- **Test**: booking di jam blok ditolak, okupansi memperhitungkan blok.

### F2-09 — Booking berulang mingguan ✅

Selesai: memakai kolom UUID `recurring_group` yang sudah tersedia (tanpa migrasi/model baru). `POST reservations/recurring` (`reservations.recurring.store`, permission `reservation.create`) memakai FormRequest turunan dan Action `CreateRecurringReservations`. Total 1–12 minggu termasuk tanggal awal; konflik booking/blokir dilewati dan dilaporkan. Harga per tanggal tetap melalui `CreateReservation`. Pembayaran awal hanya pada keberhasilan pertama, berikutnya DP Rp 0 (BR-16/ADR-030, disetujui pengguna). Exception khusus konflik tetap turunan ValidationException; validasi non-bentrok dan kegagalan tak terduga membatalkan seluruh batch, sedangkan konflik memakai rollback savepoint per tanggal.

Form mode buat menyediakan "Ulangi tiap minggu", tetap boleh submit batch bila tanggal awal bentrok, dan menampilkan dialog hasil dari flash Inertia bertipe `App.Data.RecurringReservationResult`. Route Wayfinder dan tipe DTO sudah digenerate. Ada 24 test berulang (Action + HTTP), termasuk 4 minggu/1 konflik → 3 dibuat, pembayaran pertama setelah tanggal awal diblokir, semua tanggal bentrok tanpa data yatim, tarif hari libur, mode omset paid/full, batas 12, UUID server, izin granular, dan rollback non-bentrok/tak terduga. Full suite 258 test Pest lolos; semua gerbang kualitas hijau. Belum diuji manual melalui browser. Kondisi Git tetap belum memiliki commit awal sehingga commit task terpisah belum dibuat.

Catatan environment F2-09: pemeriksaan awal sempat gagal 7 test karena MySQL belum berjalan (port 3306 tidak aktif), sebelum perubahan kode. MySQL Laragon dinyalakan dengan konfigurasi `C:/laragon/bin/mysql/mysql-8.4.3-winx64/my.ini`; pengulangan baseline 234 test hijau. Pastikan MySQL aktif sebelum menjalankan test/dev.
- Action `CreateRecurringReservations(data, weeks N≤12, by)`: `recurring_group` = UUID; panggil `CreateReservation` per minggu dalam try/catch per tanggal; tanggal bentrok **dilewati** & dilaporkan (kembalikan `created[]`, `skipped[{date, reason}]`).
- UI: di `ReservationFormSheet.vue` (mode buat) tambah "Ulangi tiap minggu × N"; tampilkan ringkasan hasil di toast/dialog. Opsional: batalkan seluruh grup.
- **Test**: 4 minggu dengan 1 tanggal bentrok → 3 dibuat, 1 dilaporkan.

### F2-10 — Check-in / no-show ✅

Selesai: memakai kolom `reservations.attendance` dan enum Attendance yang sudah tersedia (tanpa migrasi/enum baru). `SetAttendance` menerima enum/null, mengunci dan membaca ulang reservasi, menolak booking batal termasuk Owner, dan mencatat perubahan bernilai berbeda. Kehadiran tidak memengaruhi slot, pembayaran, harga, status pembayaran atau posting. `POST reservations/{reservation}/attendance` (`reservations.attendance`) memakai `reservation.update`; field attendance wajib hadir dengan null untuk reset. Wayfinder sudah digenerate.

UI: kontrol Hadir / Tidak Hadir / Reset di sheet reservasi dan menu aksi daftar; status di daftar dan badge sel awal grid. Pelanggan memiliki kolom Tidak hadir yang dihitung server lewat `CustomerMetricsService`. Sesuai pilihan pengguna, reservasi batal/terhapus tidak dihitung; nilai kehadiran lama tetap disimpan saat batal (BR-17/ADR-031). Status yang sama tidak menghasilkan log duplikat.

Validasi: 18 test kehadiran (Action + HTTP), mencakup perubahan/reset, nilai sama, data keuangan dan slot tidak berubah, status terkini dari DB, Owner batal, enum dan field wajib, soft-delete, izin granular, serta hitungan no-show. Full suite 276 Pest lolos; semua gerbang kualitas hijau. Belum diuji manual melalui browser. Kondisi Git masih belum memiliki commit awal sehingga commit task terpisah belum dibuat. Fase 2 selesai; lanjut F3-01.
- Action `SetAttendance(reservation, Attendance|null, by)` + route `reservations.attendance` (permission `reservation.update`); tolak untuk reservasi batal.
- UI: tombol Hadir / Tidak hadir di `ReservationFormSheet` & menu aksi daftar; badge di grid.
- Laporan no-show per pelanggan di halaman Pelanggan (kolom jumlah no-show).

### Fase 3 — Investor & Laporan

**F3-01 selesai + UI-02:** `DashboardDetailsService` menyediakan kategori ledger positif urut terbesar, sumber booking, pendapatan selain sewa, event mendatang, dan promo aktif. Seluruh agregasi uang di server; DTO/model/migrasi/permission baru tidak diperlukan. KPI Sesi Coach dilengkapi (BR-56). Empat prop finansial baru memakai deferred group `financial-details` dan hanya tersedia bila `dashboard.view-financials`; permintaan partial/deferred mengulangi pemeriksaan izin. Aktivitas klub memakai grup `club-activity` dengan whitelist tanpa nominal. Tampilan memakai dua donut Chart.js, tabel ringkasan, dan kartu aktivitas.

Bug sidebar diselesaikan dengan kecocokan URL halaman tepat (`isCurrentUrl`), menggantikan prefix match di NavMain. Chrome headless dengan profil terpisah login akun demo Owner dan memverifikasi tepat satu menu aktif di `/reservations/schedule` dan `/reservations`. Empat canvas dashboard dirender tanpa exception JavaScript; fixture chart sementara hanya pada state browser karena DB dev kosong, tanpa menambah data operasional. Ada 13 test dashboard baru (23 test terkait dashboard total), termasuk agregasi/rentang, daftar aktivitas, whitelist keuangan, partial langsung, dan pencabutan izin. Full suite 289 Pest lolos. Kondisi Git masih belum memiliki commit awal sehingga commit task terpisah belum dibuat.
- **F3-01 ✅** Dashboard lengkap: donut komposisi omset & pengeluaran per kategori (BR-59), tabel sumber booking & pendapatan lain (BR-60), event mendatang & promo aktif (BR-61). Data keuangan hanya bila `dashboard.view-financials` (pola di `DashboardController`). Grafik via `resources/js/lib/charts.ts` (`ArcElement` + `DoughnutController` sudah terdaftar).
- **F3-02 ✅** `App\Services\Dashboard\BreakEvenService` (BR-70..75) + `BreakEvenPanel.vue` (panel gelap `bg-brand-dark-gradient`, progress bar gradien). Akumulasi profit = seluruh transaksi.

F3-02 selesai: perhitungan akumulasi seluruh ledger, bulan operasi inklusif minimal 1, rata-rata profit, sisa BEP, progres, estimasi, dan ROI tahunan. DTO `App.Data.BreakEvenSummary` sudah digenerate ke TS. Nominal tetap integer; Brick Math (dependency Laravel yang sudah terpasang) dipakai untuk pembagian integer HalfUp serta proyeksi eksak tanpa overflow perkalian sementara. Persentase saja dikonversi ke float. Sesuai pilihan pengguna, investasi nol menghasilkan "Investasi belum diatur" dengan sisa/progres/ROI/estimasi null; rata-rata tampilan dibulatkan ke Rupiah terdekat dan tidak dipakai untuk menghitung estimasi (ADR-033).

Prop `breakEven` memakai deferred group `break-even` dan `dashboard.view-financials`; kasir tidak menerima data termasuk partial langsung/izin dicabut. Panel tetap muncul untuk yang berizin walaupun data operasional kosong dan tidak terpengaruh filter dashboard. Tidak diperlukan migrasi/model/route/permission baru. Ada 29 test BEP (BR-70..75 + HTTP) termasuk rugi, nol, tercapai, progres >100%, investasi nol, pembulatan, rasio eksak, dan nilai besar. Full suite 318 Pest lolos. Chrome headless terpisah memverifikasi data server, tampilan desktop, lebar 390px tanpa overflow, status tercapai/progres 150% dengan bar 100%, serta status investasi nol tanpa bar. Fixture status hanya di browser; tidak menambah data operasional. Tidak ada exception JavaScript. Kondisi Git tetap belum memiliki commit awal sehingga commit task terpisah belum dibuat.
- **F3-03 ✅** Export Excel (`maatwebsite/excel` 4 yang sudah terpasang, `FromQuery` + chunk dengan urutan ID stabil): sembilan sheet sesuai M10, dengan Member/Karyawan mengikuti izin modul (investor default tujuh sheet). Filter irisan inklusif sesuai pilihan pengguna; ringkasan bulanan dibatasi rentang pilihan dan memakai MetricsService. Nama file memakai tanggal akhir laporan. Semua permintaan melalui database queue, file disk local privat, UUID route/path dan ID bigint untuk activity log. Scope tidak meluas sejak permintaan, diperiksa ulang saat job/unduh; hanya pembuat boleh mengunduh termasuk Owner. Halaman Laporan aktif, polling status, riwayat 20 terakhir, notifikasi database ReportReady, tombol Excel dashboard memakai rentang server. String dipaksa tipe teks Excel untuk mencegah formula. ADR-034/BR-90..92.

  Menjalankan lokal: server + Vite seperti biasa, lalu terminal tambahan `php artisan queue:work --tries=1 --timeout=60` (atau `composer run dev` bila script menjalankan worker). Pada cPanel, cron `php artisan schedule:run` setiap menit menjalankan worker database `--stop-when-empty --max-time=50 --timeout=60 --tries=1` dengan `withoutOverlapping`. Tidak perlu Node/Redis/Supervisor/symlink di produksi. Job ekspor dibatasi 60 detik; data sangat besar tetap dibatasi memori workbook PHPSpreadsheet dan limit hosting, sehingga bisa gagal dan perlu rentang lebih pendek. Tidak ada penghapusan otomatis laporan lama pada task ini. UI notifikasi global menyusul F3-08; tautan siap sudah tersedia di halaman laporan. Git tetap belum mempunyai commit awal sehingga unit task belum dapat dicatat sebagai commit terpisah.
  Validasi F3-03: 22 test laporan baru lolos, termasuk XLSX nyata untuk seluruh sheet, 1.001 baris/chunk, notifikasi database, izin HTTP granular, pencabutan izin, kepemilikan, irisan periode, angka integer/nol dan perlindungan formula. Total 340 Pest (2.082 assertions), PHPStan 0 error, Pint/lint/types/9 Vitest/build hijau. Migrasi development sudah diterapkan dan schedule:list memuat worker tiap menit. Smoke test browser belum dilakukan: perintah persiapannya ditolak otomatis dengan pesan “blocked by policy”. Pemberitahuan fontaine opsional tetap seperti baseline.
- **F3-04 ✅** PDF laporan bulanan investor (`barryvdh/laravel-dompdf` yang sudah terpasang). `MonthlyInvestorReport` memakai PeriodResolver, MetricsService, DashboardDetailsService dan BreakEvenService tanpa rumus baru. `DownloadMonthlyPdf` memeriksa izin/akun aktif, merender Blade A4, memberi respons privat no-store dan mencatat ekspor setelah render sukses. `GET reports/pdf?month=&year=` memakai `report.export`; izin dashboard tidak diperlukan untuk pemegang izin ekspor. Halaman Laporan menyediakan bulan/tahun terpisah, default dari akhir rentang Excel. PDF langsung diunduh tanpa worker, file publik, migrasi/model/permission baru. Wayfinder sudah digenerate; enum/DTO tidak berubah. Nama `El Oasis - Laporan Bulanan YYYY-MM.pdf`.

  KPI/kategori satu bulan penuh; BEP seluruh ledger dan member aktif saat cetak diberi keterangan eksplisit sesuai BR lama. Rupiah diformat dari string integer agar nilai besar tidak dibulatkan float. Blade meng-escape nama; Dompdf memakai font lokal DejaVu Sans dengan remote/PHP/JavaScript dimatikan. BR-93/ADR-035 mencatat cakupan serta implementasi. Ada 21 test PDF baru: izin granular/dicabut, validasi Owner, kabisat, ledger vs BEP global, KPI lewat Action, data kosong/investasi nol/escape, integer besar, PDF nyata dan multi-halaman. Berkas preview dari data dev dibaca memakai pdftotext untuk memastikan seluruh bagian tercetak; belum diuji manual lewat browser. Git tetap belum memiliki commit awal sehingga commit task terpisah belum dibuat.
  Gerbang F3-04: 361 Pest/2.160 assertions lolos, PHPStan 0 error, Pint/lint/types bersih, 9 Vitest lolos, build sukses. Pemberitahuan fontaine opsional tetap seperti baseline.
- **F3-05 ✅** `spatie/laravel-backup` yang sudah terpasang dikonfigurasi hanya DB + `public/uploads`; ZIP disk privat `backups` di `storage/app/private/backups/el-oasis`, temporary privat, verifikasi ZIP diaktifkan. Opsi dump MySQL: single transaction, quick, skip lock tables/no tablespaces, GTID purged OFF; `MYSQL_DUMP_PATH` (direktori) dan `MYSQL_DUMP_TIMEOUT` di `.env.example`. Jadwal pukul 02.00 Asia/Jakarta dengan withoutOverlapping, output `storage/logs/backup.log`. Log package di channel aplikasi. Tidak ada notifikasi keluar/penghapusan otomatis karena penerima/retensi belum ditetapkan; tidak mengubah data operasional.

  Panduan CLI lokal, cron cPanel, ketergantungan binary/proses, pengambilan ZIP, konfigurasi/APP_KEY terpisah, pemantauan, dan langkah pemulihan di DB terpisah tersedia di docs/11 (tautan README), ADR-036. Tidak perlu UI, permission/model/migrasi/enum/DTO baru. Ada enam test: jadwal/privasi, ZIP nyata dump test MySQL + fixture uploads tanpa berkas lain, kegagalan dump tanpa arsip sukses, path uploads yang baru muncul dan opsi dump. Backup dev nyata berhasil diverifikasi (11,56 KB); backup:list sehat. Folder uploads dev belum ada, package memberi peringatan dan tetap membuat dump DB; fixture uploads sudah diuji. ZIP Windows memuat separator platform dan entri direktori; test memeriksa file/isinya setelah normalisasi separator, bukan mengubah package. Belum melakukan restore atau memasang cron hosting; tetap F5-04..05. Git masih belum ada commit awal, belum membuat commit task terpisah.
  Gerbang F3-05: 367 Pest/2.198 assertions lolos, PHPStan 0 error, Pint/lint/types bersih, 9 Vitest lolos, build sukses. Pemberitahuan fontaine opsional tetap seperti baseline.
- **F3-06 ✅** `php artisan eloasis:import-legacy {path} --user=ID {--dry-run}`. Implementasi Action/parser/command + marker/migration/factory/morph map tersedia, hanya operasi kosong dan sekali. Snapshot reservasi dipertahankan; transaksi linked direpost dari sumber, event/promo hanya bila linked, iuran/gaji non-linked tetap manual; sesi dengan lapangan mengikuti BR-15 dan konflik rollback semua (tiga keputusan disetujui pengguna, ADR-037). Seluruh posting termasuk manual legacy melalui FinancePostingService; tidak membuat akun/PIN atau menyalin log lama. Coach snapshot memakai integer eksak untuk menghindari float Rupiah. Parser strict JSON lengkap/20 MB, enum/ref/angka invalid ditolak; laporan jumlah/omset prototype vs ledger + selisih. Dry-run menjalankan jalur sama kemudian rollback termasuk settings/log/marker, memulihkan cache/auth dan melepas lock.

  Metadata Lunas disetujui pengguna: tanggal main + metode Lainnya dengan catatan metadata asli tidak tersedia (ADR-038); mode paid mengikuti tanggal historis ini. Posisi karyawan kosong tetap kosong; tidak mengarang jabatan. Pembayaran/slot/keuangan diuji melalui Action, izin melalui CLI (tidak ada endpoint HTTP baru). Migrasi marker sudah diterapkan di DB dev dan command help terverifikasi. Tidak mengimpor backup nyata ke development yang berisi data dan belum ada backup asli pengguna; fixture test mencakup seluruh modul. Dokumentasi penggunaan/pemetaan tersedia di docs/12. Git masih belum memiliki commit awal sehingga commit task terpisah belum dibuat.
  Gerbang F3-06: 32 test importer baru, total 399 Pest/2.346 assertions lolos; PHPStan 0 error, Pint/lint/types bersih, 9 Vitest lolos, build sukses. Pemberitahuan fontaine opsional tetap seperti baseline. Tidak ada route HTTP/enum/DTO baru; Wayfinder diperbarui otomatis oleh build.
- **F3-07 ✅** `DemoDataSeeder` opt-in → `LoadDemoData`, non-production, operasi kosong/master awal, satu transaksi dan lock; tidak mengubah DatabaseSeeder. Akun DemoUsersSeeder diperlukan; pemeriksaan izin berdasarkan permission, profil Coach Rafa dipakai kembali. Randomizer lokal Mt19937(20260601), clock historis untuk payment/payroll/iuran lalu dipulihkan bersama auth. Semua uang melalui FinancePostingService; pembuatan booking/sesi/payroll/member lewat Action asli. Tidak perlu migrasi/model/morph map/route/enum/DTO baru.

  Dataset 1 Juni–16 Juli: 658 reservasi termasuk 35 sesi, 3 coach, 40 pelanggan, 5 karyawan, 10 member, 4 event, 3 partnership, payroll Juni/Juli dan pendapatan/biaya harian. Enam test baru: golden KPI Juni, kategori tetap, relasi/slot/tanggal payroll, HTTP dashboard, isolasi RNG/clock/auth, penolakan production/operasi terisi/master khusus/pengulangan, rollback. Snapshot Juni: omset 270.505.000, pengeluaran 96.290.000, profit 174.215.000, 423 booking/574 jam, kapasitas 1.530 jam, okupansi 37,5%, 27 sesi. Member aktif 7 hanya pada anchor test 16 Juli 2026; hari ini mengikuti BR-56.

  Preview nyata disiapkan di DB baru `el_oasis_demo`, `.env.demo` di-gitignore, server http://127.0.0.1:8001 (akun demo/password). Startup ulang: `php artisan serve --env=demo --port=8001 --no-reload`. Flag no-reload penting pada APP_ENV=local agar child mewarisi profil DB demo; tanpa flag server awal sempat membaca .env utama, lalu diperbaiki tanpa mengubah framework. Login/dashboard HTTP nyata terverifikasi 200 dengan omset/profit/booking sesuai snapshot; belum inspeksi visual browser. Profil memakai queue sync/cache prefix/nama aplikasi terpisah. DB utama tidak dimuat data contoh. Panduan docs/13 dan ADR-039. Total 405 Pest/2.407 assertions, PHPStan 0, Pint/lint/types/9 Vitest/build hijau. Pemberitahuan fontaine opsional tetap. Git belum memiliki commit awal, commit task terpisah belum dibuat.
- **F3-08 ✅** Channel database saja. Audience disetujui: member.view + member.renew, reservation.view + reservation.update, akun aktif; member tepat H-3, booking nonbatal/nonterhapus dengan sisa tagihan pada tanggal main. UUIDv5 deterministik per penerima/jenis/source/tanggal siklus → PK uniqueness menjaga idempotensi, termasuk setelah mark-read dan proses bersamaan. Command `eloasis:send-reminders` langsung, scheduler tiap jam Asia/Jakarta tanpa worker tambahan; --date tanggal acuan bukan dry-run. Inbox memfilter ulang source/izin dan kepemilikan termasuk Owner; masa berlaku berubah/booking lunas/batal/pindah/hapus atau izin dicabut → tidak tampil/hitung, row tidak dihapus. ReportReady terintegrasi dengan pengecekan scope sheet dan URL dibangun server.

  `GET notifications` JSON pribadi/private no-store; `POST notifications/{uuid}/read` dan `notifications/read-all` hanya milik sendiri/relevan. Dokumen investor diperjelas: read-only operasi, state akun/inbox pribadi tetap boleh. Lonceng header: counter, 20 pesan terakhir, refresh 60 detik/saat dibuka, klik mark-read lalu navigasi sumber/download. Domain component saja, tanpa mengubah ui/*; Wayfinder digenerate, tidak ada model/migrasi/permission/enum/DTO baru. BR-95/ADR-040 dan docs/14.

  19 test baru, full suite 424/2.469 assertions; PHPStan 0, Pint/lint/types/9 Vitest/build bersih. Test mencakup audience, duplikasi, masa berlaku/tanggal baru, source/permission/own scope, investor/Owner, report URL asing/sheet sensitif, payload whitelist, pagination count, CLI dan scheduler. Demo terpisah dijalankan --date=2026-06-28: 6 member + 12 booking, ulang 0/18 duplikat; login/inbox Owner HTTP nyata 200 dengan unread/items 6. Belum inspeksi visual browser. Tidak membuat pengingat demo pada DB utama; tidak mengubah ledger/status uang/booking. Cron produksi masih F5-04. Fase 3 selesai; Git masih belum punya commit awal, commit terpisah belum dibuat.

### Fase 5 — Deploy Rumahweb (lihat docs/01 §Batasan hosting & docs/07)
Target pengguna: **team.eloasispadel.com**, deploy **GitHub Actions → Run workflow**, tanpa mengandalkan Terminal/Git hosting. Implementasi `.github/workflows/deploy-team.yml`: quality gates dengan MySQL, vendor production, ZIP reviewable, pilihan upload FTPS dari main. Default hanya build; tidak ada deploy saat push. Layout fixed home/eloasis-team privat dan public_html/team.eloasispadel.com publik; APP_PUBLIC_PATH bekerja pada web/CLI termasuk config cache. Tidak mengunggah env/cache runtime/storage/uploads, tidak menghapus file remote. Panduan [15-manual-deployment.md](15-manual-deployment.md), ADR-041. Bootstrap public path dan backup disesuaikan untuk layout terpisah.

Baseline sebelum perubahan tetap 424 Pest/2.469 assertions dan seluruh gerbang hijau. Empat test baru menguji paket production, pengecualian data persisten, checksum/path, serta public path/uploads/backup pada fresh dan cached config. Audit hosting sebenarnya belum tersedia; F5-01..03 tetap terbuka, bukan selesai hanya karena pipeline tersedia. Selanjutnya verifikasi PHP/DB/FTPS/Cron/DNS/SSL dan jalankan workflow dari GitHub setelah commit awal/push. Repo lokal masih unborn main, belum ada commit task terpisah.

Validasi akhir persiapan deploy: **428 Pest / 2.487 assertions**, Pint bersih, PHPStan level 7 nol error, lint/format/types bersih, 9 Vitest, build sukses. Dependency production dipasang di staging terpisah tanpa mengubah vendor development; composer platform check lulus lokal. ZIP `dist/team-release.zip` (ignored) berisi 11.768 file tervalidasi, sekitar 22 MB; Artisan `about` pada paket production berhasil bootstrap. Build fontaine memberi pemberitahuan opsional yang sama seperti baseline. FTPS dan workflow GitHub belum dijalankan; tidak ada upload/migrasi/perubahan data hosting maupun DB development.

`QUEUE_CONNECTION=database`, cron cPanel `php artisan schedule:run` tiap menit (scheduler menjalankan `queue:work --stop-when-empty`). Build aset di CI; migrasi/optimize melalui cron sementara atau dukungan hosting dengan binary PHP CLI yang diverifikasi. Tidak menjalankan migrasi melalui endpoint HTTP. Provisioning Owner production masih F5-06, akun demo tidak dibuat pada production.

Lanjutan ADR-042: pengguna sudah membuat subdomain/root `public_html/team.eloasispadel.com`, SSL Let's Encrypt, DB `howy8856_eloasis_team`/user `howy8856_oasis_team`, folder privat dan .env; screenshot PHP menunjukkan inherited 8.4 dan pengguna memilih tetap 8.4. Tidak menyimpan password di repo. Workflow tests diperbaiki agar memakai service MySQL + mysqldump dan matrix 8.3/8.4; deploy manual memakai 8.4 dan platform check dev/production. Tidak mengubah composer.lock atau minimum ^8.3. Baseline 8.3 sebelum edit: 428/2.487 dan semua gates hijau. Download resmi PHP Windows 8.4.27-1 (SHA-256 diverifikasi) hanya di dist; Code Integrity Windows menolak php8.dll sehingga belum dapat menjalankan test 8.4 lokal. Tidak melemahkan kebijakan keamanan. User mengonfirmasi repository GitHub belum ada; belum ada remote/push/CI run. Berikutnya buat repo private, hubungkan URL dan commit/push, kemudian periksa kedua job CI sebelum deploy. Audit CLI/extensions/memory/FTPS/cron/SMTP masih tertunda; F5 belum dicentang.

---

## 6. Definition of Done per task

Serah terima Git (2026-11-12): pengguna memberikan repository `https://github.com/wandi11243-star/el-oasis-padel`. Repository awalnya Public; atas jawaban eksplisit pengguna diubah menjadi Private dan diverifikasi melalui GitHub CLI. Origin HTTPS dihubungkan, sumber diperiksa sebelum commit: hanya .env.example yang masuk, tanpa env asli, DB dump, uploads, log, cache, vendor atau dist. Cache PowerShell lokal di Microsoft/ ditambahkan ke gitignore. Seluruh proyek yang sebelumnya untracked disiapkan sebagai satu commit awal; tidak merekayasa commit historis per task. Push awal akan menjalankan CI 8.3/8.4; hasil akhir dicatat setelah run selesai. Tidak memicu deploy hosting.

Git sudah di-push: baseline f866053, setup Wayfinder fresh clone f943852, indentasi MonthlySummarySheet 64ee676. CI Linux menemukan indentasi return yang tidak terdeteksi pemeriksaan lokal sebelumnya; diperbaiki penyebabnya, 22 test Excel tetap lulus. Run [43175904977](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43175904977) membuktikan **428 Pest/2.487 assertions + PHPStan nol pada PHP 8.3 dan 8.4**, tetapi seluruh run gagal karena startup Vitest memuat plugin Laravel HMR dalam CI. Reproduksi lokal CI=true sama, diperbaiki melalui vitest.config.ts terpisah tanpa menonaktifkan test atau bypass environment guard; npm test memakai config ini, 9 test lokal CI=true lulus.

**Verifikasi akhir berhasil:** commit kode 18f3172, [CI 43176693942](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43176693942) **success** pada PHP 8.3 dan 8.4: masing-masing 428/2.487 Pest, PHPStan nol, Pint/lint/types bersih, 9 Vitest dan build sukses. [Workflow manual 43176694965](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43176694965) **success** pada PHP 8.4 dengan input **deploy=false**, termasuk vendor production/platform check/ZIP/artifact. Step upload dilewati; tidak mengakses FTPS atau mengubah hosting. Repository Private/default main diverifikasi ulang.

Artifact team-release diunduh dan ZIP diperiksa lokal: **11.768 file**, 21.748.818 byte; seluruh SHA-256 cocok manifest, tanpa env/storage/cache runtime/uploads, serta vendor/autoload, .htaccess dan manifest aset tersedia. SHA-256 ZIP dalam artifact: `0ed7bd167a36c70511a5f7dcb65883cbde23c75b5cd4ecd70b6592fcc81018e0`. File lokal ignored: dist/github-release-43176694965/team-release.zip. Artifact berakhir setelah 7 hari; build ulang untuk rilis baru. Secrets FTPS memakai repository secrets, bukan environment, agar private repo tidak mensyaratkan paket environment berbayar. Berikutnya verifikasi FTP home/TLS, ekstensi/PHP CLI 8.4/memori/DB/cron hosting sebelum upload; migrate/key/optimize/akun Owner/SMTP masih belum dijalankan. F5-01..06 tetap belum dianggap selesai hanya karena CI dan build sudah hijau.

Lanjutan akses FTPS: screenshot akun deploy_oasis@eloasispadel.com menunjukkan root /home/howy8856. Pengguna mengisi FTP_HOST, FTP_USERNAME, FTP_PASSWORD dan ketiga nama secret diverifikasi via CLI tanpa membaca nilainya. Host masiwang.iixcp.rumahweb.net lolos explicit TLS lokal, hostname ftp.howandichandra.com gagal sertifikat. Workflow baru Check hosting FTPS (manual) menjalankan scripts/check-team-ftps.php (PHP 8.4, tanpa vendor) hanya untuk login/listing root + kedua folder tujuan, tidak membaca isi env atau memutasi hosting. [Run 43178893650](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43178893650) **success**, 21 detik: TLS/login berhasil, root sesuai, folder eloasis-team dan public_html/team.eloasispadel.com dapat dibaca. Tidak ada upload/perubahan/hapus file hosting. Ini tidak menggantikan verifikasi hak tulis, CLI/ext/memori/DB/cron. Berikutnya minta tampilan Cron Jobs cPanel untuk memverifikasi PHP CLI dan merencanakan key/migrasi setelah upload; belum memicu upload.

1. Aturan di docs/04 yang disentuh punya test Pest; test lama tetap hijau.
2. Gerbang kualitas (§2) hijau — tanpa `@phpstan-ignore`, tanpa menonaktifkan test.
3. Route punya middleware `can:` (atau pengecekan setara di controller) & data sensitif tidak dikirim ke peran yang tidak berhak.
4. Model baru terdaftar di morph map; teks UI Bahasa Indonesia; uang integer.
5. Menu di `navigation.ts` diaktifkan; task dicentang di docs/07; keputusan baru dicatat di docs/09; docs lain diperbarui bila berbeda dari implementasi.

Lanjutan Terminal: pengguna mengonfirmasi Terminal cPanel tersedia, PHP CLI 8.4.27, semua modul yang diperlukan, memory_limit 256M. Cron rutin ditunda sesuai instruksi pengguna: pengingat/antrean Excel/backup tidak otomatis dulu, bukan dihapus dari kode. Setup satu kali memakai Terminal. Mode upload default diubah ke ZIP privat (opsi files tetap ada) untuk menghindari transfer satu per satu 11.768 file. ZIP dicocokkan seluruh entri/hash/manifest, menolak file tambahan/hilang/berubah, traversal dan symlink; path privat releases berbasis checksum. Upload ZIP belum mengaktifkan kode, membaca/mengubah env, atau menjalankan migrasi. Ekstraksi dan penyalinan lewat Terminal mengikuti docs/15. ADR-044; status run unggah dicatat setelah selesai.

**ZIP pertama berhasil diunggah** oleh [run 43183732671](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43183732671), commit 179a9e9, deploy=true/upload_mode=zip. File hosting: `/home/howy8856/eloasis-team/releases/56a90c570bb0/team-release.zip`; SHA-256 `56a90c570bb0799029d161410000be2f2bc99e61abb4f612eeff584ac79e6477`. Hanya arsip privat yang ditulis; tidak mengekstrak source, mengubah .env/file publik, mengaktifkan aplikasi atau menjalankan migrasi. Run tersebut lulus 433 Pest/2.493 assertions, PHPStan nol, Pint/lint/types/9 Vitest/build dan vendor production/platform check. [CI matrix 43183732603](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43183732603) juga success pada PHP 8.3 dan 8.4. Lima test tambahan mencakup snapshot ZIP valid dan penolakan secret tambahan, file/manifest hilang, file berubah serta symlink. Berikutnya pengguna menjalankan checksum dan unzip -tq lewat Terminal, lalu ekstraksi ke folder staging. Setelah itu salin private, buat key/migrasi/master/Owner, baru salin public dan smoke test. Belum ada akun Owner production atau migrasi hosting. F5 belum dicentang selesai.

Pengguna sudah mengonfirmasi checksum dan unzip test cocok, lalu menjalankan ekstraksi/copy private/key/migrasi/master sesuai urutan. Screenshot terakhir membuktikan EssentialDataSeeder beserta RolesAndPermissionsSeeder/ClubDefaultsSeeder seluruhnya DONE. Source privat dan koneksi DB sudah bekerja; file publik belum diaktifkan. Tinker gagal pada shell_exec yang dibatasi hosting. Solusi operator `scripts/bootstrap-owner-cli.sh`: Bash read tersembunyi + PHP CLI langsung; mengikuti validasi aplikasi, guard hanya sebelum ada akun, transaksi dan SaveUser untuk peran/log. Uji lokal shell_exec dimatikan dengan DB test/transaksi rollback membuktikan Owner aktif, hash password, peran serta guard duplikat; sintaks Bash/PHP lulus. Tidak membuat Owner production lewat agent atau melemahkan hosting. Pengguna perlu mengeksekusi blok/input pribadi, lalu lanjut salin public dan smoke test. Tidak mengulang key:generate/seed atau mengaktifkan cron.

Pengguna telah menjalankan helper Owner: output `Akun Owner berhasil dibuat.` (dicetak setelah transaksi commit), disertai warning wrapper cPanel `Unsuccessful stat on filename containing newline ... ea_php_cli.pm line 87`. Proses tetap mencapai pesan sukses; tidak mengubah disabled_functions. Nama/email/password diisi langsung oleh pengguna, tidak diminta/disimpan di chat atau repo. Jangan mengulang bootstrap Owner/key/seed. Tahap berikutnya salin isi public rilis 56a90c570bb0 ke public_html/team.eloasispadel.com, jalankan artisan optimize, lalu uji HTTPS/login/dashboard. Login dan HTTP aplikasi belum diverifikasi pada saat catatan ini ditulis; cron rutin tetap ditunda.

**F6-01 — Jadwal banyak tampilan/periode (permintaan baru):** pengguna mengonfirmasi Tabel = daftar booking dan Lapangan = grid. Ditambahkan daily/weekly/monthly × grid/table pada route schedule yang sama, validasi query di controller, ScheduleService untuk rentang/navigasi/hari kalender/data/pagination, reuse PeriodResolver/MetricsService untuk BR-50/54/55. Daily mempertahankan grid jam; weekly hari × lapangan, kartu booking/blokir diurut waktu; monthly kalender ringkas 3 preview/hari dan drill-down ke daily. Tabel server 25 baris dan daftar blokir terpisah; filter URL/pagination konsisten, ringkasan tetap seluruh periode. Hari ini berasal server Asia/Jakarta. Form dan quote/Action yang ada dipakai dengan preset tanggal/court yang diklik. Hanya booking non-batal/non-terhapus; histori batal tetap di Reservasi. Permission reservation.view tetap, tanpa migrasi/model/enum/DTO/route/menu baru atau perubahan komponen ui/*.

Validasi lokal: 16 test baru (449/2.843 total), PHPStan 0, Pint/lint/types, 9 Vitest/build hijau. Browser Chrome headless pada demo 8001 (owner@eloasis.test / password, DB el_oasis_demo), semua 6 mode, pagination, preset minggu/bulan, drill-down dan mobile 390px lulus tanpa JS error; tidak membuat/mengubah booking atau data utama. Tooling Playwright dan screenshot hanya dist ignored. ADR-045, BR-18, dokumen M2/izin/testing diperbarui. Fitur belum diaktifkan di hosting; hanya source lokal sampai commit/push/run berikutnya. Pembaruan tanpa migrasi, tidak mengulang key/seed/bootstrap Owner dan tidak mengaktifkan cron yang ditunda pengguna.

F6-01 commit **8dc0fff**, [CI matrix 43194621394](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43194621394) **success PHP 8.3 dan 8.4**, 449 Pest/2.843 assertions per versi dan seluruh gerbang. [Rilis 43194621895](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43194621895) success: ZIP privat terunggah ke `/home/howy8856/eloasis-team/releases/2473bc0eda9a/team-release.zip`, SHA-256 `2473bc0eda9a97ae77b48571837ba6f9b364a88650d9a0de286aba9f1fb34f61`. Belum diterapkan ke source aktif. Helper operator scripts/apply-schedule-update.sh (salin isi ke Terminal atau bash bila file sudah tersedia) memverifikasi checksum/ZIP, ekstrak ke staging baru, maintenance/clear cache, copy private/public, optimize/up. Tidak ada key/seed/migrate/reset atau penghapusan data. Jika gagal setelah maintenance, tetap maintenance sampai diperiksa; jangan meneruskan perintah sembarang. Syntax Bash diperiksa, penerapan hosting belum dijalankan agent. HEAD situs sebelum pembaruan: /login 200, /.env 403, /vendor/autoload.php 404, TLS valid; bukan bukti login Owner atau UI baru sudah aktif.

**Alur Git terbaru (F6-02):** pengguna memilih PR untuk review dan merge sendiri, bukan merge sekaligus deploy otomatis. Mulai task berikutnya gunakan branch per task → validasi → PR → pengguna merge. Dilarang direct push main/merge/auto-merge oleh agent tanpa instruksi eksplisit. AGENTS.md dan CLAUDE.md aturan 11 sinkron, panduan docs/16. Fitur F6-01 sudah berada di main sebelum pilihan ini; tidak mengubah riwayat atau membuat PR kosong untuk fitur lama. Perubahan kebijakan diajukan pada branch docs/pr-review-workflow. Workflow deploy tetap manual, tidak memicu upload atau aktivasi hosting. Tidak ada perubahan kode aplikasi atau aturan bisnis.

F6-06: branch feature/booking-print-bills melanjutkan PR #6. Bil Inertia standalone reservations/Bill, GET reservations/{reservation}/bill (reservation.view), data ReservationBillService, pilihan gabung/pisah dan cetak browser/PDF. Tidak ada perubahan DB/ledger. Pengguna meminta tidak menjalankan ulang tes sistem: 484 Pest/18 Vitest adalah hasil task sebelumnya, bukan hasil validasi F6-06. Jangan memicu CI otomatis/push PR sebelum klarifikasi bila permintaan tanpa tes masih berlaku; perubahan disiapkan lokal.

Validasi statis F6-06: Pint bersih, PHPStan level 7 = 0 error, lint/format/types/build berhasil. Tidak menjalankan Pest/Vitest/browser test ulang. Perubahan tersedia lokal; belum dipush sehingga CI tidak terpicu.

F6-07: dialog booking tengah (create/edit), jam selesai alternatif durasi; quote/store/update menerima 1-24 jam dengan validasi jam operasional tetap berlaku. Branch fix/booking-dialog-duration melanjutkan booking-print-bills. Mengikuti catatan F6-06, tes sistem dan push pemicu CI tidak diulang.
Validasi F6-07: format/lint/types, Pint dan PHPStan nol error lulus; build sukses dengan DB SQLite in-memory khusus proses build setelah Wayfinder menunggu koneksi DB lokal. Tidak mengubah .env/data. Dua test Pest ditambahkan untuk quote/create/update durasi 6–7 jam, slot, serta penolakan lewat tutup; belum dijalankan. Belum push/PR/deploy.


## F6-22 - Revisi review operasional (lokal, 13 November 2026)

Branch feature/operations-review-revisions. Pilihan pengguna: jalankan prioritas 1/2/4/5/6, hapus otomatisasi (3); coach privat **per peserta per sesi**. Implementasi dan aturan: BR-33/95/105/107/108, ADR-064/065. Tidak menjalankan rekonsiliasi uang atau menebak alokasi event lama di produksi. Migrasi 2026_11_18 hanya demo/test. Runtime scheduler kosong (queue/reminder/backup), ekspor sinkron; workflow CI/deploy tidak dihapus. Navigasi Customer/member digabung, Student tetap Academy. Entry sesi coach baru ke booking dengan coaching aktif; edit sesi historis dipertahankan.

Pengukuran lokal demo yang sama (9 murid/32 sesi): workspace lengkap 85 ? 47 query; dashboard 41 query, 55.699 byte dibanding payload lama 72.643 byte. Ini pengukuran service lokal, bukan benchmark hosting atau keseluruhan HTTP; kalender hanya dimuat saat diperlukan. Riwayat permintaan 20 per halaman, pending delapan pada dashboard, scope pengguna tetap. Tidak mengubah file prototype yang dihapus pengguna atau laporan-fitur-hris.html.

Validasi akhir F6-22: 568 Pest (3.603 assertions), 17 Vitest, Pint bersih, PHPStan level 7 nol, lint/types/build lulus. Browser lokal inbox/filter status, form alokasi event, dialog transaksi aktual dan mobile tanpa error JavaScript/overflow. Tidak mengirim WhatsApp atau mengubah data produksi. Import prototype mempertahankan snapshot posting sebagai source club_event lama (butuh rekonsiliasi), demo memakai contoh penerimaan/biaya aktual; tidak mengubah nilai historis migrasi.

CI F6-22: dua run awal menemukan satu tes RNG demo yang dipengaruhi destructor Faker dari tes sebelumnya (reseeding global saat GC). Bukti lokal dengan objek Faker siklik: gc_collect_cycles mengubah hasil mt_rand meskipun generator aplikasi tidak dipanggil. Tes sekarang mengumpulkan sisa objek sebelum menetapkan seed dan mengukur Action langsung; assertion RNG dan seluruh snapshot bisnis tetap dipertahankan.

Validasi F6-23: 42 Pest terkait packaging/import JSON lulus (178 assertions). Lint/format seluruh proyek lulus; browser laporan offline memeriksa 54 baris fitur, 21 gambar tertanam, anchor, zoom/Escape, cetak, PDF A4 dan ponsel tanpa overflow/JS error. Tidak mengulang seluruh suite backend lokal karena tidak mengubah aturan bisnis; CI PR tetap menjalankan gerbang standar. Contoh laporan HRIS tetap tidak disertakan dalam commit.
