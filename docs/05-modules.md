# 05 — Modul, Halaman & Route

Format: setiap modul berisi route (nama route Laravel), halaman Vue (`resources/js/pages/...`), isi halaman, aksi, permission. Aturan bisnis dirujuk dengan ID `BR-xx` dari [04](04-business-rules.md).

## Navigasi sidebar (urutan, ikon lucide)

| Menu             | Ikon              | Route                 | Muncul jika                                |
| ---------------- | ----------------- | --------------------- | ------------------------------------------ |
| Dashboard        | `LayoutDashboard` | dashboard             | dashboard.view                             |
| Jadwal Lapangan  | `CalendarDays`    | reservations.schedule | reservation.view                           |
| Reservasi        | `Ticket`          | reservations.index    | reservation.view                           |
| Follow-up Trial  | `MessageCircleHeart` | reservations.trials.index | reservation.view                     |
| Pelanggan        | `Users`           | customers.index       | customer.view                              |
| Coach            | `GraduationCap`   | coaches.index         | coach.view                                 |
| Sesi Coach       | `Clock`           | coach-sessions.index  | coach-session.view-all / view-own          |
| Event & Turnamen | `Trophy`          | events.index          | event.view                                 |
| Promo & Partner  | `Handshake`       | partnerships.index    | partnership.view                           |
| Kompetitor       | `MapPinned`       | competitors.index     | competitor.view                            |
| Member           | `IdCard`          | members.index         | member.view                                |
| Pendapatan       | `Wallet`          | incomes.index         | income.view / income.create-basic          |
| Pengeluaran      | `Receipt`         | expenses.index        | expense.view                               |
| Karyawan & Akun  | `UserCog`         | employees.index       | employee.view                              |
| Laporan          | `FileSpreadsheet` | reports.index         | report.view                                |
| Pengaturan       | `Settings`        | settings.club         | settings.operational / settings.investment |
| Kelola User      | `UserPlus`        | users.index           | user.manage                                |
| Peran & Izin     | `ShieldCheck`     | roles.index           | role.manage                                |
| Log Aktivitas    | `History`         | activity-log.index    | activity-log.view                          |

Footer sidebar: nama user, badge peran, tombol Keluar.

---

## M1 — Dashboard

**Tampilan Dashboard (F6-32)** — pilihan jenis periode bersegmen, satu pemilih (tanggal, bulan, atau tahun), dan tombol "Periode ini" saat melihat periode lain. Ringkasan berikon dalam dua kelompok: Keuangan (Total omset dengan bar terhadap target, Pengeluaran, Profit dan margin; hanya `dashboard.view-financials`) dan Operasional (Booking lapangan, Okupansi dengan bar, Sesi coach, Member aktif). Grafik berjudul ikon dan menampilkan pesan kosong bila seluruh nilainya nol; donut memakai legenda berisi jumlah dan persen. Sumber booking dan pendapatan lain berupa daftar dengan bar proporsi. Event mendatang membuka rinciannya (`/events?event=id`) bagi `event.view`; tombol "Semua event" dan "Semua program" mengikuti izin. Angka dan aturan BR-50 sampai BR-61 tidak berubah; persen proporsi hanya tampilan.

- **Route:** `GET /dashboard` → `DashboardController@index` → `pages/Dashboard.vue`
- **Query:** `period`, `date`, `month`, `year` (BR-50, BR-51). Ganti filter = `router.get(..., {preserveState: true, preserveScroll: true})`.
- **Props:** `filters`, `periodLabel`, `operations`, `financials`, `trend`, `revenueComposition`, `expenseByCategory`, `occupancy`, `bookingSources`, `otherIncomeByCategory`, `upcomingEvents`, `activePartnerships`, `breakEven`. Grafik/tabel memakai **Inertia deferred props**; detail keuangan di grup `financial-details`, aktivitas klub di `club-activity`, dan BEP di `break-even`.
- **Isi:** Tabs periode (Harian/Mingguan/Bulanan/Tahunan) + Date picker / Select bulan / Select tahun + tombol "Unduh Laporan Excel"; 7 KPI card (BR-52..56); grid 2:1 tren + donut omset; grid 1:1 donut pengeluaran + okupansi; panel gelap BEP & ROI (BR-70..75) dengan progress bar; event mendatang & promo aktif; tabel sumber booking & pendapatan lain per kategori.
- **Izin:** tanpa `dashboard.view-financials` → sembunyikan Omset/Pengeluaran/Profit, tren, donut, BEP, sumber booking (nilai Rp) — **dan jangan kirim datanya di props**.
- **Empty state:** "Belum ada data. Mulai input di menu Reservasi."

F3-01: tujuh KPI (termasuk Sesi Coach non-batal BR-56); dua donut dari buku besar dalam filter periode. Sumber booking memakai jumlah dan total tagihan reservasi non-batal, bukan nilai penerimaan pembayaran. Event dan promo mengikuti kondisi hari ini/status BR-61, tidak mengikuti filter periode. Kartu aktivitas hanya mengirim nama/jenis/tanggal/status/partner tanpa nilai finansial. Pengguna tanpa `dashboard.view-financials` menerima null untuk semua prop keuangan tersebut; server mengecek ulang izin pada setiap request deferred/partial. BEP ditambahkan F3-02; export mengikuti F3-03..04.

F3-02: panel BEP & ROI bergradien gelap menampilkan investasi, akumulasi/rata-rata profit, sisa menuju BEP, ROI tahunan, lama operasi, estimasi, dan progress bar (maksimal 100%, angka progres dapat melebihi 100%). `breakEven` bertipe `App.Data.BreakEvenSummary`, hanya tersedia bila `dashboard.view-financials` dan tetap tampil saat data operasional kosong. Rumus hanya di `BreakEvenService`, memakai seluruh ledger tanpa filter tanggal/periode. Nilai investasi nol ditangani sesuai BR-73..75 di dokumen aturan bisnis. Export menyusul F3-03..04.

## M2 — Reservasi

