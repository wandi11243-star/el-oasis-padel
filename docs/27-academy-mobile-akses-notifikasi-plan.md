# 27 — Plan: Akses Academy dari Team, Academy ramah HP, pasang aplikasi, dan notifikasi

Status: **rencana disetujui pengguna** (2 Desember 2026, lihat §8). A1 dan A2 sudah diajukan. A4 sudah diimplementasikan secara lokal. Satu branch dan satu PR per fase. Tidak ada merge atau deploy tanpa perintah pengguna.

## 1. Permintaan pengguna

> "Kelola akses bisa nanti bisa atur untuk Academy? Kalau bisa dari team.eloasispadel.com saja aturnya. Untuk Academy buat programnya bisa dilihat secara mobile, untuk sisi user dan admin, karena nanti pasti banyak pakai mobile. Di sistem itu ada tutorial install aplikasi ke sistem, dan bisa atur notifikasi juga baik iPhone ataupun Android."

Empat hasil yang diminta:

1. **Akses Academy diatur dari Team** (Kelola User di `team.eloasispadel.com`), bukan dari portal Academy.
2. **Academy enak dipakai di HP**, untuk murid dan untuk admin/coach.
3. **Tutorial pasang aplikasi** ke layar utama HP (iPhone dan Android).
4. **Notifikasi di HP** (iPhone dan Android) yang bisa diatur penggunanya.

## 2. Kondisi sekarang (diperiksa 2 Desember 2026)

| Hal | Kondisi |
| --- | --- |
| Izin Academy | Sudah ada di katalog: `academy.access`, `view`, `manage`, `teach`, `finance`, `portal` (grup "Academy"). Peran sistem **Murid Academy** (`student`) dan **Coach**. |
| Kelola User (BR-130, BR-131) | Sudah bisa mencentang modul per akun, termasuk grup Academy. Belum ada: filter/kolom khusus Academy, preset "Admin Academy", tautan akun ke data murid/coach, dan penjelasan yang mudah dimengerti untuk tiap izin Academy. |
| Tautan akun ke murid/coach | Dilakukan di portal Academy (`AcademyCatalogDialog`, prop `accounts` hanya untuk `user.manage`). `academy_students.user_id`, `academy_classes.coach_user_id`. |
| Portal Academy | Satu halaman `resources/js/pages/academy/Index.vue` (±1.600 baris) dengan `section` lewat query; navigasi di `lib/academyNavigation.ts` (versi staf dan murid). Dialog besar: Catalog (860), Operation (754), Lesson, Assessment, Calendar. Tabel lebar dan dialog berisi banyak kolom belum diuji di 360 px. |
| Host | `academy.eloasispadel.com` aktif (marker `academy-enabled`), `SESSION_DOMAIN=.eloasispadel.com` sehingga login dipakai bersama Team/HRIS. |
| PWA | Hanya HRIS: `public/hris.webmanifest` dipasang di `app.blade.php` untuk host HRIS. Belum ada service worker, belum ada manifest Team/Academy, belum ada halaman tutorial pasang. |
| Notifikasi | Notifikasi database Laravel + lonceng (`NotificationBell`, `NotificationInbox`): `MemberExpiring`, `ReservationUnpaid`, `ReportReady`. **Belum ada push ke HP.** |
| Cron / queue | `routes/console.php`: tidak ada jadwal. Cron hosting **belum diaktifkan** (keputusan pengguna sebelumnya, roadmap F5-04). `QUEUE_CONNECTION=database` tetapi tidak ada worker. |
| Server produksi | PHP 8.4.28 dengan `gmp`, `bcmath`, `openssl`, `curl`, `mbstring`, `sodium` (cukup untuk Web Push). |

## 3. Batasan teknis yang harus dipahami pengguna

