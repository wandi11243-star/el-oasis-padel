# 19 — Mengaktifkan academy.eloasispadel.com

Implementasi disiapkan untuk review lokal dan PR. Pengguna melakukan merge. Task ini belum mengubah hosting/secrets.

## Hosting

- Source privat/.env tetap `/home/howy8856/eloasis-team`.
- Team: `/home/howy8856/public_html/team.eloasispadel.com`.
- Academy: `/home/howy8856/public_html/academy.eloasispadel.com`.
- Index hasil ReleaseBuilder mencari `dirname(__DIR__, 2).'/eloasis-team'`; dipakai di kedua folder publik. APP_PUBLIC_PATH tetap folder Team.
- Jangan membuat APP_KEY, database, users atau instalasi Laravel kedua.

## Konfigurasi sekali setelah PR siap diterapkan

1. Buat subdomain Academy di cPanel dengan document root di atas, pasang DNS/SSL dan versi PHP yang sama dengan Team. Domain harus melayani aplikasinya, bukan redirect ke Team.
2. Tambahkan ke .env privat yang sudah ada, tanpa membagikan isi .env/APP_KEY:

```dotenv
ACADEMY_HOST=academy.eloasispadel.com
ACADEMY_URL=https://academy.eloasispadel.com/academy
TEAM_URL=https://team.eloasispadel.com
SESSION_DRIVER=database
SESSION_DOMAIN=.eloasispadel.com
SESSION_COOKIE=el_oasis_shared_session
SESSION_PATH=/
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

Nama cookie baru memerlukan login sekali lagi saat aktivasi awal. Setelah itu login berlaku pada kedua subdomain. Logout dan penonaktifan akun ikut berlaku bersama. APP_KEY tidak dirotasi; pengajuan calon murid tidak membuat akun.

3. Setelah domain, SSL, .env dan folder siap, aktifkan salinan aset Academy untuk rilis berikutnya:

```bash
cd /home/howy8856/eloasis-team
test "$(realpath /home/howy8856/public_html/academy.eloasispadel.com)" = /home/howy8856/public_html/academy.eloasispadel.com
test -w /home/howy8856/public_html/academy.eloasispadel.com
touch storage/app/academy-enabled
```

Marker di luar Git/artifact. Skrip aktivasi memverifikasi path, menyalin aset publik rilis yang sama ke dua folder, migrate, seed izin/default Academy idempoten, optimize/up. Tidak menaruh source/.env di publik, tidak mereset data. Tanpa marker, hanya folder publik Team yang ditulis.

4. Merge/rilis melalui PR biasa. Untuk pembaruan manual: migrate, seed `RolesAndPermissionsSeeder` dan `AcademyDefaultsSeeder`, salin aset **artifact tervalidasi**, optimize. Jangan memakai index.php development karena path bootstrap berbeda.
5. Uji HTTPS: pengunjung Academy melihat halaman program; login dari Team, klik Buka Academy lalu kembali Team tanpa password lagi. Uji logout, nonaktif, 2FA, izin coach/portal. Cek cookie Secure/domain induk tanpa membagikan nilainya.
6. Buat kelas uji yang disetujui, cek blokir Team, lalu batalkan dari Academy. Jangan menjalankan demo seeder di produksi.

DNS/SSL/folder Academy produksi belum diperiksa/diubah. Uji browser lintas subdomain produksi dilakukan setelah konfigurasi sebenarnya tersedia. Cron yang ditunda tetap tidak diaktifkan.

## Persiapan aktivasi 13 November 2026

Pengguna meminta publikasi ke Rumahweb. SSH terverifikasi dan hosting aktif pada main eff059f. Subdomain Academy berhasil dibuat melalui cPanel UAPI beserta document root yang direncanakan. A record lokal cPanel mengarah ke 103.247.10.150; penyebaran nameserver Rumahweb masih berlangsung saat persiapan. AutoSSL sudah diminta, sertifikat HTTPS belum diklaim terbit.

Konfigurasi Academy/sesi bersama ditulis pada .env privat dengan salinan sebelumnya berizin 0600 di storage/app/academy-env-before-<timestamp>; APP_KEY/database tidak diubah. Cache konfigurasi aplikasi berjalan dipertahankan sampai deploy. Marker academy-enabled tersedia agar rilis berikut menyalin aset ke kedua folder. Tidak menjalankan migrasi atau demo seeder produksi. PR #8 menunggu CI dan merge pengguna sesuai aturan repository; belum ada aktivasi kode Academy.

## Aktivasi setelah pengguna memerintahkan merge

PR #8 di-merge atas instruksi eksplisit pengguna pada commit 431cb5c. CI PR PHP 8.3/8.4 hijau (528 Pest/3340 assertions dan 18 Vitest). Run deploy 43390640219 lulus tes/build/transfer/migrasi/seed izin, lalu gagal pada AcademyDefaultsSeeder karena ReleaseBuilder hanya menyalin PHP dari database dan melewatkan JSON bawaan. Maintenance dipertahankan oleh workflow sesuai desain.

Pemulihan terarah: JSON yang identik dengan commit rilis disalin ke database/data privat, AcademyDefaultsSeeder dijalankan sukses, optimize/up sukses dan active-release dicatat. Tidak rollback/reset/seed demo. Semua migrasi baru sudah diterapkan. Kedua domain kembali melayani HTTPS; Academy root menuju /academy/start dan Team /login merespons 200. Workflow historis tetap merah; pemulihan dilakukan melalui SSH, bukan klaim workflow sukses.

Backup pra-migrasi berhasil melalui mysqldump shell ke storage/app/before-academy-431cb5c.sql berizin privat. Perintah backup aplikasi gagal karena proc_open tidak tersedia; kredensial opsi sementara untuk dump langsung sudah dihapus. Jadwal backup/cron tidak diaktifkan.

Perbaikan permanen ReleaseBuilder mengizinkan tepat database/data/academy-defaults.json, tetap menolak backup SQL/JSON lain; regression test paket ditambah. Sepuluh test deployment/30 assertions, Pint dan PHPStan lulus lokal.

## Pembatasan hostname (F6-19)

EnsureAcademyHost menolak host Team untuk portal GET maupun endpoint mutasi /academy, termasuk Owner, dan berjalan sebelum Authenticate melalui priority contract AuthenticatesRequests Laravel. Host kanonis tetap memerlukan auth dan academy.access/can granular. Promosi lama academy/start/apply juga ditolak di Team; host website utama hanya diperbolehkan untuk rute publik itu setelah website.enabled. Form website memakai academy-enquiries agar tidak mengekspos portal di host utama. Tautan switch, intended login dan landing murid menunjuk Academy; cookies/DB tetap bersama. Local/testing/demo mengizinkan loopback untuk mempertahankan preview. Tidak mengubah DNS, APP_KEY, database atau cookie domain.

Pipeline deploy pertama F6-19 (43401732060) berhenti di tes, sebelum SSH/hosting, karena APP_URL pada workflow adalah host Team. Sepuluh tes lama masih memakai URL relatif/route default dan dengan benar ditolak host gate. Tes Academy sekarang menetapkan root URL kanonis Academy secara eksplisit; tes form publik memakai academy-enquiries. Reproduksi lokal dengan APP_URL=https://team.eloasispadel.com: 80 tes/467 assertions lulus. Aturan produksi tidak dilonggarkan untuk menyelesaikan tes.