**Denah 3 Lapangan (F6-29, BR-18)** — tampilan bawaan Jadwal Lapangan; pilihan lain Lapangan dan Tabel. Gambar tampak atas mengikuti [denah acuan](assets/denah-3-lapangan.png): latar samar (parkir, taman, lounge, toilet) dengan tiga lapangan jelas; nama diambil dari Pengaturan dan diisi menurut urutan lapangan aktif. Bila lapangan aktif bukan 3, tampil ajakan memakai tampilan Lapangan. Pengatur jam: hari ini mengikuti waktu sekarang, tanggal lain mulai dari jam buka, dengan tombol Sekarang. Tiap lapangan menunjukkan Kosong (dan booking berikutnya), Dibooking, Sedang main/Segera selesai dengan hitung mundur, Segera mulai, atau Diblokir (arsir + alasan), serta keadaan bayar dan sisa tagihan (BR-114). Klik lapangan berisi booking membuka detail; lapangan kosong membuka form booking pada jam itu (izin reservation.create). Garis jadwal sehari per lapangan bisa diklik pada booking atau jam kosong; tombol WhatsApp muncul di sampingnya pada jendela 15 menit. Bila ruang sempit (HP, tablet, jendela kecil), denah menjadi gambar kecil diikuti satu kartu per lapangan.

**Follow-up Trial (F6-39, F6-41, BR-140)** — form booking punya centang "Trial — pemain baru mencoba main"; saat dicentang, ringkasan harga menulis "Trial · Gratis, tidak masuk Keuangan", kotak jam paket member dan bagian pembayaran disembunyikan, dan nota menulis "Sewa lapangan (trial gratis)"; booking trial berlabel Trial di Daftar Reservasi, kartu, dan tabel jadwal. Menu Operasional → Follow-up Trial berisi tab Perlu dihubungi, Sudah dihubungi, dan Belum main dengan pencarian. Setiap kartu menampilkan jadwal, nomor WA, dan pesan yang sudah terisi nama serta jadwal; tombol Kirim WA (membuka WhatsApp dengan pesan), Salin pesan, dan Tandai sudah dihubungi / Batalkan tanda. Bila ada lebih dari satu nomor, kotak Broadcast menyalin semua nomor untuk daftar siaran WhatsApp Business. Pemegang `settings.operational` mengubah isi pesan lewat Atur template pesan (sisipkan placeholder, pratinjau, kembali ke teks bawaan).

**Daftar Reservasi (F6-33, BR-118)** — empat ringkasan berikon yang sekaligus menyaring; rentang bersegmen (Per tanggal, Per bulan, Semua tanggal) dengan pencarian; filter pembayaran bersegmen berisi jumlah; tabel sembilan kolom (kolom terkait digabung, kode tetap lengkap). Bila ruang lebih sempit dari 60rem (HP, tablet, laptop kecil), setiap booking tampil sebagai kartu bergaris warna keadaan bayar dengan tombol Terima pembayaran, Lihat detail, dan menu aksi sesuai izin. `DataTable` mendukung ini lewat slot `card`.

F6-05: form booking memiliki pilihan Tanpa/Dengan coaching, coach aktif bertarif per peserta/sesi, jumlah peserta, rincian biaya dan total gabungan dari quote server. DP/Lunas hanya lapangan/raket. Tipe coaching/coach ditampilkan di jadwal dan daftar; booking berulang membuat coaching pada setiap tanggal yang berhasil serta melewati bentrok coach. Coaching tambahan memakai reservasi yang sama, bukan booking kedua (BR-17).


Jadwal harian memakai timeline kartu per lapangan, garis waktu sekarang dan jam WIB berjalan. Semua periode/tampilan menampilkan fase sesi dan countdown (BR-19); WhatsApp manual tersedia pada kartu/tabel/detail sesuai permission dan nomor pelanggan. Weekly/monthly tetap mempertahankan navigasi yang ada. Tidak ada drag/drop pemindahan jadwal atau pengiriman WhatsApp otomatis.


| Route                       | Method                                        | Fungsi                                                                                         |
| --------------------------- | --------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| reservations.schedule       | GET `/reservations/schedule?date=&period=&view=` | Jadwal Hari/Minggu/Bulan, tampilan Lapangan/Tabel + form booking (Sheet/Dialog) |
| reservations.index          | GET `/reservations?mode=date                  | month                                                                                          | all&date=&month=&q=&status=` | Daftar booking, paginasi |
| reservations.quote          | GET `/reservations/quote`                     | JSON preview harga + bentrok (BR-07)                                                           |
| reservations.store          | POST                                          | CreateReservation (BR-01..06, 10..12, 21, 31)                                                  |
| reservations.recurring.store | POST `/reservations/recurring`               | CreateRecurringReservations, total 1–12 minggu, hasil dibuat/dilewati (BR-16); `reservation.create` |
| reservations.update         | PUT `/reservations/{reservation}`             | UpdateReservation                                                                              |
| reservations.cancel         | POST `/reservations/{reservation}/cancel`     | alasan wajib (BR-13); jika sudah ada pembayaran: pilih Dikembalikan (nominal) / Hangus (BR-23) |
| reservations.payments.store | POST `/reservations/{reservation}/payments`   | pembayaran berikutnya — cicilan/pelunasan, berapa kali pun (BR-22)                             |
| reservations.attendance     | POST `/reservations/{reservation}/attendance` | Hadir / Tidak Hadir / reset null (BR-17); `reservation.update` |
| reservations.destroy        | DELETE                                        | hanya owner/manager                                                                            |

**Halaman Jadwal (`pages/Reservations/Schedule.vue`)**

