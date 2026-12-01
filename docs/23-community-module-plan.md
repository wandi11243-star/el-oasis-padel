# 23 — Plan: Modul Komunitas (gabungan Personal & Komunitas)

Status: **Direktori, analisa, dan sinkronisasi reservasi tersedia lokal** (24 November 2026).
Acuan: "Spesifikasi Modul Komunitas & Analisa — El Oasis" (PDF, 15 halaman) dan prototipe "Komunitas El Oasis" (HTML).

## Permintaan pengguna

Menambahkan fitur komunitas yang bisa dianalisis di team.eloasispadel.com. Digabung dengan member yang ada: ada yang personal, ada yang komunitas.

## Keputusan pengguna

| Hal | Keputusan |
| --- | --- |
| Gabungan | Satu menu **Member & Komunitas** berisi Personal dan Komunitas. Pelanggan/member bisa menjadi **anggota komunitas**. Profil orang memisahkan main personal dan main bersama komunitas. **Iuran tetap per orang**; komunitas tidak punya iuran. |
| Beberapa lapangan | Reservasi komunitas pada **tanggal yang sama = 1 kali main**. Jumlah lapangan dan jam lapangan tetap tercatat. |
| Akses awal | Owner & Manager penuh. Kasir tambah/ubah/catat/lihat analisa, **tanpa hapus apa pun**. Investor, Coach, Murid tidak punya akses. |
| Data prototipe | Mulai dari kosong. **Importir tidak dibuat.** |

Dari spesifikasi dan sudah final: kota hanya teks (tanpa master/filter kota), tidak ada posting keuangan, status hubungan manual, pola main dihitung saat dibaca, Academy di luar cakupan.

## Penyesuaian terhadap spesifikasi

| Spesifikasi | Di El Oasis | Alasan |
| --- | --- | --- |
| PostgreSQL, uuid, `text[]`, enum | MySQL, `id` bigint, JSON, enum PHP + string | Stack yang ada |
| REST `/api/...` | Inertia + Action/Service | CLAUDE.md aturan 1 |
| `promos` | `partnerships` (Promo & Partner) | Tabel yang ada |
| PIC dari Karyawan | PIC dari `users` aktif | DDL spesifikasi memakai `users`; tabel Karyawan berisi gaji dan bukan akun |
| Grup menu "Komunitas" sendiri | Tab di Member & Komunitas | Keputusan pengguna |
| Dua main di tanggal sama = 2 | **1 per komunitas per tanggal**, juga untuk catatan manual | Keputusan pengguna; agar konsisten |
| `community_plays.reservation_id` unik 1:1 | `reservations.community_id`; satu main bisa berisi beberapa reservasi | 1 reservasi = 1 lapangan |
| Admin/booking boleh hapus riwayat main | Kasir tidak boleh hapus | Keputusan pengguna |
| Indeks unik parsial ketua | Dijaga di Action + kolom unik nullable `leader_of` | MySQL tidak punya indeks parsial |
| Supervisor/PIC, Karyawan lain | Peran custom lewat Peran & Izin | ADR-014 |
| Booking Ayo (pertanyaan terbuka) | Ikut otomatis bila dicatat sebagai reservasi sumber Ayo dan dipilih komunitasnya | Sumber Ayo sudah ada |

## Model data

Enam tabel baru, satu kolom di tabel lama. Semua perubahan bersifat menambah.

