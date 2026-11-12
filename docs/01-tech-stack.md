# 01 — Tech Stack & Konvensi

## Stack

| Lapisan     | Pilihan                                                                                                                         |
| ----------- | ------------------------------------------------------------------------------------------------------------------------------- |
| Base        | **Laravel Vue Starter Kit** (branch `main`, dibuat 2026-11-11) — **Laravel 13**, PHP 8.3+                                      |
| Bridge      | **Inertia.js 3** (server-driven SPA; tanpa REST API terpisah)                                                                   |
| Frontend    | **Vue 3** Composition API, `<script setup lang="ts">`, **TypeScript**                                                           |
| UI kit      | **shadcn-vue** (Reka UI) — sudah bawaan starter kit; ikon **lucide-vue-next**                                                   |
| CSS         | **Tailwind CSS 4**                                                                                                              |
| Route di TS | **Laravel Wayfinder** — `import { index } from '@/routes/activity-log'` (generate otomatis oleh plugin Vite)                                                           |
| Tabel       | **@tanstack/vue-table v8** (pola Data Table shadcn-vue; JANGAN v9 — API beda), paginasi di server                                                        |
| Grafik      | **Chart.js 4 + vue-chartjs** (sama seperti prototype)                                                                           |
| Tanggal     | **date-fns** + locale `id`; Date Picker shadcn-vue (`@internationalized/date`)                                                  |
| Toast       | **vue-sonner** (komponen Sonner shadcn-vue)                                                                                     |
| Database    | **MySQL / MariaDB** (sesuai cPanel Rumahweb; dev lokal juga MySQL/MariaDB)                                                      |
| Auth        | Bawaan starter kit (login, reset password, profil, 2FA bila tersedia). **Registrasi publik dimatikan** — user dibuat oleh Owner |

### Package backend

| Package                                                         | Untuk                                               |
| --------------------------------------------------------------- | --------------------------------------------------- |
| `spatie/laravel-permission`                                     | Role & permission                                   |
| `spatie/laravel-activitylog`                                    | Log aktivitas                                       |
| `spatie/laravel-settings`                                       | Pengaturan klub ber-tipe                            |
| `spatie/laravel-data` + `spatie/laravel-typescript-transformer` | DTO untuk props Inertia + generate tipe TS otomatis |
| `maatwebsite/excel`                                             | Export Excel multi-sheet                            |
| `barryvdh/laravel-dompdf`                                       | Laporan PDF                                         |
| `spatie/laravel-backup`                                         | Backup DB terjadwal                                 |
| `pestphp/pest`, `larastan/larastan`, `laravel/pint`             | Test & kualitas                                     |

### Hasil verifikasi Fase 0 (2026-11-11)
- Starter kit dibuat dari `composer create-project laravel/vue-starter-kit … dev-main` (tag Packagist v1.0.x masih versi lama Tailwind 3 — **jangan dipakai**).
- Fitur auth (Fortify) yang dipilih: **2FA + konfirmasi password**. Registrasi, verifikasi email, dan passkeys **dimatikan** (`php artisan install:features --answers='{"auth_features":["2fa","password-confirmation"]}'`).
- Fitur hapus akun sendiri dihapus (akun hanya dikelola Owner).
- Tooling frontend: **Vite+ (`vp`)** menggantikan ESLint/Prettier — `npm run check` (format + lint), `npm run types:check` (vue-tsc), `npm test` (Vitest via `vp test run`).
- Komponen shadcn-vue ditambah dengan `npx shadcn-vue@latest add …`. Generator saat ini menulis import `from "cn"` yang salah → ganti ke `@/lib/utils` setiap menambah komponen. Jangan pakai `-o` (overwrite) tanpa backup — akan menimpa `button` bawaan.
- PHP lokal 8.3 (Laragon), minimum Composer tetap `^8.3`. Pengguna mempertahankan PHP 8.4 hosting; workflow deploy menguji/membangun dengan 8.4, CI biasa memakai matrix 8.3/8.4 (ADR-042). Tidak memperbarui dependency atau composer.lock hanya untuk mengganti runtime. Versi package tetap yang sudah terkunci; CI 43176693942 sudah lulus penuh pada kedua versi, termasuk 428 Pest per versi.
- Terjemahan Laravel: `laravel-lang/common` (dev) → `lang/id/*`. Folder `lang/` dikecualikan dari Pint.
- Vite plugin Wayfinder menjalankan `php artisan` saat build/test → `php` harus ada di PATH.

## Batasan hosting (shared hosting Rumahweb)

Produksi berjalan di shared hosting cPanel (ADR-017). Semua kode harus jalan dengan batasan ini:

| Batasan                                | Konsekuensi di kode / deploy                                                                                                                                                                                     |
| -------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Tidak ada Node.js di server            | `npm run build` di lokal atau GitHub Actions; folder `public/build` ikut di-deploy. Tidak pakai SSR Inertia                                                                                                      |
| Tidak ada Supervisor (worker permanen) | `QUEUE_CONNECTION=database`. Cron cPanel tiap menit: `php artisan schedule:run`. Di `routes/console.php`: `Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping()` |
| Tidak ada Redis                        | `CACHE_STORE=database`, `SESSION_DRIVER=database`                                                                                                                                                                |
| DB MySQL/MariaDB versi cPanel          | Hanya fitur yang kompatibel MySQL 5.7+/MariaDB 10.4+ (JSON boleh; hindari CTE rekursif / window function berat bila MariaDB lama). Dev lokal pakai MySQL/MariaDB juga, bukan SQLite, agar perilaku sama          |
| Batas memori & waktu eksekusi PHP      | Export Excel pakai `FromQuery` + chunk; export besar lewat queue. Resync posting (BR-31a) di-chunk 500                                                                                                           |
| Document root `public_html`            | Target `team.eloasispadel.com`: root `public_html/team.eloasispadel.com`, source privat di luar public_html pada `eloasis-team`. `APP_PUBLIC_PATH` mengatur public path web/CLI. Lihat [panduan deploy manual](15-manual-deployment.md) |
| `symlink()` sering dimatikan           | Jangan andalkan `storage:link`; foto coach disimpan di disk `public_uploads` yang root-nya langsung di dalam folder public                                                                                       |
| Ekstensi PHP                           | Pastikan aktif di cPanel "Select PHP Version": `bcmath, ctype, fileinfo, gd, intl, mbstring, pdo_mysql, zip, xml, openssl, tokenizer`                                                                            |
| Backup                                 | spatie/laravel-backup harian pukul 02.00 WIB (DB + uploads) ke disk privat, unduh lewat File Manager; notifikasi keluar/cleanup belum diaktifkan. Panduan [11-backup-operations.md](11-backup-operations.md); plus backup bawaan cPanel |
| Email                                  | SMTP akun email cPanel Rumahweb (reset password, notifikasi)                                                                                                                                                     |

## Struktur folder

### Audit F5-01 (2026-11-12)

| Item | Bukti/status |
| --- | --- |
| Domain dan cara deploy | Pengguna memilih `team.eloasispadel.com` dan GitHub Actions **Run workflow**; workflow disiapkan, belum dijalankan remote |
| Paket Rumahweb | Belum diketahui; jangan menganggap SSH/Terminal/Git tersedia |
| PHP web | Screenshot MultiPHP Manager menunjukkan PHP 8.4 ea-php84 inherited; pengguna memilih mempertahankannya. Belum menguji runtime aplikasi di hosting |
| PHP CLI, ekstensi, memori hosting | Terminal tersedia, screenshot PHP CLI 8.4.27; modul dari pengguna mencakup bcmath/ctype/curl/dom/fileinfo/gd/intl/mbstring/openssl/pdo_mysql/tokenizer/xml/xmlreader/xmlwriter/zip dan kebutuhan core. memory_limit 256M. Konfigurasi web/runtime aplikasi tetap perlu smoke test |
| MySQL/MariaDB, mysqldump hosting | Belum diverifikasi |
| FTPS/TLS | Explicit TLS hostname masiwang.iixcp.rumahweb.net terverifikasi; ftp.howandichandra.com gagal verifikasi sertifikat. Akun deploy_oasis@eloasispadel.com root /home/howy8856. Run GitHub 43178893650 success: TLS/login/root dan listing kedua direktori tujuan terverifikasi, tanpa mutasi. Hak tulis belum diuji |
| Cron Jobs | Pengguna menunda cron rutin (pengingat/worker Excel/backup). Setup awal via Terminal; tidak mensyaratkan cron sementara |
| Fungsi PHP dibatasi | Tinker gagal memanggil shell_exec pada hosting. Setup Owner memakai PHP CLI biasa + input tersembunyi Bash, tidak mengaktifkan fungsi yang dibatasi. Kebutuhan proc_open/mysqldump backup belum diuji karena backup rutin ditunda |
| DNS, subdomain dan SSL | Screenshot pengguna menunjukkan subdomain/root public_html/team.eloasispadel.com dan penerbitan Let's Encrypt sukses; DNS publik pernah terverifikasi ke 103.247.10.150. Belum smoke test aplikasi |
| Database dan folder privat | Wizard pengguna menunjukkan howy8856_eloasis_team dengan user howy8856_oasis_team terhubung; pengguna membuat home/eloasis-team dan .env. Tidak menyimpan password di repo; koneksi aplikasi belum diuji |
| Repository GitHub | Pengguna membuat wandi11243-star/el-oasis-padel; visibilitas diubah menjadi Private atas persetujuan pengguna. Origin HTTPS dihubungkan; commit awal/push dan hasil CI dicatat di docs/10 |
| CI dan paket production | CI 43176693942: 8.3/8.4 lulus semua gates. Build manual 43176694965: PHP 8.4, deploy=false, vendor production/platform check dan ZIP berhasil. Bukan bukti deploy atau audit hosting selesai |
| ZIP privat pertama | Run 43183732671 berhasil menulis ZIP ke eloasis-team/releases/56a90c570bb0/team-release.zip. Hak tulis privat terverifikasi; source belum diekstrak/diaktifkan, env/file publik tidak disentuh. CI 43183732603: 433 Pest per versi 8.3/8.4 dan semua gates lulus |
| Audit lokal saja | PHP 8.3.36, 64-bit, CLI memory_limit 512M, ekstensi yang diperiksa tersedia, MySQL client/mysqldump 8.4.3. Bukan bukti kemampuan hosting |

