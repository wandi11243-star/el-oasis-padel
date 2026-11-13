# 18 — Inventaris & El Oasis Academy

Permintaan pengguna 13 November 2026: inventaris umum di Team, seluruh fitur `el-oasis-academy.html` menjadi Academy dengan tema Team, sekali login Team–Academy, dan kelas otomatis memblokir lapangan Team. Dua file HTML prototype kemudian dihapus dari repository sesuai permintaan pengguna 13 November 2026; acuan historis tersedia di riwayat Git.

## Preview lokal

```powershell
$env:Path = "C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64;" + $env:Path
php artisan migrate --env=demo
php artisan db:seed --env=demo --class=EssentialDataSeeder
php artisan db:seed --env=demo --class=AcademyDemoSeeder
php artisan serve --env=demo --no-reload --host=127.0.0.1 --port=8001
```

`--no-reload` penting: `.env.demo` lokal berisi APP_ENV=local; `serve` tanpa opsi ini menyaring variabel DB saat meluncurkan proses anak, sehingga anak bisa membaca `.env` biasa. Jangan memigrasikan database utama untuk mengatasinya. Demo seeder hanya menerima `--env=demo` dan DB `el_oasis_demo`; tidak pernah dipanggil otomatis saat deploy.

- Team: `http://127.0.0.1:8001`, inventaris `/inventory`.
- Academy internal: `/academy`, calon murid `/academy/start`.
- Owner: `owner@eloasis.test` / `password`.
- Coach: `academy-coach@eloasis.test` / `password`.
- Murid: `student@eloasis.test` / `password`.
- Contoh: 8 murid, 2 kelas/32 sesi, 16 evaluasi, 1 Americano/6 laga, 4 barang. Kelas mencari slot kosong tanpa mengubah booking sebelumnya. Tidak membuat pembayaran contoh.

## Inventaris

Nama barang, kategori bebas, satuan, lokasi, minimum stok, status aktif dan catatan. Bisa untuk bola, raket, cone, net, alat kebersihan, furnitur, dan barang lainnya. Jumlah integer per satuan; KPI menghitung jenis barang, tidak menjumlahkan satuan berbeda.

| Pergerakan | Tersedia | Rusak |
| --- | --- | --- |
| Masuk (termasuk stok awal) | +jumlah | tetap |
| Keluar / habis / hilang | −jumlah | tetap |
| Tandai rusak | −jumlah | +jumlah |
| Perbaikan selesai | +jumlah | −jumlah |
| Hapus barang rusak | tetap | −jumlah |

Saldo 0–1.000.000 per kondisi. Mutasi memakai row lock, transaksi, catatan wajib, tanggal maksimal hari ini dan activity log. Koreksi dicatat sebagai pergerakan baru. Stok rendah = tersedia ≤ minimum pada barang aktif. Nonaktif mencegah pergerakan baru. Modul pemantauan ini tidak membuat transaksi uang.

## Cakupan Academy

| Prototype | Implementasi |
| --- | --- |
| Ikhtisar | KPI sesuai scope, sesi berikutnya, permintaan |
| Jadwal | Daftar tujuh hari, rencana latihan, absensi/catatan per sesi |
| Kelas | Program, siklus, coach akun Team, lapangan, hari/jam, kapasitas, batal |
| Murid | Profil, akun tertaut, level, sisi, persetujuan video, kandidat tim, target |
| Evaluasi | Awal/tengah/akhir, enam aspek 1–5, tujuh tes 0–10, draf laporan server, video berizin |
| Performa | Rating porsi poin/ekspektasi tim, riwayat, winner/error, laga persahabatan |
| Turnamen | Americano, Mexicano, tim tetap berimbang, ronde, skor, klasemen, pendaftaran |
| Paket & Bayar | Penempatan, snapshot harga/kuota, sisa sesi/pengganti, posting ke Team |
| Program | Empat program asal, kurikulum, rubrik dan syarat promosi |
| Tim/pengaturan | Akun/peran dari Team; aturan Academy dan kontak/rubrik dari Academy |
| Portal murid | Profil sendiri, jadwal, progres, paket, izin, permintaan paket/pasangan, opt-in |
| Calon murid | Halaman publik, program/paket, pengajuan asesmen dengan CSRF + throttle |

Data bisnis di database, bukan localStorage. Autentikasi menggunakan akun Team, bukan pemilihan nama/kode murid. Seed produksi hanya program, paket (harga null tetap null), aturan dan rubrik; tidak membawa akun/contoh prototype.

## Aturan integrasi