- Header: pilihan **Lapangan / Tabel**, periode **Hari / Minggu / Bulan**, pemilih tanggal/bulan, tombol periode sebelumnya/berikutnya dan Hari ini. Query `date=YYYY-MM-DD`, `period=daily|weekly|monthly`, `view=grid|table`; default hari ini Asia/Jakarta, daily/grid. Pilihan tersimpan di URL dan tautan pagination; pergantian filter mereset halaman.
- `ScheduleGrid`: baris = jam open..close−1, kolom = lapangan aktif. Sel kosong "+" (klik → buka form terisi tanggal/lapangan/jam). Sel terisi: nama pelanggan; hijau gradien = Lunas, kuning = DP, abu bergaris = court block. Klik → form edit.
- Lapangan mingguan: kolom Senin–Minggu, baris lapangan aktif, kartu booking/blokir diurutkan menurut jam. Klik tanggal membuka grid harian; + Booking mengisi tanggal/lapangan yang diklik. Lapangan bulanan: kalender Senin–Minggu, padding luar bulan tanpa booking, maksimal 3 preview booking per hari, jumlah booking/blokir dan tombol lihat harian. Klik booking membuka sheet yang sama, + Booking mengisi tanggalnya.
- Tabel: daftar booking non-batal/non-terhapus, urut tanggal/jam/lapangan, pagination **server 25 baris**, kolom tanggal/lapangan/jam/pelanggan/kode/total/status/kehadiran dan Lihat. Blokir periode ditampilkan terpisah dengan alasan. Booking batal tetap tersedia di menu Reservasi.
- Ringkasan booking, jam dan okupansi mengikuti seluruh periode terpilih, bukan hanya halaman tabel; memakai MetricsService/PeriodResolver yang sama dengan dashboard (BR-50,54,55). Hari libur/weekend metadata dari server. Batas minggu Senin–Minggu dan bulan 1–akhir bulan; default jadwal tetap hari ini, tidak memakai tanggal data terakhir dashboard.
- Legenda: Hijau = Lunas, Kuning = DP belum lunas, Merah = Belum bayar (BR-114), Abu = Diblokir. Layout lebar dapat digeser horizontal pada layar kecil. Izin tetap reservation.view; tombol/aksi mengikuti permission yang sudah ada, harga dan bentrok tetap lewat quote/Action.

**Form booking (`components/app/ReservationForm.vue`)** — field: Tanggal, Lapangan, Jam Mulai (open..close−1), Durasi (1–4 jam), Pelanggan (Combobox cari customer by nama/HP, atau ketik nama baru → opsi "simpan sebagai pelanggan"), No. HP, Jumlah Raket (0–12), Sumber Booking, Pembayaran (Lunas / DP + nominal + metode), Diskon (opsional), Catatan, (Fase 2) Ulangi tiap minggu × N.
Di bawah form: kotak preview harga (BR-07, debounce 300 ms) + peringatan merah "⚠️ Jadwal bentrok dengan booking lain" bila `has_conflict`.

F2-09: mode buat menyediakan "Ulangi tiap minggu" (Sekali saja / 2–12 minggu, termasuk tanggal awal). Lebih dari satu minggu memakai endpoint berulang; form menjelaskan bahwa tanggal bentrok dilewati, harga dihitung per tanggal, dan pembayaran awal hanya pada booking pertama yang berhasil. Tanggal awal yang bentrok tidak menonaktifkan submit batch. Setelah selesai, dialog menampilkan setiap tanggal/kode/total/dibayar yang berhasil dan alasan setiap tanggal dilewati. Booking biasa dan edit tetap memakai endpoint semula.

**Halaman Daftar (`pages/Reservations/Index.vue`)** — filter mode (Per tanggal / Per bulan / Semua), cari nama/kode, status; badge "N booking · omset Rp X". Kolom: Kode, Tanggal, Lap, Jam, Durasi, Raket, Pelanggan, Sumber, Total, Dibayar, Sisa, Status, aksi (Edit, Bayar, Batalkan, Hapus).

**Panel pembayaran (F6-25, BR-114)** — bagian paling atas dialog booking yang sudah ada: keadaan (Belum bayar / DP, belum lunas / Lunas / Dibatalkan), sisa tagihan sebagai angka terbesar, progres dibayar, tombol "Terima pembayaran" (hanya `reservation.update` dan masih ada sisa), cetak bil, riwayat pembayaran, dan catatan coaching ditagih terpisah. Sesudah pembayaran yang dimulai dari detail tersimpan, detail dibuka lagi dengan data terbaru. Tanda yang sama ada di kartu linimasa, kalender (termasuk legenda "Belum bayar"), tabel jadwal, dan daftar reservasi. Kartu linimasa yang jamnya selesai hanya dipudarkan bila sudah lunas.

**Tampilan Member & Komunitas (F6-27, BR-115)** — Daftar member punya ringkasan berikon (Member personal, Komunitas aktif, Iuran aktif, Jatuh tempo ≤ 7 hari), filter kategori, dan pilihan tampilan Kartu/Tabel yang tersimpan di alamat halaman (`view=table`); 24 data per halaman. Daftar Komunitas berbentuk kartu (status, anggota, main 30 hari, ketua, PIC). Profil orang: kartu profil (kontak, WhatsApp, komunitas, keadaan iuran) lalu tab Riwayat main, Iuran (khusus `member.view`), dan Aktivitas. Komponen bersama: `KpiCard` (ikon opsional), `IconBadge`, `ViewToggle`, `AvatarInitials`, `SectionHeading`. Analisa komunitas memakai pola yang sama: judul lalu tab, empat ringkasan berikon, pilihan periode bersegmen (30/90/180 hari dan Sejak awal langsung diterapkan; Bulanan dan Rentang lewat Terapkan), judul bagian berikon, daftar "perlu dihubungi" dan "main terbaru" dengan inisial, serta Semua komunitas sebagai Kartu/Tabel.

**Detail / Sheet pembayaran** — riwayat pembayaran (tanggal, jenis, metode, nominal, diterima oleh), sisa tagihan, form "Tambah Pembayaran" (nominal default = sisa, metode, catatan).

## M3 — Pelanggan

`customers.index|store|update|destroy|show`. Daftar (nama, HP, jumlah booking, total belanja, status member). Detail: riwayat reservasi, sesi coach, membership. Hapus hanya jika tidak punya transaksi.

F2-10: daftar Pelanggan menampilkan kolom "Tidak hadir", dihitung server melalui `CustomerMetricsService` dari reservasi non-batal dan non-terhapus (BR-17). Form detail reservasi menyediakan Hadir / Tidak Hadir / Reset kehadiran bagi pemilik permission update; menu aksi daftar menyediakan aksi yang sama. Status tampil di daftar, detail, dan badge pada sel awal booking di grid jadwal. Reservasi batal hanya menampilkan riwayat kehadiran tanpa aksi ubah. Field `attendance` wajib dikirim (boleh null) agar request kosong tidak mereset data.

## M4 — Coach & Sesi Coach

