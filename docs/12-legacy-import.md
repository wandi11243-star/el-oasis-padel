# 12 — Impor Backup Prototype

F3-06 menyediakan `eloasis:import-legacy` untuk JSON hasil **Download Backup** dari `El Oasis Padel - Sistem Monitoring.html`. File HTML prototype telah dihapus dari repository atas permintaan pengguna; versi historis dapat diambil dari riwayat Git. Importer tetap membaca backup JSON dan tidak bergantung pada file HTML. File ZIP backup server bukan input importer ini.

Metadata pembayaran Lunas yang hilang memakai tanggal main + metode Lainnya dengan catatan sumber tidak menyimpan metadata tersebut, sesuai keputusan pengguna (ADR-038). Impor nyata tetap memerlukan target kosong yang disiapkan khusus.

## Persiapan dan perintah

1. Gunakan instalasi/database target terpisah dengan migrasi terbaru dan EssentialDataSeeder. Akun, permission, kategori, lapangan dan tarif awal boleh sudah ada; data operasional harus kosong, termasuk coach, pelanggan, transaksi, reservasi terhapus dan hari libur. DemoUsersSeeder membuat profil Coach Rafa, sehingga target dengan demo seed juga ditolak; jangan menghapus data development untuk memaksakan impor.
2. Siapkan akun pelaksana aktif, catat ID-nya. Importer mengecek permission seluruh modul yang diimpor (daftar `ImportLegacyBackup::PERMISSIONS`), bukan nama peran. Owner melalui Gate::before memiliki seluruh akses. PIN management/investor prototype tidak digunakan sebagai autentikasi dan tidak diimpor.
3. Simpan JSON di lokasi privat yang bisa dibaca CLI. Maksimum 20 MB; semua modul wajib berupa array JSON termasuk ketika kosong. Uang wajib integer JSON non-negatif, bukan string/pecahan. Transaksi manual harus positif; transaksi link nol boleh karena sumbernya akan disinkronkan ulang.
4. Jalankan simulasi terlebih dahulu:

```powershell
# PATH PHP seperti docs/10; direktori kerja adalah root proyek.
php artisan eloasis:import-legacy "D:\backup\el-oasis.json" --user=1 --dry-run
```

`--user=1` adalah contoh: ganti dengan ID akun pelaksana. Hasil berupa jumlah baris per modul, jumlah pelanggan/total reservasi, link yang diabaikan, omset prototype, omset hasil impor, dan selisihnya. Jumlah baris income/expense pada ringkasan adalah baris input, termasuk yang memiliki link, bukan jumlah transaksi akhir.

`--dry-run` menjalankan jalur impor yang sama dalam transaksi, kemudian rollback data, marker dan audit log; pengaturan/cache serta konteks autentikasi dipulihkan. Counter auto-increment MySQL dapat maju meski transaksi rollback; ID baru tidak dijanjikan sama antara simulasi dan impor nyata.

Setelah hasil disetujui, pada target kosong yang tidak sedang menerima input aplikasi:

```powershell
php artisan eloasis:import-legacy "D:\backup\el-oasis.json" --user=1
```

Gunakan maintenance window/instalasi belum dibuka untuk pengguna. Lock importer mencegah dua proses impor, tetapi bukan pengunci seluruh input operasional aplikasi. Tidak diperlukan Node, Redis, worker queue atau symlink untuk command ini. Migrasi marker harus diterapkan dengan `php artisan migrate` seperti migrasi biasa; jangan menjalankan migrate:fresh pada DB berisi data.

## Pemetaan

