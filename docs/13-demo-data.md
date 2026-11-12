# 13 — Data Contoh Deterministik

F3-07: `DemoDataSeeder` → `LoadDemoData`. Seeder opt-in, tidak dipanggil otomatis oleh DatabaseSeeder, dan selalu ditolak di production (termasuk ketika CLI memakai `--force`).

## Mencoba demo yang disiapkan

Pada sesi development ini dibuat database terpisah **el_oasis_demo**, konfigurasi privat `.env.demo` yang di-gitignore, dan server port **8001**. Database operasional `.env` tidak diisi dengan data contoh.

- Buka `http://127.0.0.1:8001/dashboard?period=monthly&month=6&year=2026`.
- Login `owner@eloasis.test` / `password`; akun manager, cashier, investor dan coach memakai pola yang sama.
- Coba jadwal pada tanggal 1 Juni–16 Juli 2026, reservasi, sesi coach, event, member, keuangan dan laporan.
- Jika server demo berhenti: `php artisan serve --env=demo --port=8001 --no-reload` setelah menambahkan PHP ke PATH.

`--no-reload` diperlukan pada profil ini (`APP_ENV=local` di `.env.demo`) agar child server mewarisi konfigurasi DB demo. Tanpa flag, ServeCommand dapat membaca `.env` utama pada request HTTP meskipun command awal memuat `.env.demo`. Framework tidak diubah. Restart server setelah mengubah profil. Jangan memakai config cache bersama ketika berpindah environment lokal.

Profil demo memakai nama aplikasi/cache prefix terpisah dan queue sync untuk mencoba laporan. File `.env.demo` mengandung konfigurasi privat, jangan commit atau mencetak isinya ke chat/log.

## Memuat pada instalasi contoh baru

Siapkan database non-production **terpisah** dan `.env.demo` yang menunjuk ke database tersebut (MySQL harus aktif):

```powershell
php artisan migrate --seed --env=demo
php artisan db:seed --class=DemoDataSeeder --env=demo
php artisan serve --env=demo --port=8001 --no-reload
```

Jangan menjalankan migrate:fresh atau menghapus development untuk memaksakan seeder. Pengulangan pada database terisi ditolak; tidak menghapus/menggabungkan operasi lama. Gunakan database contoh baru jika ingin mengulang.

Prasyarat: jam 06–23, tiga lapangan aktif, empat slot tarif awal, raket Rp35.000, iuran default Rp1.500.000, mode omset full. Pengaturan khusus tidak ditimpa. Akun `owner@eloasis.test` harus aktif dan memiliki permission modul; ini identitas contoh, bukan pemeriksaan nama peran untuk otorisasi. Profil Coach Rafa bawaan dipakai kembali sehingga total coach tetap tiga dan akun coach dapat melihat sesi miliknya. Profil coach non-demo ditolak.

## Isi dataset

- Random lokal `Randomizer(Mt19937(20260601))`; tidak mengubah Faker/random global.
- Operasi 1 Juni–16 Juli 2026: 9–14 booking weekday dan 14–20 weekend, selain reservasi sesi. Tersedia Lunas, DP Rp0, Batal. Harga/slot/pembayaran/posting melalui Action aplikasi.
- Tiga coach, 40 pelanggan, 35 sesi (semua memiliki reservasi terkait), total 658 reservasi termasuk sesi. Semua coach punya aktivitas. Sesi 06–08 dan booking acak 08–23 untuk menghindari konflik tanpa melewati validasi.
- F&B harian, pro shop/operasional/maintenance acak tetap; sewa lahan, internet, listrik-air serta payroll Juni/Juli. Lima karyawan dengan gaji total Rp24.000.000/bulan; payroll lewat RunPayroll tanpa gaji manual tambahan.
- Sepuluh member/iuran awal lewat RegisterMember, empat event dan tiga program partner. Dua event selesai dan satu partnership diposting. Dua event Agustus masih buka pendaftaran, tanpa posting.
- Semua ledger lewat FinancePostingService. Clock sementara mengikuti tanggal fixture agar payment/payroll/iuran/log bertanggal historis, kemudian waktu/auth dipulihkan. Kegagalan posting rollback seluruh dataset. Lock menahan pemuatan bersamaan; target harus tidak menerima input pengguna.

## Snapshot dashboard Juni 2026

| Angka | Nilai |
|---|---:|
| Omset | Rp270.505.000 |
| Pengeluaran | Rp96.290.000 |
| Profit | Rp174.215.000 |
| Margin | 64,4% |
| Booking non-batal termasuk sesi | 423 |
| Jam terjual | 574 |
| Kapasitas | 1.530 jam |
| Okupansi | 37,5% |
| Sesi coach non-batal | 27 |

Snapshot Pest memakai tanggal acuan 16 Juli 2026: member aktif 7. Di browser, member aktif/event mendatang tetap mengikuti hari ini (BR-56/61), bukan filter bulan. BEP memakai waktu cetak dan seluruh ledger (BR-70..75). Snapshot keuangan/okupansi Juni tidak bergantung hari ini.

Bagian tetap Juni diperiksa terpisah: iuran Rp10.500.000, gaji Rp24.000.000, registrasi event Rp36.000.000, biaya event Rp12.500.000, sponsorship Rp60.000.000. Dataset mengikuti alur bisnis aplikasi; bukan menyalin random prototype yang berubah tiap klik.

Enam test memeriksa snapshot, jumlah/relasi/slot, tanggal payroll, HTTP dashboard, random global/waktu/auth tetap, production/data terisi/pengaturan khusus, rollback dan penolakan ulang. Login serta dashboard demo juga diperiksa lewat HTTP nyata (200, omset/profit/booking sesuai snapshot); belum ada inspeksi visual browser.