**Coach** — `coaches.index|store|update|destroy`. Halaman grid kartu (avatar inisial/foto, nama, badge Nonaktif, spesialisasi · level, tarif, fee, margin klub hijau, tersedia, "Bulan ini: N sesi · J jam" (BR-47), bio, kontak). Form di Dialog: nama, spesialisasi, level, HP, tarif/jam, fee/jam, hari tersedia, jam tersedia, bio, foto, status, akun user (opsional). BR-45, BR-46.

Tarif booking per peserta per sesi diatur pada profil Coach, boleh kosong jika belum tersedia; tidak mengganti tarif per jam Sesi Coach atau fee per jam.

**Sesi coach** — `coach-sessions.index|store|update|destroy`, `coach-sessions.complete` (POST).

- Form: tanggal, jam mulai, durasi (1 / 1,5 / 2 / 3 / 4 jam), coach (aktif saja, tampil tarif), murid (combobox customer), lapangan (opsional "— tanpa lapangan"), status. Preview: "Customer bayar Rp X · fee coach Rp Y · margin klub Rp Z". Warning bentrok coach (BR-14).
- Tabel filter bulan + coach; ringkasan "N sesi · omset · fee · margin" (dari sesi Selesai). Kolom: Tanggal, Jam, Durasi, Coach, Murid, Lap, Tarif, Fee, Margin, Status, aksi.
- Catatan UI: "Saat status diubah ke Selesai, sistem otomatis mencatat pendapatan Coach Booking dan pengeluaran Fee Coach." (BR-32, BR-15)
- Role coach: halaman yang sama ter-scope ke sesi miliknya, hanya aksi "Tandai Selesai".

## M5 — Event & Turnamen

**Tampilan Event (F6-30, BR-117)** — empat ringkasan berikon; filter bersegmen status dan peserta; pilihan Grid, Kalender, Daftar. Grid berupa kartu poster 4:5 (tanpa poster: warna dan ikon jenis event) berisi status, tanggal, lapangan, peserta, biaya, dan tanda terhubung Academy. Kalender bulan memakai pita berwarna per jenis ("+n lainnya" pada hari ramai); di layar sempit berupa titik per tanggal dan daftar. Daftar adalah tabel, dengan kolom keuangan hanya bagi yang berizin. Klik event membuka panel rincian (poster utuh, jadwal, lapangan, peserta, catatan, keuangan sesuai izin) dengan tombol Ubah, Jadwal & keuangan, Kompetisi Academy, Salin tautan, dan Hapus. Form Buat/Ubah memuat unggah poster dengan pratinjau.

`events.index|store|update|destroy`, `events.post-finance` (POST). Filter: Semua / Mendatang / Selesai. Kolom: Tanggal (s/d), Event + deskripsi, Jenis, Pendaftar (reg/target), Proyeksi Masuk, Biaya, Est. Profit, Sponsor, Status + ✅ jika sudah diposting, aksi 💵 Posting (Dialog konfirmasi menampilkan nominal, BR-33), Edit, Hapus (BR-38).

## M6 — Promo & Partner

`partnerships.index|store|update|destroy`, `partnerships.post-finance`. Filter status. Kolom: Program + deskripsi, Tipe, Partner, Periode, Nilai Masuk, Biaya, Net, Status + ✅, aksi. BR-34.

## Kompetitor padel (BR-127)

`competitors.index|store|update|destroy` (`CompetitorController`). Menu "Kompetitor" di grup Coach & Event. Empat kartu ringkasan (kompetitor beroperasi, total lapangan vs lapangan aktif El Oasis, rata-rata harga jam sepi dan jam ramai dibanding tarif El Oasis), pencarian nama/kawasan, filter status, lalu kartu per tempat: status, kawasan dan jarak, lapangan dan jenisnya, jam buka, harga jam sepi/ramai, fasilitas, alamat, catatan, tombol Maps/Instagram/WhatsApp/Website, dan tanggal terakhir dicek. Form tambah/ubah dalam dialog; hapus dengan konfirmasi.

## M7 — Member

`members.index|store|update|destroy`, `members.renew` (POST, Beli paket). Empat ringkasan: Member aktif, Total, Sisa jam paket, Penjualan paket bulan ini. Form daftar: pelanggan (combobox/baru), HP, kartu pilihan paket (jam, harga, diskon, berlaku 1 bulan), tanggal mulai opsional; pembayaran paket langsung masuk pendapatan Membership. Edit hanya mengganti pelanggan. Kolom: Nama, HP, Paket berjalan ("Sisa X dari Y jam · s.d. tanggal"), Mulai, Aktif Sampai, Status, aksi Beli paket, Edit, Hapus. Riwayat per member: jenis (Pendaftaran/Beli paket), jam dan jam terpakai, harga, periode (BR-40–42, BR-141).

Jam paket (BR-141): form booking menampilkan kotak "Pakai jam paket member" bila pelanggan yang dipilih punya paket aktif pada tanggal main, berisi sisa jam dan masa berlaku; bila jam kurang, kotak terkunci dengan alasannya. Ringkasan harga menulis "dari jam paket member". Paket diatur di Pengaturan → Operasional (kartu "Paket member"); promo otomatis di kartu "Promo otomatis" dan tampil sebagai baris "− Promo … %" di ringkasan harga dan nota (BR-142).

Pencarian pelanggan form member: `members.customer-search` (GET, `member.manage`), memakai controller pencarian bersama. Peran custom pengelola member tidak memerlukan `customer.view` untuk memilih pelanggan. Edit tidak mengubah periode/posting lama (ADR-026).

## M8 — Keuangan (Pendapatan & Pengeluaran)

`incomes.index|store|update|destroy`, `expenses.index|store|update|destroy` (satu `TransactionController` dengan parameter type juga boleh).

- Filter bulan (default bulan ini), filter kategori; badge "Total: Rp X".
- Form: tanggal, kategori (hanya kategori non-sistem + yang diizinkan; kasir hanya F&B / Kiosk & Pro Shop), deskripsi, jumlah.
- Kolom: Tanggal, Kategori (pill) + 🔗 bila otomatis (tooltip "otomatis dari Reservasi RSV-…"), Deskripsi, Jumlah, aksi (disabled bila otomatis, BR-37).
- Sub-judul pendapatan: "F&B/kiosk, pro shop & pendapatan manual lainnya. Coach, event, promo, member & reservasi otomatis dari modulnya."

