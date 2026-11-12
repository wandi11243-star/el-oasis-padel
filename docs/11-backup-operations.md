# 11 — Operasional Backup

F3-05 memakai `spatie/laravel-backup` yang sudah terpasang. Tidak ada halaman/permission baru; pengoperasian melalui CLI atau cron cPanel. Hak akses server/File Manager menentukan siapa yang dapat mengambil arsip.

## Isi dan lokasi

- Satu ZIP berisi dump SQL seluruh database koneksi `DB_CONNECTION` serta file `public/uploads` (termasuk foto coach). Snapshot MySQL memakai single transaction, quick, tanpa lock tabel dan tanpa dump tablespaces; cocok untuk tabel InnoDB aplikasi. Dump dan uploads tidak merupakan snapshot atomik lintas database/filesystem, sehingga pemulihan penting sebaiknya memakai backup saat aktivitas rendah.
- Source file hanya uploads; `.env`, source code, `vendor`, `node_modules`, aset build, laporan Excel, log dan arsip backup tidak ikut. Source code/build disiapkan dari repositori/rilis; simpan konfigurasi produksi dan APP_KEY secara terpisah untuk pemulihan.
- Tujuan tetap disk `backups`: `storage/app/private/backups/el-oasis/YYYY-MM-DD-HH-mm-ss.zip`. Tidak ada URL publik/symlink. Unduh lewat File Manager cPanel atau akses server yang berizin.
- Temporary di `storage/app/private/backup-temp`, dibersihkan package setelah proses. Package memeriksa arsip bisa dibuka dan jumlah entrinya sesuai sebelum menyalinnya ke tujuan.
- Jika uploads belum ada, package memberi peringatan lalu tetap membuat backup database. Path tidak dihapus dari config; file baru akan dicakup pada eksekusi berikutnya.
- ZIP yang dibuat Windows dapat memakai separator `\` di nama entri; Linux memakai `/`. Periksa struktur hasil ekstraksi ketika memindahkan arsip Windows ke Linux, terutama `public/uploads` dan `db-dumps`.

## Menjalankan lokal (Windows + Laragon)

Pastikan MySQL aktif. Di terminal PowerShell pada root proyek:

```powershell
$env:Path = "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64;C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin;" + $env:Path
php artisan backup:run --disable-notifications
php artisan backup:list
php artisan schedule:list
```

Backup CLI tidak membutuhkan queue worker. `backup:run` membaca DB dan membuat arsip, tidak mengubah data operasional. Cadangan tersimpan di direktori privat di atas. Untuk menjalankan scheduler lokal secara terus-menerus, gunakan terminal terpisah `php artisan schedule:work`; tidak wajib untuk backup manual.

Jika `mysqldump` tidak ada di PATH, atur `.env` (isi **direktori**, bukan file executable):

```dotenv
MYSQL_DUMP_PATH="C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin"
MYSQL_DUMP_TIMEOUT=120
```

Setelah mengubah `.env`/konfigurasi di instalasi yang memakai cache, jalankan `php artisan config:cache`. `MYSQL_DUMP_TIMEOUT` membatasi proses dump, bukan seluruh durasi ZIP. Jangan mencetak atau menempelkan password DB dalam perintah terminal.

## Scheduler cPanel

`routes/console.php` menjalankan backup setiap **02.00 Asia/Jakarta**, dengan `withoutOverlapping` agar jadwal yang belum selesai tidak dimulai ulang. Worker queue tiap menit tetap terpisah dari backup. Deploy Fase 5 harus mengaktifkan satu cron setiap menit:

```cron
* * * * * cd /home/CPANEL_USER/el-oasis && /PATH/TO/PHP artisan schedule:run >> /home/CPANEL_USER/el-oasis/storage/logs/scheduler.log 2>&1
```

Ganti lokasi proyek dan PHP CLI sesuai akun hosting; jangan menyalin placeholder secara literal. Pastikan versi PHP CLI dan ekstensi sama dengan aplikasi, `mysqldump` tersedia (`MYSQL_DUMP_PATH` dapat diisi direktori bin yang diberikan hosting), `proc_open`/eksekusi proses diizinkan, serta `storage` dapat ditulis. Simpan kode dan `storage` di luar document root; domain mengarah ke `public`.

Jika hosting melarang proses dump, backup package tidak dapat bekerja: hubungi penyedia untuk ketersediaan `mysqldump` atau gunakan fasilitas backup database cPanel. Verifikasi backup dan restore di hosting tetap task F5-05; belum dilakukan dari development.

## Pemantauan dan retensi

Output jadwal masuk `storage/logs/backup.log`; package juga mencatat pesan bertanda `[backup]` di channel log aplikasi. `backup:list` menunjukkan arsip/kesehatan (usia maksimum 2 hari, ambang ruang mengikuti default package 5.000 MB). Ambang tersebut untuk pemeriksaan, bukan penghapusan. Email/webhook/notifikasi keluar dinonaktifkan karena belum ada penerima yang ditetapkan; jangan mengandalkan email sebagai tanda sukses/gagal. Periksa log dan arsip hasilnya.

**Tidak ada jadwal penghapusan atau retensi otomatis.** ZIP akan bertambah setiap hari. Tentukan kebijakan retensi dan kuota dengan pemilik sebelum mengaktifkan `backup:clean` atau menghapus arsip. Jangan menjalankan cleanup untuk sekadar mengatasi error backup. Backup di disk server yang sama belum melindungi dari kehilangan server; ambil salinan ke tempat terpisah secara berkala melalui pengelola server yang berizin.

Opsional: `BACKUP_ARCHIVE_PASSWORD` mengaktifkan enkripsi ZIP sesuai dukungan package/ZIP di server. Simpan password di tempat terpisah dari arsip dan uji ekstraksinya sebelum mengandalkan opsi ini. Nilai kosong menghasilkan ZIP tanpa password di direktori privat.

## Langkah pemulihan (jangan langsung ke DB aktif)

1. Pilih arsip yang berhasil diverifikasi; simpan salinan sebelum melakukan percobaan. Ekstrak ke direktori privat sementara dan periksa `db-dumps/*.sql` serta uploads; pastikan separator direktori sesuai platform.
2. Buat database kosong **terpisah** melalui cPanel/phpMyAdmin. Impor SQL ke database tersebut, bukan database development/produksi aktif. Dump berisi definisi tabel dan dapat menimpa tabel target.
3. Siapkan salinan aplikasi/rilis dan `.env` yang sesuai dengan APP_KEY asli; arahkan salinan ke DB pemulihan. Salin uploads ke `public/uploads` pada salinan aplikasi.
4. Verifikasi login, foto, reservasi/pembayaran, ledger, serta angka dashboard/laporan. Catat waktu backup dan kecocokan data. Dump yang sukses dibuka belum membuktikan pemulihan end-to-end.
5. Hanya setelah hasil diperiksa dan ada persetujuan pemilik, rencanakan pengalihan aplikasi aktif. Task ini tidak melakukan import SQL, mengganti DB aktif, atau menghapus data.

## Validasi F3-05

Pest membuat ZIP nyata dari database test MySQL dan fixture uploads, memeriksa SQL tabel utama serta isi file, mengecualikan file rahasia/build/vendor, memeriksa jadwal/privasi, path uploads yang belum ada, dan jalur gagal dump tanpa arsip sukses. Binary `mysqldump` harus tersedia di PATH atau `MYSQL_DUMP_PATH` ketika menjalankan test; test tidak dilewati jika dependency tidak tersedia. Backup database development juga telah dibuat dan diverifikasi, tanpa melakukan restore. Restore end-to-end tetap F5-05.