| Tabel | Isi utama |
| --- | --- |
| `communities` | name, city, phone (sejak 2026-12-01; hanya dikirim untuk `community.manage`/`community.contact`), area, status (prospek/aktif/jarang/nonaktif), type, level, play_style, member_estimate, active_since, instagram, tiktok, wa_group_url, other_url, routine_days JSON, routine_time, routine_minutes, usual_venues JSON, booking_channel, needs JSON, character_notes, pic_user_id, created_by, soft delete |
| `community_officers` | community_id, name, role, phone, instagram, is_leader, leader_of (unik), customer_id nullable, sort_order |
| `community_members` | community_id, customer_id, joined_on nullable, notes; **UNIQUE(community_id, customer_id)**. Satu orang boleh ikut beberapa komunitas |
| `community_plays` | community_id, played_on, origin (`reservation`/`manual`), start_hour nullable, play_minutes (jam berbeda yang terpakai), court_minutes (total semua lapangan), courts_count, player_count, booker_name, booker_phone, booker_customer_id, booking_channel, has_promo, partnership_id, promo_label, amount nullable, notes; **UNIQUE(community_id, played_on)** |
| `community_play_attendees` | play_id, customer_id; UNIQUE. Opsional: siapa anggota yang hadir |
| `community_contacts` | community_id, contacted_on, channel (whatsapp/instagram/telepon/langsung), contacted_by, summary, next_action, next_action_on, next_action_done |
| `reservations.community_id` | FK nullable, null = **personal** |

Durasi memakai menit (sama dengan sesi coach), uang integer Rupiah. Hapus komunitas = soft delete; riwayat dan kontak tersembunyi, tidak dihapus. Kolom `promo_label`/nama tetap terbaca bila promo dihapus.

## Booking: Personal atau Komunitas

Form booking mendapat pilihan **Personal / Komunitas**. Bila Komunitas: pilih komunitas, jumlah pemain dan promo opsional. Pembooking tetap memakai nama pelanggan, tagihan dan pembayaran **tidak berubah**.

`SyncCommunityPlay(community, date)` menghitung ulang satu main dari seluruh reservasi aktif komunitas itu pada tanggal tersebut; idempoten, dalam transaksi yang sama dengan reservasi:

- **Buat/ubah reservasi:** sinkronkan pasangan komunitas+tanggal lama dan baru (pindah tanggal atau ganti komunitas).
- **Batal/hapus:** bila tidak ada reservasi tersisa, main asal `reservation` dihapus; main asal `manual` tetap ada.
- **Booking berulang:** tiap tanggal menghasilkan satu main.
- Jam mulai = paling awal; `play_minutes` = jam berbeda yang terpakai; `court_minutes` = jumlah durasi; pembooking = reservasi paling awal.
- `player_count`, promo, catatan, dan kehadiran diisi manual dan **tidak ditimpa** oleh sinkronisasi.
- Semua reservasinya Tidak Hadir → main tidak ikut analisa.

Titik yang disentuh: `CreateReservation`, `UpdateReservation`, `CancelReservation`, `DeleteReservation`, `SaveBooking`, `CreateRecurringReservations`. Reservasi dari sesi coach, impor lama, dan data lama = personal.

## Analisa (`CommunityAnalyticsService`)

Rumus mengikuti PDF bagian "Rumus analisa" tanpa perubahan selain aturan satu main per tanggal:

- Per komunitas: n, n30, first/last/since, gap = (tanggal terakhir − pertama) ÷ (k − 1), per_month = n ÷ max(1, (hari+1)/30,4), next_expected, by_day, by_slot (Pagi <11, Siang <15, Sore <18, Malam), month_counts 6 bulan, bookers (kunci customer_id, lalu nama lowercase+trim), top_share, promo_share, avg_players, jam lapangan.
- Pola berurutan: Belum pernah main → Lama tidak main (>60) → Telat dari pola (> max(7, gap×1,5)) → Baru (n<3) → Rutin. Angka disimpan di `config/community.php`.
- Peringatan: 7 kondisi pada PDF, urut prioritas lalu nama, maksimal 10.
- Bacaan singkat dibentuk server sebagai daftar kalimat.
- Main bertanggal setelah hari ini (Asia/Jakarta) tidak dihitung. Tanpa jam: tidak masuk matriks waktu.
- Periode halaman analisa: 30, 90 (bawaan), 180 hari, sepanjang waktu. Peringatan tidak mengikuti periode.

Tambahan karena gabungan: jumlah anggota terdata, berapa yang member aktif, dan anggota paling sering hadir.

## Gabungan di sisi personal (revisi BR-110)