## M9 — Karyawan & Payroll

`employees.index|store|update|destroy`, `payroll.store` (POST, pilih periode, BR-36). Sejak BR-128 halaman ini bernama **Karyawan & Akun** dan menjadi pusat akun karyawan: daftar per orang berisi nama, posisi, gaji/bulan, mulai, status, lalu akun login (email, peran, status akun, keterangan akses Team/HRIS, status wajah) dan tombol Buat akun (dengan pilihan peran untuk `user.manage`, selain itu Karyawan), Pakai akun yang ada, Ubah akun dan Aktifkan/Nonaktifkan (`user.manage`, lewat `users.update|toggle-active`), Foto wajah, Reset wajah (`attendance.manage`), Lepas akun. Form Tambah karyawan punya pilihan "Buatkan akun login sekarang". Route akun: `employees.account.create|link|unlink` (POST/PUT/DELETE `employees/{employee}/account`, `attendance.manage` atau `user.manage`, dicek controller). Ringkasan jumlah aktif dan TOTAL GAJI di atas daftar. Tombol "📥 Catat gaji bulan ini ke Pengeluaran" (disabled + info jika periode sudah diposting). Riwayat payroll run.

`GET /employees` membutuhkan `employee.view`, mutasi master membutuhkan `employee.manage`, dan `POST /payroll` membutuhkan `payroll.run` (terpisah). Periode default bulan ini; pemilihan periode lain tersedia. Konfirmasi menampilkan jumlah karyawan aktif dan total gaji dari server. Riwayat berisi periode, jumlah karyawan, total, pencatat, dan dialog rincian snapshot nama/gaji. Tidak tersedia aksi edit/hapus payroll; pengeluaran otomatis juga dilindungi BR-37.

## M10 — Laporan

`reports.index`, `reports.excel?from=&to=`, `reports.pdf?month=&year=`.
Excel (`ElOasisReportExport`, satu sheet per kelas): Reservasi, Sesi Coach, Event, Promo & Partner, Member, Pendapatan, Pengeluaran, Karyawan, Ringkasan Bulanan (Bulan, Total Omset, Total Pengeluaran, Profit, Jam Terjual, Okupansi %). Nama file `El Oasis - Laporan YYYY-MM-DD.xlsx`. Export besar → queue + notifikasi unduh.
PDF: laporan bulanan untuk investor (KPI, ringkasan per kategori, BEP).

F3-04: `GET /reports/pdf?month=&year=` (`reports.pdf`, `report.export`) langsung mengunduh A4 melalui Dompdf + Blade `reports/monthly-investor.blade.php`. Halaman Laporan menyediakan pilihan bulan/tahun terpisah dari rentang Excel (default dari tanggal akhir filter). Isi: KPI operasional/keuangan, target/pencapaian, kategori pendapatan/pengeluaran dengan total, serta BEP/ROI seluruh buku besar pada tanggal cetak. Member aktif juga kondisi saat cetak; keterangannya tercetak. Tidak mencakup rincian pribadi Member/Karyawan. Tanpa antrean, migrasi/model baru, atau file publik; respons privat no-store dan aktivitas ekspor dicatat (BR-93/ADR-035). Seluruh agregasi memakai layanan dashboard yang sudah ada.

F3-03: halaman `/reports` (`report.view`) menyediakan rentang tanggal dan riwayat 20 laporan milik pengguna, status diperbarui otomatis. `GET /reports/excel` (`report.export`) membuat permintaan antrean dan redirect ke halaman laporan; `GET /reports/{report:uuid}/download` (`reports.download`, `report.export`) mengunduh via tautan HTML biasa. Semua ukuran ekspor memakai job database queue dan notifikasi database ReportReady. Member/Karyawan hanya disertakan dengan izin modul; investor default tujuh sheet (BR-90..92/ADR-034). Tombol Excel dashboard meneruskan rentang hasil resolver server. File tidak tersedia di public dan tidak memerlukan symlink. PDF tersedia melalui unduhan langsung F3-04.

## M11 — Pengaturan

Tab (shadcn Tabs) di `pages/Settings/Club.vue`:

1. **Operasional** — jam buka, jam tutup, harga raket, iuran member default, **mode pengakuan omset reservasi** (RadioGroup: "Penuh saat tanggal main" / "Sebesar yang sudah dibayar"; butuh `settings.revenue-recognition`; konfirmasi AlertDialog lalu jalankan resync BR-31a).
2. **Lapangan** — CRUD courts (nama, tipe, aktif, urutan) + blokir lapangan (court_blocks).
3. **Tarif** — tabel slot editable (nama, jam mulai, jam selesai, weekday, weekend). Validasi: slot berurutan, tidak overlap, menutup seluruh jam open..close.
4. **Hari Libur** — daftar tanggal libur (harga weekend).
5. **Kategori Transaksi** — tambah kategori non-sistem.
6. **Investasi & Target** (settings.investment) — investasi awal, tanggal mulai operasi, target omset/bulan, target profit/bulan.

Profil & password user sendiri: halaman settings bawaan starter kit.

Blokir lapangan: `club-settings.court-blocks.store` (POST `/club-settings/court-blocks`) dan `club-settings.court-blocks.destroy` (DELETE `/club-settings/court-blocks/{block}`), keduanya `settings.operational`. Tab Lapangan menampilkan form tanggal/lapangan/jam mulai–selesai/alasan serta daftar dan konfirmasi hapus. Konflik ditolak sesuai BR-11a. Jadwal menampilkan sel abu bergaris dengan alasan dan tanpa tombol booking pada jam blokir; quote juga menandai bentrok. Penghapusan blokir mengembalikan jam tersedia dan kapasitas okupansi.

## M12 — Kelola User

`users.index|store|update|destroy`, `users.toggle-active`. Tombol Hapus akun per baris (bukan akun sendiri) dengan konfirmasi (BR-129). Pilihan tampilan `show`: Akun non-karyawan (bawaan), Akun karyawan, Semua akun (BR-128); bawaan disertai tombol ke Karyawan & Akun. Kolom: nama, email, HP, Karyawan (nama karyawan tertaut), peran, status, login terakhir. Form: nama, email, HP, peran (Select dari semua peran, termasuk peran custom), password awal (atau kirim link reset). Tidak bisa menonaktifkan diri sendiri / owner terakhir.