| Prototype | Laravel | Ketentuan |
|---|---|---|
| settings.open/close/racket/member/invest/startOp/targetOm/targetPr | ClubSettings | Hanya field whitelist ini; nama klub dan mode pengakuan omset aplikasi tetap |
| settings.courts | courts aktif | Nomor lapangan dipetakan menurut urutan sort_order/id, bukan memakai ID database lama; tambah lapangan bila kurang, nonaktifkan sisanya bila jumlah berkurang |
| tarif.name/from/to/wd/we | price_slots | Mengganti slot awal, wajib menutup jam operasional tanpa gap/overlap |
| resv.nama/src/date/court/start/dur/racket | reservations + customers | Pelanggan dicocokkan berdasarkan nama; HP member dinormalisasi. Identitas nama/HP ambigu ditolak |
| resv.lap/rk/total | court_amount/racket_amount/total_amount | Snapshot historis dipertahankan, total wajib lap + rk tanpa overflow; tidak dihitung ulang dari tarif |
| Lunas | paid + payment total | Tanggal main, metode Lainnya, catatan metadata asli tidak ada; disetujui pengguna |
| DP | down_payment, paid_amount 0 | Nominal DP asli tidak tersedia, tidak dibuat pembayaran fiktif |
| Batal | cancelled, forfeited_amount 0 | Tanpa slot/pembayaran/omset dan tidak mengasumsikan dana hangus |
| coaches | coaches | Nama, spesialisasi, level, HP, tarif, fee, hari/jam tersedia, bio, aktif/nonaktif; tidak membuat akun login |
| coachBookings | coach_sessions | Durasi 1/1,5/2/3 jam → 60/90/120/180 menit; tarif/fee snapshot sesi dipertahankan. Coach nonaktif tetap dapat memiliki riwayat; status nonaktif dipulihkan setelah riwayat diimpor |
| coachBookings.court > 0 | reservation terkait | BR-15: durasi lapangan dibulatkan ke atas, harga dari tarif impor, DP 0; bentrok dengan reservasi lain membatalkan seluruh impor |
| events | club_events | Type/status berdasarkan label enum prototype; posting hanya bila ada link ev{ID} pada income atau expense |
| promos | partnerships | Type/status label enum; akhir kosong menjadi null; posting hanya bila ada link pr{ID} |
| members | members + membership_period registration | Data member/tanggal/iuran dipertahankan; periode tidak diberi posting tambahan. Iuran historis tanpa link tetap manual |
| employees | employees | Nama/posisi/gaji/tanggal/status. Posisi kosong tetap kosong, tidak mengarang jabatan. Tidak menjalankan payroll atau merekonstruksi payroll_runs dari deskripsi gaji |
| income/expense dengan link | diabaikan, sumber diposting ulang | cb{ID} → sesi; ev{ID} → event; pr{ID} → promo. Link yatim/tidak dikenal ditolak |
| income/expense tanpa link | transactions manual via FinancePostingService | Kategori dicocokkan berdasarkan nama + jenis. Nama kategori baru dipertahankan sebagai kategori non-sistem dengan slug deterministik |
| log, PIN, field lain | tidak diimpor | Audit baru berasal dari Action, bukan menyalin log lama; marker hanya menyimpan checksum/jumlah/ringkasan, bukan JSON/PIN |

Semua ID database baru dibuat server; ID prototype digunakan untuk pemetaan referensi dan catatan konteks. Pembayaran/slot/posting memakai pola Action/Service aplikasi. Perhitungan tarif/fee sesi memakai integer eksak (HalfUp untuk pecahan Rupiah), termasuk nominal besar.

## Omset dan selisih

Omset prototype = total reservasi non-Batal + seluruh income. Omset hasil impor = ledger income setelah semua sumber disinkronkan dan transaksi manual dicatat. Selisih = hasil impor − prototype.

Selisih tidak otomatis dianggap error: snapshot event/promo yang sudah diedit dapat berbeda dari transaksi link lama; sesi dengan lapangan menambahkan sewa BR-15; mode `paid` aplikasi tidak mengakui DP Rp 0 seperti prototype yang berbasis tagihan penuh. Mode pengakuan omset tetap nilai target aplikasi, tidak ditimpa dari file. Periksa selisih saat simulasi, jangan memaksa nol dengan mengedit transaksi otomatis.

Iuran/gaji tanpa link tetap manual, sehingga tidak ada posting pendaftaran/payroll ganda saat impor. Riwayat tersebut tidak menjadi penanda payroll period; jangan menjalankan payroll ulang periode lama tanpa memeriksa transaksi manual yang sudah diimpor.

## Kegagalan dan impor ulang

Satu transaksi mencakup pengaturan, slot tarif, sumber, slot lapangan, payment, ledger, log dan marker `legacy_import_runs`. Kesalahan validasi, bentrok atau kegagalan posting membatalkan seluruh perubahan. Error menyebut modul/ID saat tersedia. Enum/angka/tanggal yang tidak valid, snapshot tidak konsisten, ID modul duplikat, referensi coach/lapangan/link yang hilang ditolak; importer tidak melewati baris secara diam-diam.

Cache lock satu jam menahan proses impor bersamaan; UNIQUE source `prototype` di marker menjadi penjamin persistensi impor sekali. Impor ulang ditolak meski backup pertama tidak mengandung data operasional. Jangan menghapus marker atau data operasional untuk memaksa impor ulang; gunakan target terpisah dan tinjau hasil terlebih dahulu.

Tidak ada impor nyata terhadap development yang sudah berisi data pada pengerjaan task ini. Test menggunakan MySQL test dan file fixture privat; file backup pengguna asli belum diberikan. Setelah task diselesaikan, jalankan prosedur ini pada backup asli dan target yang memang disiapkan untuk migrasi data.