- Profil pelanggan: kartu **Personal** dan **Komunitas** (jumlah datang, lama main, nama komunitasnya), plus total.
- Main personal = reservasi tanpa komunitas + sesi coach sesuai BR-110.
- Main komunitas = main yang dibooking orang itu, atau ia dicentang hadir. Lama main memakai `play_minutes`, sehingga 3 lapangan bersamaan tidak lagi dihitung 3× untuk pembooking.
- Total datang dihitung per tanggal, jadi personal dan komunitas di hari sama = 1 kali.
- Daftar pelanggan dan kartu "Paling sering main": pilihan Semua / Personal / Komunitas, kolom Komunitas.
- Anggota yang tidak dicentang hadir **tidak** dianggap datang.

## Halaman

Tab di Member & Komunitas: **Personal** (daftar sekarang) · **Membership & iuran** · **Komunitas** · **Analisa komunitas**.

| Route | Isi |
| --- | --- |
| `GET /communities/analytics` | 4 kartu, matriks hari × waktu, perlu ditindaklanjuti, pola tiap komunitas, main terbaru, asal kota |
| `GET /communities` | Pencarian + filter status; tambah komunitas |
| `GET /communities/{community}` | 6 angka; tab Analisa, Riwayat main, **Anggota**, Profil, Catatan & follow-up |
| POST/PUT/DELETE | komunitas+pengurus, anggota, main+kehadiran, kontak (selesai/hapus) |

Tampilan memakai komponen yang ada (KpiCard, DataTable, StatusBadge, Dialog), layak di 360 px. Tautan WA/Instagram/TikTok dibentuk saat tampil; URL lain hanya jadi tautan bila diawali `https://`.

## Izin

| Permission | Arti | Owner | Manager | Kasir |
| --- | --- | :-: | :-: | :-: |
| `community.view` | Lihat daftar, profil, riwayat | ✅ | ✅ | ✅ |
| `community.manage` | Tambah/ubah komunitas, pengurus, anggota | ✅ | ✅ | ✅ |
| `community.play` | Catat/ubah main dan kehadiran | ✅ | ✅ | ✅ |
| `community.contact` | Lihat, catat, selesaikan kontak | ✅ | ✅ | ✅ |
| `community.analytics` | Lihat analisa | ✅ | ✅ | ✅ |
| `community.delete` | Hapus komunitas, main, kontak | ✅ | ✅ | — |

Nomor WA pengurus hanya dikirim ke pemilik `community.manage` atau `community.contact`, tidak masuk activity log maupun halaman publik. Memilih komunitas saat booking cukup izin reservasi yang ada (hanya id + nama komunitas). Mencari pelanggan untuk anggota memakai route khusus seperti `members.customer-search`.

## Tahapan (satu PR per tahap)

| Tahap | Isi | Bisa dipakai untuk |
| --- | --- | --- |
| 0 | Selesaikan **Analitik Coach** yang masih belum di-commit di `feature/coach-analytics` | Agar tidak tercampur |
| 1 | Migrasi, izin, komunitas + pengurus + anggota + kontak, tab menu | Mendata komunitas dan follow-up |
| 2 | Catat main manual, kehadiran, `CommunityAnalyticsService`, halaman Analisa dan detail | Analisa pola main |
| 3 | Booking Personal/Komunitas + `SyncCommunityPlay` | Riwayat main otomatis |
| 4 | Gabungan personal + komunitas di profil, daftar, dan peringkat | Analisa gabungan |

Tiap tahap: Pest, Pint, PHPStan, lint, type check, Vitest, build, cek browser 360/390 dan 1366 px, dokumen (docs/02, 03, 04, 05, 07, 09). Mulai BR-112, ADR-069, M17, F8; periksa nomor terakhir dulu (BR-111/ADR-068 dipakai Analitik Coach).

## Test wajib