## M12b — Peran & Izin

`roles.index|store|update|destroy`, `roles.reset` (POST, kembalikan peran sistem ke default). Butuh `role.manage`. Lihat ADR-014 & §02.

- **Daftar:** nama peran, deskripsi, badge "Sistem", jumlah user, jumlah permission, aksi (Edit, Duplikat, Hapus — hapus disabled untuk peran sistem / peran yang masih dipakai).
- **Form:** nama tampil, slug (otomatis, terkunci untuk peran sistem), deskripsi, "Duplikat dari" (opsional), lalu **checklist permission dikelompokkan per modul** (Card per grup: Dashboard, Reservasi, Pelanggan, Coach, Event, Partnership, Member, Keuangan, Karyawan, Laporan, Pengaturan, Sistem) dengan checkbox "pilih semua" per grup. Peran `owner` tampil read-only.
- Perubahan permission langsung berlaku (reset cache permission) dan dicatat di activity log.

## M13 — Log Aktivitas

`activity-log.index` — filter user, modul, tanggal. Kolom: Waktu, User, Peran, Aktivitas, Detail (perubahan atribut). Dicatat: login/logout, semua create/update/delete/cancel/post-finance/renew/payroll, ubah pengaturan, export.

## M14 — Import data prototype (CLI, Fase 3)

`php artisan eloasis:import-legacy {path} {--dry-run}` — baca file "Download Backup (JSON)" prototype (kunci: `settings, tarif, employees, resv, income, expense, coaches, coachBookings, events, promos, members`). Pemetaan: `resv.status` Lunas→paid (payment = total), DP→down_payment (paid 0, karena prototype tidak menyimpan nominal DP), Batal→cancelled (forfeited 0); `src` → BookingSource; `nama` → customer by nama; income/expense dengan `link` diabaikan lalu diposting ulang lewat FinancePostingService dari modul sumbernya; income/expense tanpa `link` → transaksi manual (kategori dipetakan by nama). Laporan ringkas jumlah per entitas + selisih total omset sebelum/sesudah.

F3-06: implementasi CLI menambahkan `--user=ID` (akun aktif dengan permission seluruh modul import), marker impor sekali dan lock, validasi JSON, dry-run atomik, snapshot reservasi, mapping ID/nama/enum, dan laporan jumlah/selisih. Panduan serta batasan di [12-legacy-import.md](12-legacy-import.md). Metadata payment Lunas memakai tanggal main + Lainnya sesuai keputusan pengguna (ADR-038). Tidak ada halaman/route HTTP atau menu baru.

## M15 — Seeder data contoh

`DemoDataSeeder` (hanya non-production): padanan "Muat Data Contoh" prototype — 1 Jun – 16 Jul 2026, 3 coach, ±9–20 booking/hari, F&B harian, biaya tetap bulanan, 4 event, 3 partnership, 10 member, 5 karyawan. Gunakan seed random tetap agar angka dashboard deterministik untuk test.

F3-07: opt-in via `db:seed --class=DemoDataSeeder`, bukan otomatis. Action `LoadDemoData` menolak production/operasi terisi/master khusus, mempertahankan konteks clock/auth dan menjalankan semua mutasi atomik. Generator lokal Mt19937(20260601), aksi bisnis dan ledger native; Coach Rafa akun demo dipakai kembali. Profil `.env.demo`/DB `el_oasis_demo`/port 8001 disiapkan terpisah untuk mencoba. Angka acuan, dataset, batasan tanggal KPI dan cara menjalankan ada di [13-demo-data.md](13-demo-data.md). Tidak ada route/menu/model baru.

## F3-08 — Notifikasi in-app

Lonceng pribadi di header sidebar: badge belum dibaca, 20 pesan relevan terbaru, klik buka sumber/mark-read, dan tandai semua. GET notifications.index JSON; POST notifications.read/read-all berscope akun sendiri. Audience dan deduplikasi BR-95. Pengingat database langsung via `eloasis:send-reminders`, scheduler tiap jam; ReportReady yang sudah ada tampil di inbox yang sama. Tidak ada menu sidebar/permission/enum baru. Detail [14-notifications.md](14-notifications.md).

F6-05: GET coach-sessions/quote (coach-session.manage) menghasilkan preview tarif/fee/margin di server. Sesi booking_managed menampilkan peserta dan tarif per sesi, identitas/jadwal di modal terkunci; status/catatan tetap dapat diedit. Hapus sesi coaching tambahan menjaga booking lapangan, berbeda dari sesi per jam lama yang memiliki reservasinya sendiri.

F6-06: GET reservations/{reservation}/bill (reservation.view) membuka bil cetak/PDF dari data tersimpan. Tombol Cetak bil / PDF ada pada detail booking. Pilihan Gabung berisi lapangan/raket dan coaching; Pisah menghasilkan satu halaman per bil. Tidak mengubah pembayaran atau ledger; nominal dihasilkan ReservationBillService, bukan rumus Vue. PDF memakai dialog cetak browser. Bil batal diberi penanda dan tidak menyatakan coaching lunas.

## M13 Inventaris dan M14 Academy

**Tampilan Inventaris (F6-28, BR-116)** — empat ringkasan berikon yang sekaligus menyaring daftar (Jenis barang aktif, Perlu diisi, Habis, Ada barang rusak); panel "Perlu perhatian" dengan tombol Barang masuk; filter bersegmen (Semua, Perlu diisi, Habis, Ada rusak, Nonaktif) dan tampilan Kartu/Tabel (`view=table`), 24 barang per halaman. Kartu berisi ikon menurut nama/kategori, lokasi, status, jumlah tersedia, bar terhadap dua kali minimum, jumlah rusak, serta Catat stok, Ubah, Riwayat sesuai izin; klik area kosong kartu atau baris membuka riwayat barang. Riwayat berbentuk linimasa dengan jumlah bertanda, saldo, catatan, dan pencatat. Dialog catat stok memakai tombol jenis pergerakan berikon beserta penjelasan efeknya.