- **Notifikasi di iPhone** hanya bisa bila situs **sudah dipasang ke Layar Utama** (Safari → Bagikan → Tambahkan ke Layar Utama) dan iOS **16.4 atau lebih baru**. Di Safari biasa (tanpa dipasang) iPhone tidak bisa menerima notifikasi web. Karena itu tutorial pasang (fase A4) wajib selesai sebelum notifikasi (A5).
- **Android** (Chrome, Samsung Internet, Edge) bisa menerima notifikasi dari browser biasa, tetapi tetap disarankan dipasang.
- Notifikasi web tidak butuh App Store/Play Store. Ikon dan nama di layar utama memakai logo El Oasis.
- **Pengingat terjadwal** (misalnya "kelas besok jam 07.00", "paket tinggal 1 sesi") membutuhkan **cron** di hosting. Tanpa cron, hanya notifikasi yang terjadi saat ada tindakan (kelas dibatalkan, evaluasi baru, pembayaran dicatat) yang bisa dikirim. Pengingat terjadwal dibuat di fase terpisah (A6) setelah pengguna setuju mengaktifkan cron.
- Pengiriman push dilakukan **setelah respons** (`dispatch(...)->afterResponse()` / `defer`) supaya tidak memperlambat halaman dan tidak bergantung pada worker queue.

## 4. Keputusan yang diusulkan (bisa diubah pengguna, lihat §8)

| Hal | Usulan |
| --- | --- |
| Tempat mengatur akses Academy | Hanya di **Team → Kelola User**. Portal Academy tidak lagi menampilkan daftar akun; tombol "Tautkan akun" di Academy diganti tautan "Atur di Team". |
| Satu aplikasi atau beberapa | **Tiga aplikasi terpisah** (keputusan pengguna): "El Oasis Team", "El Oasis Academy", "El Oasis Absensi". Tiap host punya manifest dan ikon sendiri; service worker sama. **Logo tetap logo El Oasis**; yang dibedakan hanya warna latar ikon (lihat A4 butir 2). |
| Library push | `minishlink/web-push` (PHP, VAPID). Satu dependency baru, disetujui di plan ini. Kunci VAPID di `.env` produksi (`VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`), tidak di repo. |
| Notifikasi bawaan | Aktif untuk kejadian penting (lihat A5). Pengguna bisa mematikan per kategori dan per perangkat. |
| Data offline | Tidak ada. Service worker hanya untuk push, ikon, dan halaman "Tidak ada koneksi". Data tetap selalu dari server (menghindari data basi/salah). |

## 5. Aturan untuk pelaksana (Sonnet)

- Ikuti `CLAUDE.md`/`AGENTS.md`: branch + PR per fase, **jangan merge**, teks UI Bahasa Indonesia, kode Bahasa Inggris, uang integer Rupiah, logika di Action/Service, cek **izin** bukan nama peran (ADR-014), mutasi penting ke activity log, jangan ubah `resources/js/components/ui/`, ikon hanya `@lucide/vue`.
- Dependency baru hanya `minishlink/web-push` (fase A5). Tidak menambah library frontend; service worker ditulis tangan (`public/sw.js`), bukan plugin Vite.
- Data yang tidak boleh dilihat suatu izin tidak dikirim ke halaman (bukan sekadar disembunyikan di Vue). Murid hanya menerima data dirinya.
- Cek di browser **360, 390, 768, 1366 px** untuk akun: Owner, admin Academy, coach, murid. Tanpa scroll samping halaman; tombol minimal 40 px tinggi; dialog di HP tampil layar penuh dengan tombol simpan tetap terlihat.
- Sebelum PR: Pint, PHPStan, Pest penuh, `npm run check`, `npm run types:check`, `npm test`, `npm run build`. Perbarui docs 04 (BR baru), 05, 07, 09 (ADR baru) dan status di dokumen ini.
- Uji di HP nyata (iPhone dan Android) hanya di fase A7, setelah pengguna menyetujui deploy.
- Nomor BR/ADR: lanjutkan dari yang terakhir di 04/09 saat fase dikerjakan (saat plan dibuat: BR-131, ADR-086).

## 6. Fase

| Fase | Isi | Ukuran | Bergantung |
| --- | --- | --- | --- |
| A1 | Akses Academy di Kelola User (Team) — **selesai, menunggu merge** (PR A1) | sedang | — |
| A2 | Academy di HP: sisi murid — **selesai, menunggu merge** | sedang | — |
| A3 | Academy di HP: sisi admin dan coach | besar (boleh dipecah A3a/A3b) | A2 (pola komponen) |
| A4 | PWA + halaman tutorial pasang aplikasi — **implementasi lokal** | sedang | — |
| A5 | Notifikasi push + pengaturan notifikasi | besar | A4 |
| A6 | ~~Pengingat terjadwal (butuh cron)~~ **dibatalkan pengguna** | — | — |
| A7 | Deploy, pasang kunci VAPID, uji di iPhone dan Android | kecil | A1–A5 di-merge |