- **Angka sama dengan prototipe** untuk data uji yang sama: satu Rutin, satu Telat dari pola, satu Belum pernah main; ditambah Lama tidak main, Baru, dan batas 60 hari / 7 hari / ×1,5 / n=3.
- Semua peringatan termasuk batas 0,8, 0,7, 21 hari, follow-up jatuh tempo hari ini; maksimal 10.
- Asia/Jakarta pada 23.30 dan 00.30 WIB; main masa depan tidak dihitung.
- 3 lapangan sama jam = 1 main, jam lapangan 3×; dua jam berbeda di tanggal sama = 1 main.
- Reservasi: buat, ubah tanggal, ganti komunitas, kembali personal, batal sebagian, batal semua, hapus, berulang, Tidak Hadir; main manual tidak terhapus; isian manual tidak tertimpa; gagal simpan = rollback.
- Harga, pembayaran, dan buku besar reservasi **tidak berubah** karena pilihan komunitas.
- Personal vs komunitas: tidak dobel di tanggal sama; pembooking 3 lapangan tidak dihitung 3× jam; anggota tak hadir = 0.
- Izin per peran (200/403) dan nomor WA tidak terkirim tanpa izin; nama+kota sama ditolak; satu ketua per komunitas; soft delete menyembunyikan dari daftar, analisa, peringatan, dan pilihan booking.

## Risiko dan catatan

- **Kehadiran bergantung disiplin input.** Tanpa centang hadir, hanya pembooking yang tercatat main bersama komunitas.
- **Perilaku BR-110 berubah** untuk booking komunitas (lama main pembooking lebih kecil dan lebih benar). Data lama semuanya personal, jadi angka lama tidak berubah.
- Reservasi lama tidak otomatis diketahui komunitasnya; bisa dipilih lewat ubah reservasi atau catat main manual.
- **Migrasi database pertama di produksi sejak fitur ini**; deploy otomatis menjalankannya. Hanya menambah tabel/kolom.
- Bot WhatsApp yang disebut PDF belum ada; analisa dihitung di service sehingga bisa dipakai ulang nanti.
- Master data (tipe, level, gaya, kebutuhan, channel) berupa konstanta kode, sesuai PDF.

## Catatan lingkungan

PHP `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64`, `mysqldump` di `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin`. Server lokal http://127.0.0.1:8000 (`--env=demo`). Hindari heredoc bash panjang. `laporan-fitur-hris.html` jangan ikut di-commit.


## Audit terhadap PDF (24 November 2026)

| Halaman | Penerapan di El Oasis |
| --- | --- |
| 1–5 | Profil, pengurus, anggota, riwayat, kontak, status hubungan, dan arsip komunitas. Istilah dan relasi mengikuti penyesuaian MySQL pada plan ini. |
| 6–8 | Periode WIB, empat slot waktu, pola keterlambatan, rata-rata per bulan, perkiraan main berikutnya, pembooking, porsi promo, dan tujuh kondisi peringatan. Akses kontak membatasi isi peringatan yang berasal dari catatan kontak. |
| 9–10 | Dashboard pada Member & Komunitas, tren, grafik hari ramai, matriks waktu, peringkat, main terbaru, asal kota, dan detail analisa. Daftar memuat ketua serta main terakhir. Riwayat terpaginasi dan ditata per bulan. |
| 11–12 | Form manual dengan pembooking, pelanggan tertaut, lapangan, promo, dan nilai bayar informasional. Kontak bisa dibuat, diubah, diselesaikan, dan dihapus sesuai izin. Kota asal wajib, diisi sebagai teks bebas, dengan saran dari data yang sudah ada pada form profil. |
| 13–15 | Reservasi Personal/Komunitas, satu main per komunitas per tanggal WIB, dan sinkronisasi saat penyimpanan, pemindahan, pembatalan, penghapusan, dan perubahan kehadiran. Catatan manual dipertahankan. Impor prototipe dikecualikan sesuai keputusan mulai dari data kosong. |

Acuan menu dan tampilan mengikuti iterasi terbaru Member & Komunitas. Suite lokal mencakup kasus WIB, pola, kondisi peringatan, akses, dan alur reservasi dua lapangan. Cek browser 360 px lulus untuk Analisa, Daftar Komunitas, Detail, Riwayat Main, dan Daftar Member. Migrasi lulus di database demo lokal. Verifikasi staging serta perbandingan dengan fixture persis dari prototipe belum dilakukan.
