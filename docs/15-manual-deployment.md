# 15 — Deploy manual ke team.eloasispadel.com

> Pilihan terbaru pengguna menggantikan deploy manual dengan deploy otomatis setelah merge tanpa ZIP. Lihat [docs/17](17-auto-deployment.md). Panduan ini dipertahankan sebagai alternatif dan catatan pemasangan awal.

Pilihan pengguna: **GitHub Actions → Run workflow**. Terminal cPanel ternyata tersedia dan sudah dikonfirmasi; tidak memerlukan Git/Node di hosting. Workflow `.github/workflows/deploy-team.yml` hanya dipicu manual. Default `deploy=false`: menjalankan gerbang kualitas, memasang vendor production di runner, lalu menyediakan artifact ZIP selama 7 hari. `deploy=true` mengunggah melalui FTPS, hanya dari branch `main`. Mode upload default **zip**: ZIP privat untuk diekstrak melalui Terminal; opsi **files** mempertahankan penyalinan file langsung. Tidak ada deploy otomatis saat push.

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
2. Tinjau isi ZIP dan selesaikan persiapan server. Untuk deploy pertama, jalankan lagi dengan kotak unggah dicentang dan upload_mode **zip**. ZIP diunggah ke folder privat `eloasis-team/releases/<12 karakter awal SHA-256 ZIP>/team-release.zip`; path dan checksum lengkap tercetak di step upload. Rilis dibangun dari commit pilihan pada run tersebut; cocokkan commit sebelum menjalankan.
3. Periksa status setiap step. Unggah selesai belum berarti migrasi/setup aplikasi selesai. Ikuti bagian berikut, lalu uji HTTPS/login/booking/export.

Uploader memvalidasi checksum dan seluruh daftar file sebelum koneksi. Pada mode zip, seluruh entri ZIP juga dicocokkan dengan snapshot manifest; file tambahan/hilang/berubah, path traversal dan symlink ditolak. Hanya ZIP privat yang ditulis: belum mengekstrak, mengaktifkan kode atau mengubah file publik. Tidak menghapus file remote. `.env`, cache runtime, seluruh storage, uploads dan backup tidak dimasukkan sebagai file rilis; direktori runtime dalam ZIP kosong. Pada mode files, file privat disalin dahulu lalu publik; transfer bukan pergantian rilis atomik dan file usang tidak dihapus otomatis.

Setelah ZIP terunggah, melalui Terminal cPanel masuk ke folder rilis yang tercetak, cocokkan `sha256sum team-release.zip` dengan checksum workflow, lalu jalankan `unzip -tq team-release.zip`. Jika keduanya benar, ekstrak ke subfolder rilis baru dengan `unzip -nq team-release.zip -d extracted`. Salin isi `extracted/private/.` ke `/home/howy8856/eloasis-team/` dan isi `extracted/public/.` ke `/home/howy8856/public_html/team.eloasispadel.com/` (bukan folder private/public pembungkusnya). Penyalinan mempertahankan .env/runtime/uploads karena tidak ada file tersebut dalam rilis. Jangan ekstrak seluruh ZIP langsung ke public_html. Upgrade tetap memerlukan backup dan maintenance; ZIP dan staging rilis tidak dibersihkan tanpa persetujuan.

Unggahan pertama sudah berhasil: [run 43183732671](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43183732671), rilis `56a90c570bb0`, checksum lengkap `56a90c570bb0799029d161410000be2f2bc99e61abb4f612eeff584ac79e6477`. Belum diekstrak atau dipasang. Untuk pemasangan awal, salin private dahulu, lakukan key/migrasi/master/provisioning Owner melalui Terminal, baru salin public agar web tidak diaktifkan sebelum setup. Tetap simpan .env yang dibuat pengguna, jangan menyalin .env lokal/test. Pipeline lulus 433 Pest dan seluruh gerbang pada PHP 8.4; CI matrix 8.3/8.4 juga hijau.

## 3. Environment dan Artisan tanpa Terminal

**Hasil pemeriksaan akun ini:** Terminal cPanel tersedia. `php -v` menunjukkan PHP CLI 8.4.27; daftar modul pengguna mencakup seluruh ekstensi yang dibutuhkan dan `memory_limit=256M`. Gunakan `php artisan ...` melalui Terminal setelah source tersedia. Section cron sementara di bawah adalah alternatif untuk hosting tanpa Terminal, bukan keharusan pada akun ini. Pengguna menunda cron rutin: pengingat, pemrosesan antrean Excel, dan backup terjadwal tidak diaktifkan dulu; pembuatan key/migrasi/setup awal tetap dijalankan sekali.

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

### Owner awal saat Tinker tidak tersedia

EssentialDataSeeder sudah dikonfirmasi DONE di Terminal pengguna. Percobaan `php artisan tinker` gagal karena `shell_exec` dinonaktifkan hosting; tidak mengaktifkan fungsi tersebut atau mengubah pengamanan hosting. Gunakan [blok Bash setup Owner](../scripts/bootstrap-owner-cli.sh) melalui Terminal biasa (prompt `$`, bukan PsySH `>`): salin seluruh isi blok dan tempel utuh, lalu isi nama/email/password/konfirmasi saat diminta. Alternatif bila file sudah diunggah ke folder privat: `bash /home/howy8856/eloasis-team/bootstrap-owner-cli.sh`.