M13: /inventory, POST /inventory, PUT /inventory/{item}, POST /inventory/{item}/movements. Permission inventory.view/manage/move. Daftar/filter stok, master umum, mutasi dan riwayat paginasi server.

M14: /academy memakai layout/sidebar/tema Team, /academy/start halaman calon publik, POST /academy/apply pengajuan dengan throttle. POST /academy/{resource}, PUT /academy/{resource}/{record} memerlukan academy.manage. POST /academy/actions/{operation} memerlukan academy.access dan izin spesifik/kepemilikan dalam Action. Resource whitelist: programs/packages/students/classes/tournaments/settings. Operasi paket, sesi, makeup, evaluasi, pembayaran, permintaan, promosi, pembatalan kelas, pendaftaran turnamen, ronde dan skor. Root pada host Academy memilih halaman calon atau workspace sesuai login; Team tetap landing sesuai permission. Fitur lengkap di [18](18-inventory-academy.md), hosting di [19](19-academy-hosting.md).

### Revisi operasional F6-22

Team Event menyediakan filter audience, alokasi lapangan dan pencatatan penerimaan/biaya aktual; endpoint POST events/{event}/finance-entries dan events/{event}/reconcile-finance memerlukan event.post-finance. Penjadwalan tetap melalui event.manage. Academy memiliki menu Permintaan masuk dengan request_status/request_q/page; daftar 20 baris mencakup riwayat, dashboard hanya pending. Navigasi Member & Komunitas memakai tab profil pelanggan dan membership/iuran dengan izin masing-masing. Sesi coach baru diarahkan ke booking coaching; kelas Academy tetap enrollment paket. Ekspor Excel dibuat saat diminta tanpa antrean operasional terjadwal.

## M16 — Investasi dan aktivitas pelanggan (24 November 2026)

- **Investasi:** `GET /investment` (`investment.index`, `can:investment.view`) → `InvestmentController` → `pages/investment/Index.vue`. Query `from`/`to` (Y-m), `type`, `category`. Props `breakEven`, `canReports`, `filters`, `statement`, `monthly`, `transactions`, `categories`, `reportUrl`. Menu "Investasi" (ikon `TrendingUp`) setelah Dashboard; halaman awal setelah login bila hanya punya `investment.view`. Panel BEP dipindah dari Dashboard ke sini. BR-109.
- **Pelanggan:** daftar memuat Datang, Lama main, Coach tersering, Terakhir datang; filter `sort` (name/visits/play_minutes/last_visit), `range` (all/30/90/365), `members`; kartu 5 besar. Profil `GET /customers/{customer}` (`customers.show`, `customer.view`). Daftar Member memuat kunjungan dan bisa diurutkan. Service `CustomerActivityService`. BR-110.


## M17 — Komunitas

Tab Komunitas di Member & Komunitas membuka /communities dengan pencarian nama/kota dan filter status. Detail komunitas menampilkan Profil, Pengurus, Anggota, serta Catatan & follow-up sesuai izin. Anggota dipilih dari profil pelanggan yang sudah ada.


### Riwayat & pola main komunitas

/communities/analytics menampilkan peringkat, tren, daftar perlu tindak lanjut, dan matriks hari × waktu per komunitas. /communities/{community}/plays menampilkan riwayat dan mendukung catat/ubah/hapus main manual serta kehadiran. Izin community.analytics, community.play, dan community.delete mengendalikan masing-masing fungsi.


### Daftar member

/customer-directory menampilkan profil personal dan komunitas dalam satu daftar berpaginasi. Pencarian memakai nama atau kota komunitas; filter jenis hanya tersedia sesuai izin pengguna. Tombol Tambah member membuka satu formulir dengan kategori Personal dan Komunitas sesuai izin. Personal memakai alur pendaftaran membership dengan iuran standar dan masa berlaku satu bulan jika tidak diatur. Komunitas hanya membutuhkan nama dan dimulai sebagai prospek. Setelah simpan daftar memakai filter kategori yang baru dibuat. Pengelolaan khusus tetap tersedia di Pengelolaan lanjutan. Analisa komunitas membuka dengan ringkasan perubahan jumlah main, komunitas yang paling sering datang, dan yang perlu dihubungi, lalu menampilkan grafik tren dan hari ramai untuk periode pilihan, grafik lima komunitas teratas, dan matriks hari × waktu dengan intensitas warna berdasarkan jumlah main.


Menu Member & Komunitas membuka Analisa komunitas bagi pengguna dengan community.analytics. Periode analisa dapat dipilih berdasarkan bulan kalender WIB, rentang tanggal inklusif, atau preset. Untuk periode terbatas, total, peringkat, dan grafik mengikuti tanggal pilihan. Daftar tindak lanjut tetap menunjukkan kondisi terbaru dari seluruh riwayat.

## Absensi (HRIS H1)