A1, A2, A4 tidak saling bergantung dan boleh dikerjakan berurutan dalam urutan apa pun.

### A1 — Akses Academy dari Team

Tujuan: semua pengaturan siapa boleh apa di Academy dilakukan di `team.eloasispadel.com/users`.

1. **Kelola User**
   - Filter jenis akun ditambah **"Akun Academy"** (punya `academy.access`). Kolom "Bisa buka" sudah menampilkan Academy; tambahkan label peran Academy di baris: *Murid*, *Coach*, *Admin Academy*, *Keuangan Academy* (diturunkan dari izin, bukan nama peran).
   - Di form Ubah, grup **Academy** diberi penjelasan singkat per izin dalam bahasa sehari-hari (misalnya `academy.teach` → "Absen & nilai kelas yang ia ajar").
   - Tombol cepat di grup Academy: **Murid**, **Coach**, **Admin Academy** yang mencentang kombinasi izin yang sesuai (dari `Permissions::defaultsFor('student'|'coach')` dan satu set baru "admin academy": `academy.access, view, manage, teach, finance`). Hanya mengubah centang; tetap disimpan lewat BR-130.
   - Bagian baru **"Tautan Academy"** di form Ubah (hanya `user.manage`):
     - Bila akun punya `academy.portal`: pilih **data murid** (`academy_students`) yang ditautkan ke akun ini (`user_id`). Satu murid hanya satu akun.
     - Bila akun punya `academy.teach`: tampilkan kelas yang ia ajar (read-only, dari `academy_classes.coach_user_id`) dan tautan ke Academy untuk mengubah coach kelas.
   - Action baru `LinkAcademyStudentAccount` (validasi, lock, activity log), dipakai Team. Endpoint di `UserController` atau controller kecil `UserAcademyLinkController` di bawah `can:user.manage`.
2. **Portal Academy**
   - Hapus prop `accounts` dan UI pilih akun dari `AcademyCatalogDialog`/`AcademyWorkspace`. Ganti dengan teks "Akun login murid diatur di Team → Kelola User" + tombol (`config('academy.team_url')`) bila pengguna punya `user.manage`.
   - Tambah murid dari Academy tetap bisa tanpa akun; akun dibuat dan ditautkan dari Team.
3. **Membuat akun murid cepat dari Team**: di Kelola User, "Tambah user" dengan preset **Murid** menampilkan pilihan "Tautkan ke murid" (daftar murid tanpa akun). Username diusulkan dari nama murid; password kosong = password default (BR-131).
4. Test Pest: preset tidak melewati batas izin, tautan murid unik, Academy tidak lagi mengirim daftar akun, murid tanpa `academy.portal` tidak melihat portal.

### A2 — Academy di HP: sisi murid

Tujuan: murid membuka `academy.eloasispadel.com` di HP dan semua yang ia perlukan terlihat tanpa zoom/geser.

1. **Navigasi bawah** (bottom tab bar) khusus layar < 768 px untuk murid: *Beranda*, *Jadwal*, *Progres*, *Main*, *Akun*. Sidebar tetap untuk layar lebar. Komponen baru `components/app/academy/AcademyBottomNav.vue`; jangan ubah `components/ui`.
2. **Beranda murid**: kartu "Kelas berikutnya" (hari, jam, lapangan, coach), sisa sesi paket + masa berlaku, status pembayaran, evaluasi terbaru. Semua angka dihitung server (`AcademyWorkspace`), bukan di Vue.
3. **Jadwal**: daftar per hari (agenda), bukan kalender bulan, di layar sempit. `AcademyCalendar` tetap untuk layar lebar.
4. **Progres**: grafik rating dan aspek evaluasi muat 360 px; tabel nilai jadi kartu.
5. **Main/Partner & Turnamen**: kartu bertumpuk, tombol daftar tetap terlihat.
6. Dialog yang dibuka murid tampil layar penuh di HP (pola `FormSheet` dari plan 26 bila sudah ada, kalau belum buat `ResponsiveDialog` di `components/app`).
7. Cek: 360/390 px akun murid demo (`student@eloasis.test`), data kosong dan data banyak. Test Pest untuk data baru di Beranda murid.

### A3 — Academy di HP: sisi admin dan coach

Tujuan: admin dan coach bisa bekerja dari HP, terutama **absensi kelas** dan **evaluasi** di lapangan.