Blok memakai `read -s` milik Bash untuk menyembunyikan password, lalu PHP CLI langsung bootstrap Laravel. Nilai kredensial diteruskan lewat environment subshell sementara, bukan literal command/history atau file; environment berakhir setelah blok selesai. Validasi mengikuti password rules aplikasi, nama/email, dan konfirmasi; hanya untuk database yang belum memiliki akun. Pembuatan awal + penetapan role via SaveUser dilakukan dalam satu transaksi, password hashed oleh model dan role dicatat activity. Tidak membaca atau mengganti password akun yang sudah ada. Setelah berhasil, akun berikutnya dikelola melalui UI.

Verifikasi lokal: operasi pembuatan diuji di el_oasis_test dengan shell_exec dinonaktifkan dan transaksi luar di-rollback; Owner aktif/role/hash serta guard pengulangan terverifikasi. Sintaks Bash/PHP diperiksa. Tidak membuat akun di development atau hosting dari agent; input dan eksekusi production dilakukan pengguna. Ini helper pemasangan sekali, bukan endpoint web atau scheduler.

Pengguna sudah melaporkan `Akun Owner berhasil dibuat.` setelah menjalankan helper. Wrapper PHP cPanel memberi warning stat filename containing newline, tetapi PHP mencapai pesan sukses pascatransaksi. Tidak mengulang helper atau mengganti key. Berikutnya aktifkan public rilis dan jalankan optimize, lalu verifikasi login menggunakan kredensial yang hanya diketahui pengguna. Keberhasilan script belum menggantikan pemeriksaan HTTP/login.

`storage` dan `bootstrap/cache` harus writable oleh PHP sesuai konfigurasi ownership hosting; jangan memakai chmod 777. Verifikasi `.env`, `vendor`, `storage` dan source privat tidak dapat diakses melalui HTTP. Jangan menjalankan `storage:link` atau memindahkan seluruh source ke public_html.

## 4. Upgrade, cron dan pemeriksaan akhir

Sebelum upgrade: backup DB + uploads dan simpan di luar target unggah, pilih jadwal maintenance. Jalankan `artisan down` dan `artisan optimize:clear` lewat cron sementara, pastikan berhasil **sebelum** unggah. Setelah unggah, jalankan `migrate --force`, `optimize`, lalu `artisan up`; baca log tiap tahap. Jangan mengganti APP_KEY atau menjalankan seed demo. Pemulihan schema/data memerlukan backup yang sesuai, bukan sekadar unggah ZIP lama.

Untuk F5-04, cron permanen setiap menit:

```bash
cd /home/CPANEL_USER/eloasis-team && PHP84_CLI artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

Verifikasi job export sampai notifikasi/download, pengingat, backup harian, dan resync. Periksa `mysqldump`/`MYSQL_DUMP_PATH` sesuai [panduan backup](11-backup-operations.md). F5-05 tetap memerlukan uji restore nyata ke database terpisah. Jangan menjalankan impor riil sebelum F5-06 dan pemeriksaan angka bersama Owner.

Checklist hasil nyata yang masih diperlukan: versi PHP web/CLI + ekstensi + memori, versi DB, FTPS home mapping + TLS, DNS/SSL subdomain, migrasi, akun Owner, akses HTTP privat ditolak, aset/uploads, cron/queue, export dan backup/restore. Lulus test lokal tidak menggantikan checklist hosting tersebut.

## 5. Pembaruan F6-01 — Jadwal Lapangan

CI PHP 8.3/8.4 [43194621394](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43194621394) dan [rilis ZIP 43194621895](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43194621895) berhasil. Source aktif belum berubah. ZIP privat: `eloasis-team/releases/2473bc0eda9a/team-release.zip`; SHA-256 `2473bc0eda9a97ae77b48571837ba6f9b364a88650d9a0de286aba9f1fb34f61`.

Untuk menerapkan, salin seluruh isi [scripts/apply-schedule-update.sh](../scripts/apply-schedule-update.sh) dan tempel di Terminal cPanel saat siap maintenance singkat. Alternatif jika file helper sudah diunggah sendiri ke folder privat, jalankan dengan bash. Script memeriksa checksum dan ZIP dahulu, mengekstrak ke staging baru, memeriksa file wajib, lalu down/optimize:clear/copy/optimize/up. Tidak menjalankan migrasi, key:generate, seed atau bootstrap Owner. .env/uploads/log/backup/database tetap dipertahankan. Staging/ZIP lama tidak dihapus. Bila gagal setelah down, aplikasi tetap maintenance sampai masalah diperbaiki; kirim pesan error sebelum melanjutkan.

Setelah sukses, login memakai akun Owner pribadi, buka Jadwal Lapangan dan coba Lapangan/Tabel × Hari/Minggu/Bulan. Lakukan refresh penuh bila browser masih menampilkan aset lama. Pilihan periode hanya membaca data, tidak memerlukan cron. Pengingat/worker Excel/backup rutin tetap ditunda sesuai keputusan pengguna.