Dokumentasi resmi [Rumahweb tentang document root](https://www.rumahweb.com/journal/cara-mengganti-document-root-addon-dan-subdomain-di-cpanel/) membatasi root addon/subdomain ke public_html/subdirektorinya. Ini memperbaiki asumsi sebelumnya bahwa document root selalu bisa diarahkan keluar public_html. Layout terpisah di atas tetap menjaga source privat. F5-01 belum dicentang sampai pemeriksaan hosting nyata selesai.

```
app/
├── Actions/                 # 1 aksi bisnis = 1 class invokable/handle()
│   ├── Reservations/        # CreateReservation, UpdateReservation, CancelReservation, RecordReservationPayment
│   ├── Coaching/            # SaveCoachSession, CompleteCoachSession
│   ├── Members/             # RegisterMember, RenewMember
│   ├── Events/              # PostEventFinance
│   ├── Partnerships/        # PostPartnershipFinance
│   └── Payroll/             # RunPayroll
├── Data/                    # spatie/laravel-data DTO → props Inertia & tipe TS
├── Enums/                   # semua status/tipe (backed string enum + label() + color())
├── Exports/                 # Maatwebsite exports
├── Http/
│   ├── Controllers/         # tipis: authorize → validate → Action → Inertia::render / redirect
│   ├── Middleware/HandleInertiaRequests.php   # shared props (auth, permissions, flash, club)
│   └── Requests/            # FormRequest per aksi
├── Models/                  # + Concerns/HasFinancialPostings.php
├── Policies/
├── Services/
│   ├── PricingService.php
│   ├── AvailabilityService.php
│   ├── Finance/{FinancePostingService,PostingEntry,ReservationPostings}.php  (ADR-021)
│   └── Dashboard/{MetricsService,BreakEvenService,PeriodResolver}.php
├── Settings/ClubSettings.php
└── Console/Commands/ImportLegacyBackup.php

resources/js/
├── pages/                   # 1 file per halaman Inertia (lihat 05-modules)
├── layouts/                 # AppLayout (sidebar), AuthLayout
├── components/
│   ├── ui/                  # hasil generate shadcn-vue (JANGAN diubah sembarangan)
│   └── app/                 # komponen domain: KpiCard, StatusBadge, MoneyInput, ScheduleGrid, ...
├── composables/             # useMoney, usePermission, usePriceQuote, usePeriodFilter
├── lib/                     # format.ts (Rupiah, tanggal), utils.ts
├── generated/generated.d.ts # tipe `App.Enums.*` / `App.Data.*` dari typescript-transformer (jangan diedit)
└── types/                   # index.ts: auth, enums, pagination, navigation
```

## Konvensi kode

**PHP / Laravel**

- `declare(strict_types=1);`, typed properties & return types, PHPStan level ≥ 6.
- Controller tidak berisi logika bisnis. Pola: `$this->authorize()` → `FormRequest` → `Action::handle()` → `redirect()->back()->with('success', '…')`.
- Mutasi penting dibungkus `DB::transaction()`.
- Enum PHP untuk status; kolom DB `string` + cast enum.
- Uang: `unsignedBigInteger`, cast `integer`. Tidak ada float.
- Tanggal: kolom `date` untuk tanggal bisnis; `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`.
- Nama route: `resource.action` (contoh `reservations.store`), URL kebab-case Inggris.
- Eager loading wajib di index; aktifkan `Model::preventLazyLoading()` di non-production.

**Vue / TS**

- Hanya `<script setup lang="ts">`; props diketik dari `generated/generated.d.ts` (namespace global `App.*`) & `@/types`.
- Form pakai `useForm()` Inertia; error validasi dari server ditampilkan di bawah field.
- Format uang/tanggal hanya lewat `lib/format.ts` (`formatRupiah`, `formatRupiahShort` → "Rp 1,5 jt"/"Rp 3,50 M", `formatDate` → "16 Jul 2026").
- Cek izin di UI lewat `usePermission().can('reservation.create')` — hanya untuk menyembunyikan elemen.
- Download file (Excel/PDF) pakai `<a href>` biasa, bukan `router.visit`.
- Tidak ada logika harga/rumus bisnis di frontend.
