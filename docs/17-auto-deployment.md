# 17 — Deploy otomatis setelah merge

Pilihan terbaru pengguna: **PR → review → merge main → pemeriksaan → website diperbarui otomatis**. Menggantikan deploy ZIP/Terminal sebagai alur utama setelah akses SSH berhasil diuji. Tidak mengaktifkan auto-merge PR.

## Konfigurasi sekali

Menu SSH Access tersedia dan koneksi GitHub runner sudah lulus pada [run 43238902794](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43238902794) (SSH/SFTP/runtime/folder, tanpa mutasi). [Rumahweb mendokumentasikan port 2223](https://www.rumahweb.com/journal/cara-menggunakan-ssh-di-hosting/); verifikasi bila paket/akun memakai port berbeda. Host server yang sebelumnya terverifikasi FTPS: `masiwang.iixcp.rumahweb.net`. Nama akun SSH adalah `howy8856`, bukan username FTP `deploy_oasis@...`.

1. Buat kunci khusus deploy di komputer pribadi dengan `ssh-keygen -t ed25519 -f ~/.ssh/eloasis_actions -C eloasis-github-actions`. Pilih passphrase kosong untuk kunci khusus automation ini, simpan private key hanya di komputer/GitHub Secrets. Jangan menimpa kunci yang sudah ada. Jangan kirim private key/password ke chat atau commit.
2. Salin isi file `.pub` ke **cPanel → SSH Access → Manage SSH Keys → Import Key**, bagian public key saja; kemudian **Manage → Authorize**. [Panduan cPanel](https://docs.cpanel.net/cpanel/security/ssh-access/).
3. Uji koneksi dari komputer pribadi: `ssh -p 2223 -i ~/.ssh/eloasis_actions howy8856@masiwang.iixcp.rumahweb.net`. Verifikasi fingerprint server melalui Terminal cPanel sebelum menyetujui koneksi pertama. Jangan mengisi known_hosts dari hasil keyscan yang belum diverifikasi atau mematikan StrictHostKeyChecking.
4. Setelah login, periksa `php -v`, `command -v cp`, `command -v tar`, `command -v flock` dan kedua folder aplikasi. PHP CLI minimal 8.4, cp, tar dan flock harus tersedia. Tidak perlu Node/Git/Composer di hosting. SFTP harus tersedia; tidak membutuhkan rsync atau perubahan paket hosting. Adanya Terminal saja belum membuktikan akses remote.
5. Tambahkan **repository secrets** pada Settings → Secrets and variables → Actions:

| Secret | Nilai |
| --- | --- |
| `SSH_HOST` | `masiwang.iixcp.rumahweb.net` setelah diverifikasi |
| `SSH_PORT` | `2223` setelah diverifikasi |
| `SSH_USERNAME` | `howy8856` |
| `SSH_PRIVATE_KEY` | Seluruh isi private key khusus deploy, termasuk header/footer |
| `SSH_KNOWN_HOSTS` | Baris host yang sudah diverifikasi dari known_hosts; untuk port nonstandar berbentuk `[masiwang.iixcp.rumahweb.net]:2223 tipe-key key` |

Tidak perlu menambahkan DB password atau APP_KEY ke GitHub. Kunci ini memperoleh akses akun cPanel; gunakan khusus repository Private dan cabut public key di cPanel jika akses harus dihentikan. FTP secrets lama boleh tetap ada untuk alternatif manual.

## Apa yang terjadi setelah merge

`deploy-team-auto.yml` hanya berjalan pada push main atau Run workflow (main). Test Pest/Pint/PHPStan, lint/types/Vitest/build memakai PHP 8.4 dan database CI terisolasi. Tidak menghubungi database hosting selama test. Script SSH juga diperiksa ShellCheck di CI PR.

Runner memasang vendor production dan memanggil ReleaseBuilder `--no-archive`. Allowlist/checksum yang sama dengan pipeline lama tetap dipakai, tanpa membuat ZIP. `.env`, cache, storage, database dump, uploads dan dev dependencies tidak ikut rilis. Commit yang sudah digantikan main terbaru ditolak sebelum transfer. Workflow manual/otomatis berbagi concurrency group dan tidak dibatalkan di tengah deploy.

SSH memakai private key, BatchMode, dan **StrictHostKeyChecking=yes** dengan known_hosts yang dipin. Preflight memeriksa akun/path/runtime/tools sebelum menulis staging privat `eloasis-team/releases/<commit>-<run>-<attempt>`. Receiver kecil dikirim sekali melalui SCP, lalu seluruh rilis dialirkan sebagai tar melalui satu koneksi SSH terkompresi langsung ke staging. Tidak ada file ZIP/tar yang dibuat di runner atau hosting. Manifest divalidasi setelah aliran selesai sebelum maintenance. Aktivasi menggunakan flock agar tidak bersamaan, menolak jika aplikasi sudah maintenance, lalu:

1. `php artisan down` dan `optimize:clear`.
2. Salin file privat/publik dengan cp -R tanpa delete; storage/cache runtime tidak ditimpa. Aset lama dipertahankan untuk tab browser yang belum refresh.
3. `php artisan migrate --force`, `optimize`, `up`.
4. Catat release ID privat dan probe HTTPS `/login` dari runner.

Website dapat menampilkan maintenance sebentar saat aktivasi. Tidak ada seed/key generation, reset database, cleanup release, cron, Supervisor, Node, ZIP atau symlink dalam alur ini. Migrasi baru harus aman untuk data dan direview di PR; perubahan destruktif tetap memerlukan izin pengguna serta rencana backup/pemulihan tersendiri. Backup terjadwal belum diaktifkan sesuai pilihan sebelumnya.

## Jika gagal

- Test/build/SSH/preflight/transfer/manifest gagal: aktivasi belum dimulai, website lama tetap digunakan.
- Gagal setelah maintenance: workflow merah dan maintenance dipertahankan agar kode parsial tidak dibuka. Periksa langkah error, selesaikan penyebab melalui PR atau intervensi terarah. Jangan menjalankan `up` secara membabi buta.
- Probe login gagal setelah `up`: status deploy gagal; periksa runtime/log/HTTP. Probe hanya membuktikan halaman login merespons, bukan seluruh operasi bisnis atau login Owner.
- Penyalinan bukan pergantian rilis atomik. Tidak ada rollback otomatis atau migrasi rollback otomatis; staging/arsip lama tidak dihapus. Restore kode/DB membutuhkan pemeriksaan kompatibilitas.
- Secrets belum lengkap: workflow gagal sebelum menulis ke hosting, tanpa fallback FTP/HTTP artisan endpoint.

## Status verifikasi

Implementasi diajukan melalui PR #2. Public key sudah Authorized. Fingerprint ED25519 dicocokkan dengan hasil Terminal cPanel pengguna; SSH dan SFTP dari komputer lokal berhasil. PHP CLI 8.4.27, cp, flock dan folder aplikasi terverifikasi; rsync tidak tersedia sehingga transfer diganti SCP melalui SFTP dan aktivasi memakai cp -R. Lima secrets SSH sudah dipasang langsung dari key lokal tanpa mencetak isinya. Koneksi runner lulus pada run 43238902794; deploy pertama setelah merge belum dijalankan. Smoke penyalinan lokal membuktikan env, log dan uploads lama dipertahankan. F6-03 tetap terbuka sampai konfigurasi sekali dan smoke website nyata selesai. Setelah itu pengguna cukup merge PR dan memeriksa Actions berwarna hijau.

Deploy pertama setelah merge PR #2 (43240205598) dihentikan saat transfer SCP satu per satu masih di staging; aktivasi belum dimulai. Ribuan file membuat round-trip per file terlalu lambat. Perbaikan transfer streaming diuji melalui SSH ke staging uji terpisah: file biner tetap cocok SHA-256, tanpa mengubah aplikasi live. PR perbaikan diperlukan sebelum menjalankan deploy ulang. Tidak menghapus staging parsial.

## Hasil deploy pertama yang berhasil

[Run 43241912245](https://github.com/wandi11243-star/el-oasis-padel/actions/runs/43241912245) sukses setelah PR #3 di-merge sesuai instruksi merge langsung pengguna. Pemeriksaan PHP 8.4 meluluskan 450 Pest/2848 assertions, Pint/PHPStan/lint/types/9 Vitest/build dan ShellCheck. Transfer streaming, validasi manifest, maintenance, cp, migrasi (Nothing to migrate), optimize dan up selesai. Probe HTTPS login HTTP 200.

Rilis aktif ca65239e138243d595fd4459a6e0e30ea8670258-43241912245-1. Checksum ScheduleService live cocok dengan repository; manifest publik memuat assets/Schedule-d4OsXwoM.js. Ini memverifikasi kode/aset dan halaman login publik, bukan smoke seluruh operasi bisnis atau login Owner. F6-03 selesai; F5 lainnya tetap mengikuti checklist masing-masing. Staging lama/test tidak dihapus, cron rutin tetap ditunda.