- Kelas menghasilkan seluruh sesi/court block atomik. Bentrok satu tanggal menggagalkan seluruh kelas.
- Court block dibulatkan keluar ke jam penuh (08:30–10:00 memblokir 08:00–10:00); jadwal coach tetap tepat dalam menit. UI menjelaskan sesi 90 menit memakai blok 2 jam.
- Coach akun aktif berizin mengajar/kelola. Akun terhubung profil coach Team dicek dua arah dengan lock akun, coach, lalu lapangan.
- Tidak menagih court lagi; pendapatan dari pembayaran paket menghindari omset court ganda.
- Court block Academy dilindungi dari penghapusan manual di Team. Pembatalan kelas membuka blokir sesi belum selesai dan melepas pesanan pengganti yang belum dipakai; sesi selesai/pembayaran tetap tersimpan. Tidak melakukan refund otomatis.
- Jadwal kelas yang sudah terbentuk tidak diedit. Nama/siklus dapat diubah; perubahan jadwal melalui siklus baru.
- Satu paket aktif/menunggu per murid; kapasitas dan kesesuaian program diperiksa server dengan lock. Harga/kuota tersimpan sebagai snapshot.
- Hadir/alpa memakai kuota; izin memberi jatah pengganti sampai batas paket. Izin berlebih memakai kuota. Pengganti harus level sama, kelas berbeda dan dalam rentang siklus. Pesanan tempat mengunci jatah supaya tidak dipakai ganda.
- Persetujuan izin memeriksa waktu pengajuan terhadap batas pengaturan. Admin boleh memberi persetujuan khusus secara eksplisit bagi pengajuan terlambat.
- Evaluasi lengkap wajib; rata-rata, promosi dan draf laporan di server. Promosi hanya dari evaluasi akhir yang lolos dan program asal masih cocok. Rating awal historis tidak berubah saat naik level.
- Video memerlukan persetujuan. Pencabutan persetujuan menyembunyikan tautan lama dari payload frontend.
- Rating: basis Start/Kids 900, Play 1100, Ready 1300; K=48, ekspektasi selisih rata-rata tim/800, hasil berdasarkan porsi poin. Dihitung ulang kronologis dari skor tersimpan.
- Americano mengurangi pengulangan pasangan/lawan dan meratakan main; Mexicano menunggu skor lengkap; tim tetap memasangkan rating tertinggi–terendah lalu round robin. Empat pemain per laga berbeda.
- Total skor turnamen harus sesuai poin. Klasemen individu memakai poin cetak; tim tetap memakai 3/1/0, dilanjutkan selisih lalu poin cetak.
- Pembayaran paket satu kali sesuai snapshot; harga null ditetapkan saat bayar. FinancePostingService menulis income `academy_fees`. Pembayaran Rp0 mengubah status tanpa entri uang nol. Fee turnamen hanya informasi seperti prototype; uang aktual melalui Keuangan.

## Izin

| Permission | Default |
| --- | --- |
| inventory.view / inventory.move | Owner, Manager, Kasir |
| inventory.manage | Owner, Manager |
| academy.access | Semua peran sistem, termasuk Murid Academy |
| academy.view | Owner, Manager, Kasir |
| academy.manage | Owner, Manager |
| academy.teach | Owner, Manager, Coach (kelas sendiri) |
| academy.finance | Owner, Manager, Kasir |
| academy.portal | Murid Academy; Owner memiliki semua izin |

Owner menghubungkan akun dan profil murid. Peran custom diberi izin melalui Team. Route/Action memeriksa permission; AcademyClassPolicy memeriksa kepemilikan coach. Portal menentukan murid dari user_id di server. Coach menerima profil kelas sendiri; nominal pembayaran tidak dikirim tanpa izin finance atau kepemilikan murid.

Satu Laravel/users/APP_KEY/database sessions, dua folder publik. Panduan DNS/SSL/cookie dan aktivasi ada di [19-academy-hosting.md](19-academy-hosting.md). Preview lokal bukan bukti produksi sudah aktif.

Satuan inventaris dikunci setelah pergerakan pertama agar saldo dan riwayat tidak berubah makna; perbedaan satuan menggunakan barang baru. Saldo tidak bisa ditimpa melalui form master.

## Penyelarasan kalender dan event (F6-11/F6-12)

Ikhtisar berganti label menjadi **Dashboard**. Jadwal Latihan memakai kalender Hari/Minggu/Bulan, navigasi server, warna tetap per kelas dan kategori kegiatan, lajur jam untuk sesi beririsan, serta detail saat kartu diklik. Portal murid tetap dapat mengajukan izin dari detail sesi. Event multi-hari muncul pada setiap tanggalnya, dan turnamen yang tertaut tidak digandakan dalam kalender.

**Event & Turnamen** menjadi agenda yang sama di dua portal. Gunakan **Buat event** untuk kegiatan umum, atau **Buat turnamen** untuk event sekaligus pengaturan kompetisi. Event Team berjenis turnamen/kompetisi dapat diberi pengaturan melalui **Atur kompetisi**, tanpa membuat event kedua. Saat mengatur kompetisi dari event yang sudah ada, metadata mengikuti event; ubah melalui **Ubah event**. Jumlah pendaftar event tertaut mengikuti registrasi Academy. Tanggal/biaya terkunci setelah pertandingan terbentuk dan mulai turnamen wajib melalui Academy. Pengelola boleh membatalkan melalui status event bersama; skor/riwayat dipertahankan, tidak bisa diubah saat batal dan tidak dihitung dalam rating.

Kedua portal terverifikasi memakai koneksi/database MySQL yang sama, termasuk preview `el_oasis_demo`. Database test terpisah hanya untuk lingkungan pengujian, bukan database Academy. Tidak memigrasikan data ke database kedua. Anggaran/realisasi/sponsor dan posting keuangan tetap dikelola Team, tanpa posting otomatis/ganda oleh Academy. Data privat anggaran tidak dikirim ke portal murid.

## Pemrosesan calon langsung (F6-18)

Dashboard → Tanggapi → Setujui & proses murid. Admin melengkapi prefill identitas/paket, memilih program/tanggal/kelas. Sesudah berhasil dibawa ke menu Murid. Pengajuan menyimpan student_id dan menyediakan Lihat murid; profil muncul aktif, paket aktif jika ada kelas atau menunggu kelas bila belum ditempatkan. Tidak otomatis lunas atau memperoleh akun login. Nomor yang sudah tercatat mengharuskan pemilihan profil lama secara eksplisit. Gagal kuota/program mengembalikan seluruh transaksi dan status pending. Penolakan hanya menyimpan keputusan.
