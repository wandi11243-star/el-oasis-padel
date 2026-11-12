# 15 — Deploy manual ke team.eloasispadel.com

Pilihan pengguna: **GitHub Actions → Run workflow**, tanpa Terminal/Git di hosting. Workflow `.github/workflows/deploy-team.yml` hanya dipicu manual. Default `deploy=false`: menjalankan gerbang kualitas, memasang vendor production di runner, lalu menyediakan artifact ZIP selama 7 hari. `deploy=true` juga mengunggah melalui FTPS, hanya dari branch `main`. Tidak ada deploy otomatis saat push.

Status: pipeline disiapkan dan diuji lokal; status eksekusi GitHub terbaru dicatat pada docs/10. Belum deploy ke hosting. F5-01 sampai F5-03 tetap terbuka sampai prasyarat dan hasil nyata diverifikasi. Repository GitHub: [wandi11243-star/el-oasis-padel](https://github.com/wandi11243-star/el-oasis-padel), Private sesuai persetujuan pengguna. Workflow muncul setelah commit/push ke default branch.

Target runtime mengikuti pilihan pengguna: **PHP 8.4** hosting. CI `tests` menguji matrix 8.3/8.4; workflow deploy memakai 8.4 untuk install dependency, platform check, test dan build. Minimum Composer tetap ^8.3 dan lock tidak di-update. [CI kedua versi sudah hijau](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43176693942): 428 Pest per versi dan seluruh gerbang lulus. [Build ZIP PHP 8.4](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43176694965) sukses dengan **deploy=false**; artifact tersedia 7 hari, belum upload hosting. Runtime 8.4 lokal yang diunduh resmi ditolak Windows Code Integrity; verifikasi dilakukan melalui GitHub tanpa mengubah kebijakan keamanan lokal.

## 1. Persiapan cPanel

1. Verifikasi PHP web **dan CLI** 8.4 yang memenuhi `composer.lock`, PHP 64-bit, ekstensi pada docs/01, memori, MySQL/MariaDB, `mysqldump`, dan Cron Jobs. Konfirmasi binary PHP CLI kepada penyedia; jangan mengasumsikan `/usr/bin/php` sudah 8.4. Hak FTP harus mencakup home akun, bukan hanya `public_html`.
2. Buat subdomain `team.eloasispadel.com` dengan document root **`public_html/team.eloasispadel.com`**, terpisah dari domain utama. Aktifkan DNS dan SSL/AutoSSL, lalu verifikasi HTTPS. Tidak mengubah situs utama `eloasispadel.com`.
3. Buat database dan user database khusus, berikan hak pada database tersebut. Buat folder privat `eloasis-team` di home akun dan folder publik `public_html/team.eloasispadel.com`. Folder ini khusus aplikasi; jangan campur aplikasi lain.

Layout tetap yang digunakan uploader dan index hasil build:

```text
/home/CPANEL_USER/eloasis-team/           # app, vendor, .env, storage, bootstrap
/home/CPANEL_USER/public_html/team.eloasispadel.com/      # index.php, .htaccess, build, uploads
```

[Rumahweb membatasi document root addon/subdomain di dalam public_html](https://www.rumahweb.com/journal/cara-mengganti-document-root-addon-dan-subdomain-di-cpanel/). Karena itu source Laravel tetap privat di luar public_html, hanya isi `public/` ditempatkan pada root subdomain. Paket tidak membutuhkan symlink atau Node di hosting.

## 2. GitHub Secrets dan menjalankan workflow

Repository sudah dibuat dan diubah ke **Private** atas persetujuan pengguna. Origin mengarah ke `https://github.com/wandi11243-star/el-oasis-padel.git`. Jangan memasukkan `.env`, password, token, vendor, uploads atau dist ke commit. Awal proyek dicatat sebagai satu commit baseline karena sebelumnya seluruh sumber belum memiliki riwayat Git; task berikutnya memakai commit terpisah. Hasil push dan CI dicatat pada docs/10.

Setelah push, buka **Actions → tests**: pastikan job **PHP 8.3** dan **PHP 8.4** keduanya hijau. Bisa dipicu ulang lewat Run workflow. CI ini tidak menghubungi hosting dan tidak memerlukan FTPS secrets. Baru setelah kelulusan 8.4 terverifikasi lanjut ke build/deploy manual di bawah.

Di repository GitHub, buka **Settings → Secrets and variables → Actions → New repository secret**. Tambahkan repository secrets berikut (hanya dibaca oleh step upload manual):

| Secret | Isi |
| --- | --- |
| `FTP_HOST` | Hostname server FTP dari cPanel, tanpa protokol/port/path; sertifikat TLS harus valid untuk hostname ini |
| `FTP_USERNAME` | Akun FTP dengan root/chroot home akun yang berisi `eloasis-team` dan `public_html` |
| `FTP_PASSWORD` | Password akun FTP |

Tidak perlu memasukkan password DB atau APP_KEY ke GitHub. Jangan kirim kredensial melalui chat. Uploader menggunakan explicit FTPS port 21, TLS untuk kontrol/data dan verifikasi sertifikat; tidak menyediakan fallback FTP tanpa TLS. Pastikan penyedia mendukung akses dari GitHub runner dan passive FTP.

Workflow tidak mensyaratkan GitHub Environment agar repository Private tetap dapat dipakai tanpa fitur environment berbayar. [Dokumentasi GitHub](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments) membatasi environments pada private repository ke paket tertentu. Default build tanpa upload tidak memerlukan FTPS secrets sama sekali.

Hostname untuk akun hosting ini: **masiwang.iixcp.rumahweb.net**. Uji explicit TLS port 21 memverifikasi sertifikat hostname tersebut; ftp.howandichandra.com yang tampil di konfigurasi cPanel gagal validasi sertifikat. Jangan menonaktifkan verifikasi TLS untuk memakai hostname yang tidak cocok. Akun FTP pengguna deploy_oasis@eloasispadel.com diarahkan ke /home/howy8856 sesuai screenshot.

Sebelum upload pertama, jalankan **Actions → Check hosting FTPS (manual) → Run workflow**. Workflow memakai tiga secrets yang sama, melakukan TLS/login/listing root dan kedua direktori tujuan. Tidak membaca isi .env, menjalankan Artisan, membuat folder, upload, overwrite atau delete. Hasilnya hanya membuktikan akses baca dan pemetaan root; hak tulis serta runtime PHP/database hosting tetap perlu verifikasi terpisah.

Pemeriksaan nyata pertama [43178893650](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43178893650) berhasil pada 2026-11-12: TLS/login, root home dan akses baca kedua folder sesuai. Belum memicu deploy=true; PHP CLI/ekstensi/memori dan mekanisme Cron Jobs masih harus diverifikasi sebelum pemasangan diaktifkan.

1. **Actions → Deploy team (manual) → Run workflow**, branch `main`, biarkan kotak unggah tidak dicentang. Unduh artifact `team-release`; di dalamnya terdapat `team-release.zip` dengan `private/`, `public/`, dan manifest SHA-256. Ini belum menghubungi hosting.
2. Tinjau isi ZIP dan selesaikan persiapan server. Untuk deploy pertama, jalankan lagi dengan kotak unggah dicentang. Rilis dibangun dari commit pilihan pada run tersebut; cocokkan commit sebelum menjalankan.
3. Periksa status setiap step. Unggah selesai belum berarti migrasi/setup aplikasi selesai. Ikuti bagian berikut, lalu uji HTTPS/login/booking/export.

Uploader memvalidasi checksum dan seluruh daftar file sebelum koneksi, kemudian menulis file privat dahulu dan file publik sesudahnya. Tidak menghapus file remote. `.env`, cache runtime, seluruh storage, uploads dan backup tidak dimasukkan sebagai file rilis; direktori runtime kosong dibuat bila belum ada. File lama yang tidak digunakan tidak dibersihkan otomatis. Transfer bukan pergantian rilis atomik; koneksi gagal dapat meninggalkan sebagian file baru. Jangan membuka aplikasi sebelum run selesai dan pemeriksaan pascadeploy lulus.

## 3. Environment dan Artisan tanpa Terminal

Melalui File Manager, buat `.env` di **`/home/CPANEL_USER/eloasis-team/.env`**, tidak di root publik. Gunakan `.env.example` sebagai acuan, ganti nilai production:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://team.eloasispadel.com
APP_PUBLIC_PATH=/home/CPANEL_USER/public_html/team.eloasispadel.com
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=CPANEL_DATABASE
DB_USERNAME=CPANEL_DB_USER
DB_PASSWORD="ISI_SENDIRI"
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

Gunakan host/port database yang diberikan hosting. `APP_PUBLIC_PATH` harus path absolut aktual akun; hook bootstrap membuat path public, uploads, aset Vite dan backup konsisten untuk web/CLI, termasuk setelah config cache. Backup uploads pada layout ini masuk ZIP sebagai `team.eloasispadel.com/uploads/...`; pada layout lokal tetap `public/uploads/...`.

APP_KEY harus unik untuk production dan dipertahankan pada deploy berikutnya. Generate sekali menggunakan perintah `key:generate` di server setelah `.env` tersedia; jangan menyalin key lokal/test. SMTP/reset password diisi dengan akun email production dan diuji terpisah.

Jika tidak ada Terminal, gunakan **Cron Jobs sementara** atau minta dukungan hosting menjalankan perintah berikut dengan binary **PHP84_CLI** yang sudah dikonfirmasi. Ganti seluruh placeholder. Jalankan satu tahap, lihat log di File Manager, lalu nonaktifkan cron tahap itu sebelum lanjut. Jangan meninggalkan cron migrasi/seed/key setiap menit.

```bash
cd /home/CPANEL_USER/eloasis-team && PHP84_CLI artisan key:generate --force >> storage/logs/deploy.log 2>&1
cd /home/CPANEL_USER/eloasis-team && PHP84_CLI artisan migrate --force >> storage/logs/deploy.log 2>&1
cd /home/CPANEL_USER/eloasis-team && PHP84_CLI artisan db:seed --class=EssentialDataSeeder --force >> storage/logs/deploy.log 2>&1
cd /home/CPANEL_USER/eloasis-team && PHP84_CLI artisan optimize >> storage/logs/deploy.log 2>&1
```

Key hanya pada pemasangan pertama tanpa key. EssentialDataSeeder hanya untuk pemasangan awal/data master yang memang disetujui; jangan reset tarif/master pada upgrade. Tidak ada endpoint web untuk menjalankan Artisan. Akun demo tidak dibuat pada production; provisioning akun Owner riil adalah bagian F5-06 dan perlu diselesaikan sebelum login operasional.

`storage` dan `bootstrap/cache` harus writable oleh PHP sesuai konfigurasi ownership hosting; jangan memakai chmod 777. Verifikasi `.env`, `vendor`, `storage` dan source privat tidak dapat diakses melalui HTTP. Jangan menjalankan `storage:link` atau memindahkan seluruh source ke public_html.

## 4. Upgrade, cron dan pemeriksaan akhir

Sebelum upgrade: backup DB + uploads dan simpan di luar target unggah, pilih jadwal maintenance. Jalankan `artisan down` dan `artisan optimize:clear` lewat cron sementara, pastikan berhasil **sebelum** unggah. Setelah unggah, jalankan `migrate --force`, `optimize`, lalu `artisan up`; baca log tiap tahap. Jangan mengganti APP_KEY atau menjalankan seed demo. Pemulihan schema/data memerlukan backup yang sesuai, bukan sekadar unggah ZIP lama.

Untuk F5-04, cron permanen setiap menit:

```bash
cd /home/CPANEL_USER/eloasis-team && PHP84_CLI artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Verifikasi job export sampai notifikasi/download, pengingat, backup harian, dan resync. Periksa `mysqldump`/`MYSQL_DUMP_PATH` sesuai [panduan backup](11-backup-operations.md). F5-05 tetap memerlukan uji restore nyata ke database terpisah. Jangan menjalankan impor riil sebelum F5-06 dan pemeriksaan angka bersama Owner.

Checklist hasil nyata yang masih diperlukan: versi PHP web/CLI + ekstensi + memori, versi DB, FTPS home mapping + TLS, DNS/SSL subdomain, migrasi, akun Owner, akses HTTP privat ditolak, aset/uploads, cron/queue, export dan backup/restore. Lulus test lokal tidak menggantikan checklist hosting tersebut.