`GET /attendance` (`attendance.index`, `attendance.view` atau `attendance.manage`, dicek controller) → `pages/attendance/Index.vue`. Menu **Absensi** (ikon `Fingerprint`) di grup Keuangan setelah Karyawan. Tab Akun karyawan dipindah ke halaman Karyawan & Akun (BR-128); `?tab=accounts` diarahkan ke sana. Tab **Pengaturan**: lokasi klub (input lintang/bujur, tombol "Pakai lokasi saya sekarang", tautan peta) dan aturan absen. Mutasi memakai `attendance.manage`: `attendance.settings.update` dan aksi tab lainnya. Halaman Absensi dipisah dari halaman Karyawan agar tidak bentrok dengan revisi tampilan Karyawan (PR #32); tab persetujuan, jadwal shift, dan rekap ditambahkan di H2–H5.

**HRIS H2:** halaman Absensi mendapat tab **Jadwal shift** (grid karyawan × Senin–Minggu, navigasi minggu `?week=`, Simpan jadwal, Salin minggu lalu) dan **Master shift** (tambah/ubah/hapus, warna, aktif). Tab aktif tersimpan di `?tab=`. Route `attendance.shifts.store|update|destroy`, `attendance.schedule.save` (PUT) dan `attendance.schedule.copy` (POST), semuanya `attendance.manage`.

## HRIS (H3)

Host `hris.eloasispadel.com` (`config/hris.php`: `HRIS_HOST`, `HRIS_URL`; middleware `EnsureHrisHost`, loopback di lokal/testing/demo). Route `/hris` (`hris.home`), `/hris/face` (`hris.face.create|store`), semuanya `auth` + `can:attendance.self`, layout `HrisLayout` tanpa sidebar. Root host HRIS: tamu → `login?portal=hris`, karyawan → beranda HRIS. Akun yang hanya punya `attendance.self` (peran Karyawan) yang login di Team melihat halaman "Akun ini untuk absensi" dengan tombol ke HRIS, tidak dipindah host (BR-126). Mesin wajah `resources/js/lib/face` (YuNet + SFace di onnxruntime-web, dimuat dinamis hanya di halaman HRIS, model di Cache API). Admin: halaman Karyawan & Akun menampilkan status wajah, tombol Foto wajah (`attendance.faces.photo`), dan Reset wajah (`attendance.faces.reset`).

**HRIS H4:** beranda HRIS menampilkan jam server, shift hari ini, absen masuk/pulang hari kerja berjalan, tombol absen berikutnya, dan riwayat bulan ini. Halaman `/hris/punch/{in|out}` (`hris.punch.create|store`): lokasi GPS (akurasi terbaik maks 15 detik, berhenti ≤ 20 m), kamera depan, sidik di HP, foto potongan 320 px; bila server meminta alasan, foto dan lokasi dipakai ulang dan karyawan cukup menulis alasan. Pengguna login yang membuka halaman tamu (mis. `/login`) kini diarahkan ke `/` (sesuai izin) alih-alih `/dashboard`.

**HRIS H5:** halaman Absensi dibuka di tab **Hari ini** (kartu ringkasan, status per karyawan, catat manual/koreksi per jam), **Persetujuan** (foto absen di samping foto pendaftaran, alasan dan catatan karyawan, jarak/akurasi + tautan peta, jarak wajah, penanda curiga, Setujui/Tolak; angka antrean di tab), dan **Rekap bulanan**; tab Pengaturan mendapat kartu "Foto absen lama". Data tab dimuat hanya saat tab dibuka (`Inertia::optional` + partial reload). Route `attendance.punches.decide|manual|photo`, `attendance.photos.purge`.

**Kelola User (BR-130):** satu daftar semua akun, mengikuti pola Kelola Akses office-vue: cari, tab Aktif/Nonaktif/Semua dengan jumlah, pilihan jenis akun; kolom Nama (karyawan tertaut), Peran (+ "Disesuaikan"), Bisa buka, Modul (chip, +n), Status (+ login terakhir). Form Ubah di panel samping: identitas, peran, ringkasan "Bisa buka", centang per modul dengan rincian izin (tanda tambahan/dicabut), tombol kembalikan ke bawaan peran. Halaman Karyawan menautkan ke sini untuk mengatur akses.

**Username dan password default (BR-131):** halaman login meminta username atau email. Kelola User punya kartu "Password default akun baru" (lihat/ubah), kolom Username di form (usulan dari nama), email opsional, password awal opsional, tombol Reset password, dan lencana "Password sementara". Halaman Karyawan memakai field yang sama saat membuat atau mengubah akun. Halaman `/password/change` meminta password baru untuk akun berpassword sementara.

**Akses Academy di Kelola User (BR-132):** filter "Akun Academy", lencana peran Academy dan nama murid tertaut di tiap baris, blok "Akses Academy" di form Ubah (preset Murid/Coach/Admin Academy/Tanpa Academy, pilihan "Tautkan ke data murid", daftar kelas yang diajar). Dialog murid di Academy hanya menunjuk ke Kelola User.

**Academy murid di HP (BR-133):** menu bawah 5 tab, kartu "Kelas berikutnya" dan paket di Beranda, agenda per hari di Jadwal, dialog layar penuh di HP.

## Panduan pasang aplikasi (A4, BR-134)

`GET /install` (`install`, publik di Team, Academy, dan Absensi) menampilkan panduan iPhone/iPad, Android, atau komputer dan tombol pemasangan bila browser mendukungnya. Akses dari halaman masuk, menu akun/profil, dan header Absensi. Academy dan Absensi menampilkan ajakan pemasangan sekali di HP. Saat koneksi putus, navigasi penuh menampilkan halaman luring dengan tautan untuk kembali.

**Analitik coach (BR-136):** panel di `coach-sessions/Index.vue` (prop `analytics`, query `analytics=month|all`): total panggilan, jam coaching, customer dicoach (+ member aktif), total peserta, tabel per coach yang bisa dibuka untuk daftar customer (sesi, jam, terakhir, tautan profil bila `customer.view`). Service `CoachAnalyticsService`.

**Pagination (BR-137):** komponen `PaginationBar` untuk semua data `->paginate()`. Di bawah 640 px hanya panah + "Hal. x dari y"; mulai 640 px nomor halaman. Angka memakai pemisah ribuan. Halaman yang tetap mengirim baris sebagai array memakai prop `pagination` (paginator tanpa `data`): `events/Index`, `coach-sessions/Index`. `members/Index` menerima `members` (paginator) dan `filters {q, sort}`.

**Academy per halaman (BR-138):** `AcademyWorkspace::for($by, $section, ['session_ids', 'q', 'profile'])`. Props baru: `classesPage`, `studentsPage` + `studentFilters.q`, `assessmentsPage`, `enrollmentsPage`, `friendlyMatchesPage` (paginator, null di luar bagiannya), `profileStudentId`. `showProfile()` memanggil `router.reload({ data: { profile }, only: ['assessments', 'enrollments', 'profileStudentId'] })`. Controller mengambil id sesi dari kalender sebelum memanggil workspace.

**Event internal & private (F6-38, BR-139)** — form event diawali pilihan Sifat (Umum, Internal tim, Private klien); kolom dan pilihan jenis mengikuti sifatnya. Filter kelompok: Semua event, Umum, Murid Academy, Internal, Private klien (`audience=internal|private`), berlaku di Grid, Kalender, dan Daftar. Kalender menandai event tertutup dengan ikon gembok, dan pemegang `event.manage` bisa membuat event langsung dari tanggal (tombol +; di layar sempit setelah tanggal dipilih). Event baru mengikuti filter yang sedang dibuka. Sheet Excel Event mendapat kolom Sifat.
