# 14 — Notifikasi In-App

F3-08 memakai Laravel Notifications channel **database saja**. Tidak ada email/WhatsApp, provider eksternal, migrasi atau model baru. Tabel notifications sudah tersedia dari F3-03; notifiable memakai morph user yang terdaftar.

## Aturan yang disetujui

- Member: dibuat tepat H-3 dari end_date, hanya untuk akun aktif dengan `member.view` **dan** `member.renew`.
- Booking: dibuat pada tanggal main, non-batal/non-terhapus, paid_amount < total_amount; penerima aktif memiliki `reservation.view` **dan** `reservation.update`.
- Satu notifikasi per pengguna/jenis/sumber/siklus: siklus member adalah tanggal akhir, siklus booking adalah tanggal main. Menandai dibaca tidak membuka peluang pengiriman ulang pada siklus sama. Perubahan periode/tanggal membuka siklus baru.
- Owner melalui Gate::before tetap menerima pengingat, tetapi scope kepemilikan inbox berlaku juga untuk Owner. Akun nonaktif tidak menerima atau mendapat data inbox.
- Source hilang, member diperpanjang/end_date berubah, booking lunas/batal/dihapus/berganti tanggal, atau izin penerima dicabut → pesan lama tidak ditampilkan dan tidak masuk hitungan. Baris disimpan, bukan dihapus. Pesan yang belum ditindaklanjuti dapat tetap terlihat sesudah tanggalnya lewat selama kondisi sumber/izin masih sesuai; pesan mencantumkan tanggal, bukan frasa relatif “3 hari lagi”.
- ReportReady yang sudah ada tetap pribadi: hanya pemilik laporan dengan `report.export`, status ready/path terisi dan izin sheet yang masih sesuai. URL dibangun ulang server, bukan mempercayai URL mentah pada data notifikasi. Tidak memerlukan report.view untuk unduhan pribadi (sesuai route export sebelumnya).

`SendOperationalReminders` memakai UUIDv5 deterministik dari pengguna/jenis/sumber/siklus sebagai primary key notifications. UNIQUE id mencegah duplikasi termasuk proses bersamaan. Insert satu notifikasi dibungkus transaksi; duplicate-key hanya diabaikan bila row ID yang sama memang milik penerima. Kegagalan lain tetap error. Jika sebagian proses sudah berhasil lalu gagal, eksekusi ulang dapat melanjutkan tanpa mengirim ulang pesan yang sudah tersimpan.

Tidak ada perubahan harga, pembayaran, status booking/member atau ledger ketika membuat/membaca notifikasi. Activity log menyimpan ringkasan pengingat yang baru dibuat (pelaksana sistem). Menandai baca adalah state pribadi, tidak dicatat sebagai operasi keuangan/klub.

## Command dan scheduler

```powershell
php artisan eloasis:send-reminders
php artisan schedule:list
```

Scheduler memeriksa **tiap jam Asia/Jakarta**, dengan withoutOverlapping. Pemeriksaan berulang menangkap booking/akun baru pada hari yang sama; UUID siklus memastikan tidak menjadi spam per jam. Command langsung menulis notifikasi database, tidak memerlukan queue worker. Output jadwal masuk `storage/logs/reminders.log`; exception juga masuk log aplikasi. Cron cPanel `schedule:run` tiap menit tetap perlu dipasang/verifikasi pada Fase 5.

`--date=Y-m-d` mengganti tanggal acuan pemilihan sumber, **bukan dry-run**. Ia tetap membuat notifikasi. Gunakan hanya saat memang menghendaki pengingat untuk tanggal tersebut; timestamp pembuatan mencatat waktu eksekusi sesungguhnya. Tanggal invalid ditolak.

Pada database demo terpisah sudah dijalankan:

```powershell
php artisan eloasis:send-reminders --env=demo --date=2026-06-28
```

Hasil: 6 pengingat member + 12 booking untuk tiga akun operasional demo. Pengulangan menghasilkan 0 pesan baru/18 duplikat diabaikan. Owner demo memiliki enam pesan relevan; akun lain mempunyai inbox masing-masing. Akses `http://127.0.0.1:8001`, login owner@eloasis.test / password, klik lonceng kanan atas. Data operasional utama tidak diberi pengingat demo.

## UI dan akses server

Lonceng di AppSidebarHeader menampilkan jumlah belum dibaca serta 20 pesan relevan terbaru. Diperbarui setiap 60 detik dan saat dibuka. Klik pesan → POST tandai baca milik sendiri, lalu buka halaman sumber/unduhan Excel. Tombol “Tandai semua sudah dibaca” hanya memengaruhi pesan pribadi yang masih relevan. State dibaca tidak menghapus pesan; pesan tak relevan disaring server.

| Route | Method | Otorisasi |
|---|---|---|
| notifications.index `/notifications` | GET JSON | Auth + verified + scope notifiable user + izin/source terkini |
| notifications.read `/notifications/{uuid}/read` | POST | Auth + verified + scope/relevansi yang sama; UUID asing termasuk bagi Owner → 404 |
| notifications.read-all `/notifications/read-all` | POST | Hanya notifikasi relevan milik pengguna aktif |

Respons JSON privat/no-store, memuat hanya id, message, url, read, created_at serta total belum dibaca. Unknown notification type tidak diekspos. Penghitungan dan daftar memakai filter sumber/izin yang sama. Tidak perlu permission baru untuk state inbox pribadi; ini mengikuti batas akun seperti pengaturan profil. Read-only investor tetap melarang mutasi operasional, tetapi membolehkan status baca inbox pribadi dan tindakan akun sendiri.

## Pengujian

19 test baru mencakup audience permission/granular/nonaktif, H-3 tepat/tanggal booking, lunas/batal/soft-delete/pindah, perpanjangan/siklus baru, duplikat termasuk setelah dibaca/penerima baru, isolasi pemilik termasuk Owner/investor, pencabutan izin, report asing/URL palsu/sheet sensitif, jenis tak dikenal, limit 20 vs total count, tamu, validasi CLI dan scheduler. Fixture bisnis lewat Action, izin lewat HTTP. Login/inbox demo juga diuji HTTP nyata (200, unread/items 6); belum inspeksi visual browser.