1. **Navigasi**: di < 768 px, sidebar staf jadi bottom bar 4 item utama (*Hari ini*, *Jadwal*, *Murid*, *Lainnya*) + lembar "Lainnya" untuk sisa section (Kelas & Siklus, Permintaan, Evaluasi, Performa, Event, Paket, Program, Pengaturan).
2. **Hari ini (coach)**: daftar sesi hari ini yang ia ajar; satu ketuk membuka **absensi cepat**: daftar murid dengan tombol besar Hadir / Izin / Tidak hadir, simpan sekali. Gunakan endpoint absensi yang sudah ada (`AcademyController::action`), tidak membuat aturan baru.
3. **Evaluasi**: `AcademyAssessmentDialog` jadi langkah per aspek (satu aspek per layar di HP) dengan slider/tombol nilai besar.
4. **Tabel → kartu** di < 640 px untuk: Murid, Kelas & Siklus, Permintaan masuk, Paket & Pembayaran, Performa, Turnamen (klasemen tetap tabel ringkas yang bisa digeser **di dalam kartunya**, bukan halaman).
5. **Dialog besar** (`AcademyCatalogDialog`, `AcademyOperationDialog`, `AcademyLessonDialog`, `SharedEventDialog`): layar penuh di HP, bagian-bagian dilipat (accordion), tombol Simpan menempel di bawah.
6. Pecah `pages/academy/Index.vue` per section ke `components/app/academy/sections/*.vue` **hanya bila** diperlukan untuk menjaga ukuran file; perilaku harus sama (test yang ada tetap lulus).
7. Cek: 360/390/768/1366 px dengan Owner, admin Academy, coach demo (`academy-coach@eloasis.test`).

### A4 — PWA dan tutorial pasang aplikasi

1. **Manifest per host** (`public/team.webmanifest`, `public/academy.webmanifest`, `hris.webmanifest` yang sudah ada): `name`, `short_name`, `start_url`, `scope`, `display: standalone`, warna, ikon 192/512 + **maskable**, `id` unik per host. `app.blade.php` memilih manifest dan `apple-touch-icon` sesuai host (pakai `HrisPortal`/`AcademyPortal`/config yang sudah ada).
2. **Ikon** (keputusan pengguna: logo tetap El Oasis, warna latar disesuaikan per aplikasi). Gaya contoh dari pengguna: kotak membulat (squircle) dengan **latar gradasi satu warna yang pekat + efek halus** (kilau lembut, garis tipis, titik kecil), logo dengan warna asli di tengah pada panel terang, tanpa teks (revisi pengguna). Hanya warna latar yang berbeda antar aplikasi:

   | Aplikasi | Warna latar (usulan, boleh disetel di browser) | Logo |
   | --- | --- | --- |
   | Team | biru tua → teal (turunan `--brand-dark` #0b2540 dan `--primary` #17a2b8) | logo El Oasis warna asli |
   | Academy | hijau tua → hijau zamrud (turunan `--brand-deep` #0b3d2e) | logo El Oasis warna asli |
   | Absensi | biru laut/indigo gelap agar mudah dibedakan dari dua lainnya | logo El Oasis warna asli |

   Siapkan per aplikasi: `icon-192.png`, `icon-512.png`, `icon-maskable-512.png` (logo di zona aman 80% tengah), `apple-touch-icon-180.png` (iOS membulatkan sendiri, jadi latar penuh tanpa sudut transparan). Buat dari logo yang sudah ada di `public/images/brand/` (`el-oasis-icon.png`) dengan `node scripts/pwa-icons.mjs` setelah `npm ci` agar bisa dibuat ulang; **jangan memakai gambar kapal/logo contoh milik proyek lain**, contoh hanya acuan gaya. Tampilkan ketiga ikon ke pengguna (screenshot di HTML preview) dan minta persetujuan warna sebelum PR dibuat.
3. **Service worker** `public/sw.js` (ditulis tangan, scope `/`): `install`/`activate` minimal, halaman offline sederhana `public/offline.html`, **tanpa cache data aplikasi**. Handler `push` dan `notificationclick` disiapkan kosong di sini, diisi di A5. Didaftarkan dari `resources/js/app.ts` hanya di produksi/HTTPS dan loopback.
4. **Halaman tutorial** `/install` (route publik di ketiga host, juga tautan di menu akun dan di halaman login):
   - Deteksi perangkat: iPhone/iPad Safari, iPhone non-Safari (arahkan buka di Safari), Android Chrome/Samsung, desktop.
   - Android/desktop Chrome: tombol **Pasang aplikasi** memakai `beforeinstallprompt`; bila tidak tersedia, langkah manual (menu ⋮ → Instal aplikasi / Tambahkan ke layar utama).
   - iPhone: langkah bergambar (Bagikan → Tambahkan ke Layar Utama → Tambah), catatan iOS 16.4+ untuk notifikasi.
   - Bila sudah berjalan sebagai aplikasi (`display-mode: standalone`), tampilkan "Aplikasi sudah terpasang" dan tombol ke Pengaturan notifikasi ketika halaman pengaturannya tersedia (A5).
   - Gambar langkah dibuat sebagai ilustrasi sederhana (SVG/HTML), bukan tangkapan layar merek lain.
5. **Banner ajakan** sekali per perangkat (simpan di `localStorage` dengan try/catch) di Academy dan HRIS untuk HP yang belum memasang: "Pasang El Oasis Academy di HP Anda" → `/install`. Bisa ditutup.
6. Test: Pest untuk route `/install` dan manifest per host; Vitest untuk fungsi deteksi perangkat.

### A5 — Notifikasi push dan pengaturannya

1. **Backend**
   - `composer require minishlink/web-push`. Config `config/webpush.php` membaca `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` (`mailto:` alamat klub). Perintah `php artisan webpush:vapid` untuk membuat pasangan kunci (output sekali, tidak disimpan di repo).
   - Tabel `push_subscriptions`: `user_id`, `endpoint` (unik), `public_key`, `auth_token`, `content_encoding`, `user_agent`, `device_label` (misalnya "iPhone · Safari"), `host` (team/academy/hris), `last_used_at`, `failed_at`.
   - Tabel atau kolom JSON `notification_preferences` per user: kategori → aktif/tidak.
   - Channel notifikasi Laravel `WebPushChannel` (`app/Notifications/Channels`), dipakai lewat `via()` bersama `database`. Kirim `afterResponse`; endpoint yang membalas 404/410 dihapus otomatis.
   - Endpoint (auth): simpan/hapus subscription, simpan preferensi, kirim **notifikasi uji** ke perangkat sendiri.
2. **Kategori dan kejadian** (setiap kirim dicek izin penerima dan preferensinya):

   | Kategori | Penerima | Kejadian (saat tindakan terjadi) |
   | --- | --- | --- |
   | Jadwal kelas | murid kelas itu, coach | sesi dibatalkan, dipindah jam/lapangan, sesi pengganti dibuat |
   | Evaluasi | murid | evaluasi baru disimpan |
   | Paket & pembayaran | murid; admin `academy.finance` | pembayaran dicatat, paket habis (sisa 0) |
   | Event & turnamen | murid/peserta | pendaftaran dibuka, jadwal laga/hasil keluar |
   | Permintaan masuk | admin `academy.manage` | pendaftaran/permintaan baru dari website |
   | Absensi (HRIS) | admin `attendance.manage` | absen menunggu persetujuan; karyawan: absen disetujui/ditolak |
   | Operasional Team | sesuai izin notifikasi yang sudah ada | `MemberExpiring`, `ReservationUnpaid`, `ReportReady` ikut dikirim push |

   Pelaksana mencari titik pemicu di Action/Service yang sudah ada; tidak mengubah aturan bisnisnya.
3. **Halaman Pengaturan → Notifikasi** (di ketiga host, `settings/notifications`):
   - Status perangkat ini: belum diizinkan / diizinkan / diblokir, dengan langkah membuka blokir di iPhone dan Android.
   - Tombol **Aktifkan notifikasi di HP ini** (meminta izin hanya setelah tombol ditekan, aturan Safari) dan **Kirim notifikasi uji**.
   - Bila iPhone dan belum dipasang: tampilkan pesan + tautan `/install` alih-alih tombol.
   - Daftar perangkat terdaftar (nama perangkat, terakhir dipakai, hapus).
   - Sakelar per kategori (hanya kategori yang relevan dengan izin akun).
4. **Service worker**: `push` menampilkan judul, isi, ikon, badge, `data.url`; `notificationclick` membuka/fokus tab ke `data.url` di host yang benar.
5. Test: Pest dengan fake channel (subscription disimpan, preferensi dihormati, penerima sesuai izin, endpoint 410 dihapus); Vitest untuk helper status izin.

### A6 — Pengingat terjadwal (butuh cron) — DIBATALKAN

Pengguna memutuskan tidak perlu (§8). Isi di bawah hanya arsip; **jangan dikerjakan**. Semula hanya bila pengguna setuju mengaktifkan cron cPanel `* * * * * php artisan schedule:run`.

- Jadwal di `routes/console.php`: pengingat kelas H-1 jam 19.00 dan 2 jam sebelum kelas; paket sisa 1 sesi atau habis masa berlaku dalam 7 hari; member hampir habis (sudah ada notifikasinya) dikirim harian 08.00.
- Idempoten: tabel kecil `sent_reminders` (jenis, rujukan, tanggal) supaya tidak terkirim dua kali.
- Panduan aktivasi cron di dokumen hosting + cara mematikan.

### A7 — Deploy dan uji di HP nyata

1. Setelah A1–A5 di-merge atas perintah pengguna: buat kunci VAPID di server (`php artisan webpush:vapid`), simpan di `.env` produksi (salin `.env` lama ke `storage/app/env-before-<timestamp>` izin 0600), `php artisan config:cache` lewat deploy.
2. Uji di **iPhone** (iOS ≥ 16.4, Safari): buka Academy → `/install` → Tambahkan ke Layar Utama → buka dari ikon → Pengaturan → Aktifkan notifikasi → Kirim uji → batalkan satu sesi kelas demo/uji dan pastikan notifikasi muncul.
3. Uji di **Android** (Chrome): Pasang aplikasi lewat tombol → izinkan notifikasi → uji yang sama.
4. Catat hasil (perangkat, versi OS, berhasil/tidak, waktu tiba) di dokumen ini.

## 7. Risiko

| Risiko | Penanganan |
| --- | --- |
| iPhone tidak menerima notifikasi karena belum dipasang/iOS lama | Halaman Notifikasi menjelaskan syaratnya; tutorial pasang muncul otomatis. |
| Hosting memblokir koneksi keluar ke server push Apple/Google | Uji dulu di A7 dengan "Kirim notifikasi uji"; bila gagal, catat dan hubungi hosting. Ujinya bisa dilakukan sebelum A5 di-merge dengan skrip kecil `curl` dari server. |
| Tanpa worker, kirim push memperlambat | Kirim setelah respons; batasi per kejadian; hapus endpoint mati. |
| Service worker menyimpan versi lama | Tidak ada cache aplikasi; `skipWaiting` + `clients.claim`; versi di nama cache halaman offline saja. |
| Halaman Academy terlalu besar untuk diubah sekaligus | A3 boleh dipecah per section; test yang ada wajib tetap lulus. |

## 8. Keputusan pengguna (2 Desember 2026)

1. **Pengingat terjadwal / cron (A6)**: **tidak perlu**. Fase A6 dibatalkan; tidak ada jadwal atau cron. Hanya notifikasi yang dipicu tindakan (A5). Hapus A6 dari urutan dan jangan membuat jadwal di `routes/console.php`.
2. **Tiga aplikasi, logo tetap El Oasis, warna latar berbeda** per aplikasi (lihat A4 butir 2).
3. **Kategori notifikasi** di A5: **setuju seperti tabel** (tanpa tambahan).
4. **Urutan**: **A1 → A2 → A4 → A5 → A3 → A7**, disetujui.

## 9. Prompt untuk pelaksana (Sonnet, per fase)

> Kerjakan fase **A\<n\>** dari `docs/27-academy-mobile-akses-notifikasi-plan.md` di branch baru dari `main` terbaru. Ikuti §5 "Aturan untuk pelaksana" dan isi fase itu saja. Logika di Action/Service dengan test Pest; data yang tidak boleh dilihat tidak dikirim ke halaman. Cek di browser 360/390/768/1366 px dengan akun yang disebut di fase itu (server demo `--env=demo`). Jalankan Pint, PHPStan, Pest penuh, `npm run check`, `types:check`, `npm test`, `build`. Perbarui 04/05/07/09 dan status fase di dokumen 27. Buat satu PR, tautkan, laporkan ke pengguna dalam Bahasa Indonesia, **jangan merge atau deploy**.
