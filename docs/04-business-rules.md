# 04 — Aturan Bisnis & Rumus

Setiap aturan punya ID (`BR-xx`) agar bisa dirujuk dari task dan test. Rumus diambil dari prototype; perubahan dari prototype ditandai **[BARU]**.

## Harga reservasi — `PricingService`

- **BR-01 Slot jam.** Untuk jam `h`, slot = `price_slot` dengan `start_hour ≤ h < end_hour`. Jika tidak ada, pakai slot dengan `end_hour` terbesar (perilaku prototype).
- **BR-02 Weekend.** Tanggal dianggap weekend jika Sabtu, Minggu, atau ada di `holidays` **[BARU]**.
- **BR-03 Harga lapangan.** `court_amount = Σ (h = start .. start+durasi−1) harga(h)`, dengan `harga(h) = weekend ? weekend_price : weekday_price`. Booking yang melintasi slot (mis. 17:00 2 jam) dihitung per jam.
- **BR-04 Raket.** `racket_amount = racket_qty × ClubSettings.racket_price`.
- **BR-05 Total.** `total_amount = court_amount + racket_amount − discount_amount` (diskon tidak boleh > court + racket).
- **BR-06 Snapshot.** Harga disimpan saat dibuat. Mengubah tarif tidak mengubah booking lama. Saat booking di-edit (tanggal/jam/durasi/lapangan/raket berubah), harga dihitung ulang.
- **BR-07 Quote.** Frontend meminta preview harga ke `GET /reservations/quote` → `{court_amount, racket_amount, total_amount, slot_name, is_weekend, has_conflict}`. Teks preview: "Weekday · slot Sore → Sewa lapangan Rp 360.000 + raket Rp 70.000 = Rp 430.000".

## Ketersediaan — `AvailabilityService`

- **BR-10 Jam operasional.** Durasi integer minimal 1 jam, boleh lebih dari 4 jam hingga jam tutup. Dialog booking di tengah; jam selesai dan durasi saling menyesuaikan dengan payload start_hour/duration_hours. `open_hour ≤ start_hour` dan `start_hour + duration ≤ close_hour`. Pesan: "Melebihi jam tutup (23:00)".
- **BR-11 Bentrok lapangan.** Bentrok jika ada reservasi lain (status ≠ cancelled, id ≠ yang sedang diedit) di tanggal & lapangan sama dengan `start < r.start + r.dur && r.start < start + dur`. Juga bentrok dengan `court_blocks` **[BARU]**.
- **BR-11a Blokir lapangan.** Blokir baru ditolak bila bertumpuk dengan booking aktif atau blokir lain pada tanggal dan lapangan sama (disetujui pengguna 2026-11-11). Jam mulai inklusif, jam selesai eksklusif; blokir yang hanya bersambung diperbolehkan. Jam bilangan bulat 0–24, mulai < selesai, dan alasan wajib. Reservasi batal tidak menghalangi blokir. Mutasi blokir membutuhkan `settings.operational` dan tercatat di log aktivitas.
- **BR-12 Kunci DB [BARU].** Simpan reservasi di `DB::transaction`: hapus slot lama → insert `reservation_slots` per jam. Pelanggaran UNIQUE ditangkap (`UniqueConstraintViolationException`) → error validasi "Jadwal bentrok — pilih jam/lapangan lain".
- **BR-13 Reservasi batal** tidak memblokir jadwal (slot dihapus) dan tidak dihitung omset/okupansi.
- **BR-14 Bentrok coach.** Sesi coach bentrok jika coach sama, tanggal sama, status ≠ cancelled, dan rentang waktu (menit) overlap. Penulisan mengunci baris coach sebelum kunci lapangan; pengecekan konflik memakai current read. Sesi bersambung diperbolehkan.
- **BR-15 Sesi coach + lapangan [BARU].** Jika sesi coach memilih lapangan, sistem membuat reservasi lapangan terkait (`source = other`, catatan "Sesi coach {nama coach}", pelanggan = murid, durasi dibulatkan ke atas per jam). Sewa lapangan **ditagih terpisah dengan harga normal** BR-03 (ADR-008); reservasi dibuat berstatus DP dengan dibayar 0 sampai pelanggan membayar. Bentrok lapangan (BR-11/12) membatalkan penyimpanan sesi. Untuk sesi per jam yang dimiliki modul Sesi Coach (booking_managed=false), ubah jadwal/lapangan sesi → reservasi terkait ikut diperbarui; batal sesi → reservasi terkait ikut batal. Untuk coaching tambahan dari booking (booking_managed=true), gunakan reservasi yang sama tanpa membuat reservasi kedua. Jadwal/coach/peserta diubah melalui Reservasi; modul Sesi Coach boleh mengubah status/catatan tetapi menolak perubahan identitas/jadwal walaupun Owner. Membatalkan/menghapus coaching tambahan tidak membatalkan lapangan. Membatalkan/menghapus booking ikut membatalkan coaching tambahannya dan membersihkan posting sumbernya.
- **BR-16 Booking berulang mingguan.** Jumlah minggu 1–12 adalah total tanggal termasuk tanggal awal, selanjutnya berselisih 7 hari. Server membuat UUID `recurring_group` yang sama untuk semua booking dalam batch dan memanggil `SaveBooking` (membungkus CreateReservation dan coaching opsional) per tanggal agar harga, slot, posting, dan log mengikuti aturan biasa. Booking/blokir/coach yang bentrok dilewati dan dikembalikan sebagai `skipped[{date, reason}]`; booking berhasil dikembalikan sebagai `created[]`. **Pembayaran awal hanya pada booking pertama yang berhasil dibuat**, meskipun tanggal awal dilewati; booking berikutnya memakai DP Rp 0 (disetujui pengguna 2026-11-11). Mode pengakuan omset BR-31 tetap berlaku. Validasi non-bentrok atau kegagalan tak terduga membatalkan seluruh batch; setiap konflik ditangani melalui savepoint sehingga tanggal valid tetap dapat dibuat. Tidak ada slot/pembayaran/posting untuk tanggal yang dilewati. Izin: `reservation.create`.
- **BR-17 Kehadiran reservasi.** `SetAttendance` menerima `checked_in` (Hadir), `no_show` (Tidak Hadir), atau null untuk reset. Wajib `reservation.update`; reservasi batal ditolak di Action termasuk untuk Owner dan reset. Action mengunci dan membaca ulang reservasi; perubahan dicatat dengan aktor serta nilai sebelum/sesudah, permintaan nilai sama tidak menggandakan log. Kehadiran tidak mengubah slot, pembayaran, status pembayaran, harga, maupun buku besar. Jumlah no-show per pelanggan hanya mencakup reservasi non-batal dan non-terhapus; jika kemudian dibatalkan, kehadiran lama tetap disimpan sebagai riwayat tetapi tidak dihitung (disetujui pengguna 2026-11-11).

- **BR-17 Coaching opsional per booking.** Pilih Tanpa coaching atau Dengan coaching, lalu coach dan jumlah peserta. Tarif berbeda menurut coach: rate_per_participant_session × participant_count untuk seluruh sesi, tidak dikali durasi. Contoh Rp150.000 × 3 peserta = Rp450.000 untuk booking 2 jam, ditambah lapangan/raket. Fee coach tetap fee_snapshot × durasi jam. Pembayaran DP/Lunas booking hanya lapangan/raket; coaching ditagih terpisah dan mengikuti posting Sesi Coach BR-32. Diskon booking hanya lapangan/raket (BR-05). Jumlah peserta integer 1–65535 (batas penyimpanan); harga/total harus muat integer Rupiah. Tarif null berarti belum diatur dan ditolak; Rp0 berbeda dari null. Coach nonaktif tidak bisa dipilih baru, coach yang sudah terikat dapat mempertahankan snapshotnya. Harga peserta dan fee disimpan sebagai snapshot: perubahan master tidak mengubah booking lama; ganti coach mengambil snapshot coach baru, ubah peserta mengalikan tarif tersimpan, ubah durasi hanya mengubah fee dan biaya lapangan. Melepas coaching membatalkan sesinya; mengaktifkan kembali harus melalui Reservasi untuk membuat sesi baru dan mempertahankan riwayat snapshot sesi batal; modul Sesi Coach menolak mengaktifkan ulang sesi tambahan yang sudah batal. Seluruh perubahan booking/slot/payment/coaching/ledger/activity atomik; konflik mengembalikan semuanya. Mengelola coaching membutuhkan coach-session.manage selain izin booking, diperiksa di Action/server. Tanpa izin itu hanya perubahan booking yang tidak mengubah coaching/identitas/jadwalnya yang boleh. Booking legacy per jam mempertahankan tarifnya; jadwal/identitasnya dikelola dari Sesi Coach. Quote menampilkan rincian serta total gabungan server, bukan menggabungkan pembayaran atau posting dua sumber.

- **BR-18 Tampilan jadwal.** Mendukung daily/weekly/monthly dan grid/table dengan izin reservation.view yang sama. Default hari ini Asia/Jakarta dan grid harian; rentang inklusif mengikuti BR-50 (minggu Senin–Minggu), termasuk bulan kabisat dan lintas tahun. Jadwal hanya memuat reservasi non-batal/non-terhapus; riwayat batal ada di daftar Reservasi. Ringkasan seluruh periode memakai BR-54/55 termasuk pengurangan court block dan tidak berubah oleh pagination tabel. Pergantian tampilan/periode hanya membaca data, tidak mengubah harga, pembayaran, kehadiran atau ledger. Klik kalender membawa tanggal/lapangan yang sesuai ke form; validasi booking tetap BR-07/10/11.

- **BR-19 Jadwal live & follow-up manual.** Waktu memakai server Asia/Jakarta. Server menghasilkan batas fase: Terjadwal sebelum H-15 menit mulai, Segera mulai [mulai−15 menit, mulai), Berlangsung [mulai, selesai−15 menit), Segera selesai [selesai−15 menit, selesai), Selesai sejak jam selesai. Batas awal inklusif/akhir eksklusif; frontend memilih interval yang diberikan dan menampilkan countdown/jam, tanpa menghitung aturan harga atau mengubah status bayar/kehadiran/ledger. Garis sekarang hanya pada tanggal/jam operasional yang sedang ditampilkan. Data dipoll 30 detik dan dijeda saat form/dialog aksi dibuka; jam berjalan di browser dari snapshot server dengan elapsed time monotonic. Booking batal/terhapus tidak ikut. Follow-up membutuhkan reservation.view pada route dan reservation.update untuk payload tautan. Server menormalisasi nomor HP yang sudah mengikuti format pelanggan 08… ke 62…, membatasi pola nomor seluler; nomor kosong/tidak valid tidak menghasilkan tautan. Pesan kedatangan untuk fase sebelum mulai, pesan batas waktu untuk sesi berjalan, tanpa tautan setelah selesai. Pesan menyebut pelanggan, kode, tanggal, lapangan dan jam WIB; teks di-URL-encode. Tombol membuka wa.me/draf di tab baru, staf menekan Kirim sendiri. Tidak ada API WhatsApp, cron, pengiriman otomatis atau pencatatan seolah pesan sudah terkirim. Ambang 15 menit dan alur draf disetujui pengguna.

## Status & pembayaran reservasi

- **BR-20** Status `paid` jika `paid_amount ≥ total_amount`, `down_payment` jika belum, kecuali `cancelled`. Status dihitung ulang setiap ada pembayaran. `paid_amount = Σ payments.amount` (refund dicatat sebagai payment negatif bertipe refund).
- **BR-21** Saat membuat reservasi, kasir memilih "Lunas" (otomatis buat 1 payment = total) atau "DP" (isi nominal DP, boleh 0).
- **BR-22** Pembayaran boleh **bertahap, berapa kali pun** (DP → cicilan → pelunasan); setiap pembayaran = 1 record `payments`. Total pembayaran tidak boleh melebihi `total_amount`.
- **BR-23 Pembatalan dengan pembayaran [BARU, ADR-015].** Jika `paid_amount > 0`, dialog batal meminta pilihan: **Dikembalikan** (buat payment refund negatif sebesar yang dikembalikan; boleh sebagian) atau **Hangus**. Kolom `forfeited_amount` = sisa dana yang tidak dikembalikan. Default pilihan: Dikembalikan.

## Posting keuangan — `FinancePostingService`

- **BR-30 Sinkronisasi.** `sync(Model $source, ?income, ?expense)`: hapus semua transaksi milik `source`, lalu buat ulang yang nominalnya > 0. Idempoten (boleh dipanggil berkali-kali). Dalam satu DB transaction.
- **BR-31 Reservasi — pengakuan omset fleksibel (ADR-005).** Mode diambil dari `ClubSettings.revenue_recognition`:
    - **`full`** (default, sama dengan prototype): status ≠ cancelled → income `court_rental` = court_amount − discount, income `racket_rental` = racket_amount, tanggal = **tanggal main**, berapa pun yang sudah dibayar.
    - **`paid`**: satu pasang transaksi **per pembayaran** (bukan refund), tanggal = tanggal `paid_at`. Nominal pembayaran dialokasikan proporsional: `racket = round(amount × racket_amount / total_amount)`, `court = amount − racket`.
    - Cancelled (kedua mode): semua transaksi reservasi dihapus, lalu bila `forfeited_amount > 0` dibuat income `forfeited_deposit` "DP hangus {kode}" bertanggal tanggal pembatalan.
    - Dihapus permanen → sync kosong.
    - Setiap pembayaran, refund, edit, atau pembatalan memanggil ulang `sync` untuk reservasi tsb.
- **BR-31a Ganti mode.** Mengubah `revenue_recognition` di Pengaturan → job `ResyncReservationPostings` memanggil `sync` untuk semua reservasi (chunk 500, idempoten). UI menampilkan peringatan: "Angka omset periode lalu akan berubah sesuai mode baru." Perubahan dicatat di activity log.
- **BR-32 Sesi coach.** Status `completed` → income `coach_booking` = participant_rate_snapshot × participant_count untuk coaching booking baru, atau rate_snapshot × jam untuk sesi per jam lama; expense `coach_fee` tetap fee_snapshot × jam (jam = duration_minutes/60), tanggal = tanggal sesi. Status lain → sync kosong.
- **BR-33 Event.** Proyeksi pendaftar kali biaya dan budget hanya estimasi. Penerimaan/pengeluaran aktual dicatat per bukti ke event_finance_entries (integer Rupiah positif, tanggal aktual, metode, uraian, token UUID idempoten) dan diposting atomik via FinancePostingService. Mengubah jumlah peserta/budget tidak mengganti transaksi. Posting lama tidak dikoreksi otomatis: admin event.post-finance harus mengonfirmasi rekonsiliasi saldo aktual; snapshot posting lama masuk audit sebelum penggantian. Event dengan transaksi aktual tidak dapat dihapus.
- **BR-34 Partnership.** Aksi manual: income `sponsorship` = contract_value, expense `marketing` = cost, tanggal = start_date. Deskripsi income "{nama} — {partner}".
- **BR-35 Member.** Daftar dengan centang "catat iuran bulan pertama" → membership_period(registration) + income `membership`. Perpanjang → membership_period(renewal) + income `membership` bertanggal hari ini.
- **BR-36 Payroll.** `RunPayroll(period)`: jumlah `monthly_salary` karyawan aktif; tolak jika 0 atau `period` sudah ada (**[BARU]** anti dobel). Buat `payroll_runs` + expense `salary` "Gaji bulan Jul 2026 (5 karyawan)".

  Periode harus berformat `Y-m`; pengeluaran bertanggal hari pencatatan, bukan tanggal periode gaji. `details` menyimpan snapshot ID, nama, dan gaji seluruh karyawan aktif saat pencatatan. Perubahan/penghapusan master karyawan tidak mengubah snapshot atau pengeluaran lama. Payroll dan posting buku besar disimpan dalam satu transaksi; UNIQUE `payroll_runs.period` menjaga dua request bersamaan agar tidak menggandakan pengeluaran. Tidak ada endpoint edit/hapus payroll.
- **BR-37** Transaksi dengan `source` tidak bisa diedit/dihapus dari menu Keuangan (tampil ikon 🔗 "otomatis dari modul X").
- **BR-38** Menghapus sumber (event, partnership, sesi, reservasi) ikut menghapus transaksinya (konfirmasi: "Entri keuangan terkait juga dihapus").

## Member

- **BR-40** Daftar: `start_date` default hari ini, `end_date` default start + 1 bulan, `monthly_fee` default `ClubSettings.default_member_fee`.
- **BR-41** Perpanjang 1 bulan: `base = end_date ≥ today ? end_date : today`; `end_date = base + 1 bulan`.
- **BR-42** Status Aktif jika `end_date ≥ today`, selain itu Expired. "Potensi iuran/bulan" = Σ monthly_fee member aktif.

Ketentuan Member yang disetujui (2026-11-11): penambahan satu bulan memakai tanggal akhir bulan berikutnya bila tanggal asal tidak tersedia (`addMonthNoOverflow`, contoh 31 Jan → 28/29 Feb). Edit pelanggan/iuran/tanggal member tidak mengubah snapshot `membership_periods` atau posting lama; perpanjangan berikutnya memakai iuran dan tanggal akhir terbaru. Hapus member menghapus seluruh periode beserta posting terkait (BR-38), tetapi menyimpan pelanggan. Member baru tanpa HP tetap disimpan sebagai pelanggan karena `customer_id` wajib; normalisasi/pencocokan HP tetap melalui `CustomerResolver`.

## Coach

- **BR-45** Peringatan (bukan blokir) jika `fee_per_hour > rate_per_hour`: "Fee coach lebih besar dari tarif customer (klub rugi per sesi)".
- **BR-46** Coach yang punya riwayat sesi tidak bisa dihapus — hanya dinonaktifkan.
- **BR-47** Statistik kartu coach "bulan ini": jumlah sesi & total jam (status ≠ cancelled) pada bulan berjalan.

## Dashboard — `MetricsService`

**Periode (`PeriodResolver`)** dari query `?period=daily|weekly|monthly|yearly&date=YYYY-MM-DD&month=1-12&year=YYYY`:

- **BR-50** daily = tanggal itu; weekly = Senin–Minggu yang memuat tanggal; monthly = tgl 1 – akhir bulan; yearly = 1 Jan – 31 Des.
- **BR-51** Default: monthly, bulan & tahun dari tanggal transaksi/reservasi terakhir (perilaku prototype); jika belum ada data → hari ini.

**KPI (dalam rentang [a, b])**

- **BR-52** Omset = Σ transactions income. Pengeluaran = Σ transactions expense. Profit = Omset − Pengeluaran. Margin = Profit / Omset.
- **BR-53** Target (hanya periode monthly): `Omset / target_monthly_revenue`.
- **BR-54** Booking lapangan = jumlah reservasi status ≠ cancelled.
- **BR-55 Okupansi** = Σ duration_hours reservasi non-batal ÷ kapasitas; kapasitas = Σ per hari (jumlah lapangan aktif × (close − open)) − jam `court_blocks` **[BARU]**. Ditampilkan "X jam dari Y jam".

  Pengurangan blokir hanya untuk lapangan aktif dan irisan jam operasional. Setiap jam dihitung sekali (termasuk bila ada data historis bertumpuk); kapasitas nol menghasilkan okupansi 0. KPI, ringkasan jadwal, dan grafik okupansi memakai perhitungan server yang sama.
- **BR-56** Sesi coach = jumlah sesi non-batal di rentang. Member aktif = jumlah member `end_date ≥ today` (tidak tergantung periode).

**Grafik & tabel**

- **BR-57 Bucket.** Jika rentang ≤ 62 hari → per hari (label `d/m`); selain itu per bulan (label Jan..Des).
- **BR-58** Tren: bar Omset + line Profit per bucket. Okupansi: line % per bucket (0–100).
- **BR-59** Komposisi omset: donut per kategori income (hanya nilai > 0, urut terbesar). Pengeluaran: donut per kategori expense.
- **BR-60** Sumber booking: per `source` → jumlah & Σ total_amount (non-batal). Pendapatan lain per kategori: income selain `court_rental` & `racket_rental`.
- **BR-61** Event mendatang: `end_date ≥ today`, status ∉ {completed, cancelled}, urut start_date, maks 5. Promo aktif: partnership status active, maks 6.

## BEP & ROI — `BreakEvenService` (tidak tergantung filter periode)

- **BR-70** Akumulasi profit = Σ income − Σ expense **seluruh** transaksi.
- **BR-71** Lama beroperasi (bulan) = `max(1, (thnSekarang − thnMulai) × 12 + (blnSekarang − blnMulai) + 1)` dari `operation_start_date`.
- **BR-72** Rata-rata profit/bulan = akumulasi ÷ lama beroperasi.
- **BR-73** Sisa menuju BEP = `max(0, investasi − akumulasi)`. Progress = `max(0, akumulasi / investasi × 100)` (bar dibatasi 100%).
- **BR-74** Estimasi BEP: jika sisa ≤ 0 → "✅ Tercapai"; jika rata-rata ≤ 0 → "Belum profitabel"; selain itu "± ⌈sisa ÷ rata-rata⌉ bulan lagi".
- **BR-75** ROI tahunan = rata-rata × 12 ÷ investasi × 100 (%).

Ketentuan BEP yang disetujui pengguna (2026-11-11): investasi Rp 0 menampilkan "Investasi belum diatur"; sisa/progres/ROI/estimasi dikirim null dan tidak dihitung. Akumulasi serta rata-rata profit tetap tersedia. Rata-rata profit untuk tampilan dibulatkan ke Rupiah terdekat (HalfUp, pecahan tepat setengah menjauhi nol). Estimasi bulan memakai pecahan rata-rata asli melalui `ceil(sisa × bulan_operasi / akumulasi_profit)`, bukan nilai tampilan yang sudah dibulatkan. Semua nominal DTO tetap integer Rupiah; hanya persentase berupa float. BEP tersedia untuk yang berizin walaupun belum ada transaksi/data operasional.

## Laporan

- **BR-90** `report.view` untuk halaman; `report.export` untuk meminta/mengunduh. Tujuh sheet dasar tersedia melalui izin ekspor; sheet Member perlu `member.view`, Karyawan perlu `employee.view` (keputusan pengguna). Hanya pembuat boleh mengunduh, termasuk Owner. Job memeriksa akun aktif/izin ekspor dan mempersempit scope bila izin modul dicabut; unduhan memeriksa ulang seluruh scope file.
- **BR-91** Rentang tanggal inklusif dan akhir tidak boleh sebelum awal. Reservasi/sesi/ledger mengikuti tanggal bisnis. Event/Promo/Member dicakup bila periode beririsan; akhir promo null berarti tanpa batas. Karyawan dicakup jika mulai bekerja paling lambat akhir rentang (keputusan pengguna). Data master merupakan nilai saat ekspor, bukan rekonstruksi historis.
- **BR-92** Ringkasan bulanan memakai ledger (BR-52..54) dan reservasi non-batal/kapasitas (BR-55), dibatasi bagian bulan dalam rentang pilihan. Uang tetap angka integer, nol tetap ditulis, string tidak dieksekusi sebagai formula. Query detail diproses per chunk dengan urutan ID stabil. Berkas privat hanya siap setelah penulisan sukses; kegagalan worker tampil sebagai gagal, tanpa pesan internal. Nama file `El Oasis - Laporan {tanggal-akhir}.xlsx`.
- **BR-93** PDF bulanan memakai `report.export`, bulan 1–12 dan tahun 2000–2100. KPI dan kategori mengikuti satu bulan penuh inklusif (BR-50, 52..56, 59); BEP/ROI mengikuti seluruh buku besar saat cetak (BR-70..75), bukan rekonstruksi posisi akhir bulan pilihan. Member aktif juga mengikuti tanggal cetak (BR-56). Dokumen memberi keterangan cakupan serta waktu cetak. Unduh langsung tanpa antrean/file publik, tercatat di activity log, dengan nominal integer Rupiah dan kondisi investasi nol tetap berlaku. Nama file `El Oasis - Laporan Bulanan YYYY-MM.pdf`.

## Impor Prototype

- **BR-94** Impor sekali ke data operasional kosong; master/akun awal boleh ada. Simpan semua modul/settings/posting/marker/audit secara atomik; simulasi memakai jalur yang sama lalu rollback. Snapshot lap/rk/total reservasi dipertahankan; Lunas menjadi paid + payment total, DP dibayar Rp 0, Batal tanpa slot/penerimaan/hangus. Konflik lapangan/coach termasuk reservasi sesi BR-15 menggagalkan seluruh impor. Event/promo diposting hanya jika ada link sumber; baris linked tidak disalin sebagai transaksi manual. Iuran/gaji tanpa link tetap manual agar tidak ganda. Tiga keputusan ini disetujui pengguna. Referensi/enum/nominal/tanggal invalid tidak boleh dilewati diam-diam. Tampilkan jumlah serta selisih omset prototype dan ledger baru; mode pengakuan omset target tetap berlaku. Metadata payment Lunas memakai tanggal main dan metode Lainnya dengan catatan metadata asli tidak tersedia, disetujui pengguna (ADR-038); lihat docs/12.

## Notifikasi

- **BR-95** Pengingat member tepat H-3 untuk akun aktif dengan member.view + member.renew; booking non-batal/non-terhapus dengan sisa tagihan pada tanggal main untuk reservation.view + reservation.update. Sekali per penerima/jenis/sumber/tanggal siklus, termasuk sesudah ditandai dibaca. Periode/tanggal baru dapat menghasilkan pesan baru. Jika sumber hilang/berubah, booking lunas/batal atau izin dicabut, pesan lama tidak tampil/tidak dihitung tanpa menghapus row. Semua keputusan audience/timing/relevansi disetujui pengguna. Inbox dan status baca hanya milik akun sendiri, termasuk Owner. ReportReady tetap mengikuti pemilik/izin export/sheet; source URL dibangun server. Tidak memengaruhi uang, slot atau status operasional. Pengguna menonaktifkan otomatisasi operasional: tidak ada jadwal pengingat, queue worker atau backup pada scheduler aplikasi. Ekspor Excel berjalan sinkron saat diminta, tetap dengan izin dan file privat. Perintah pemeliharaan tetap dapat dipanggil manual.

## Format tampilan

- **BR-80** Semua nominal Rupiah ditampilkan penuh dengan pemisah ribuan titik, misalnya `Rp 1.500.000` dan `Rp 3.500.000.000`, termasuk kartu dashboard, target, ringkasan dan grafik. Tidak memakai singkatan jt/M atau membulatkan ke jutaan; angka negatif memakai `-Rp 1.500.000`. Nilai transaksi/rumus tidak berubah.
- **BR-81** Tanggal: `16 Jul 2026`; bulan singkat: Jan Feb Mar Apr Mei Jun Jul Agu Sep Okt Nov Des. Jam: `07:00`.

## Inventaris dan Academy (13 November 2026)

- **BR-96 Inventaris umum.** Stok tersedia/rusak integer per satuan, saldo 0-1.000.000. Masuk/keluar menambah/mengurangi tersedia; rusak memindahkan tersedia ke rusak; perbaikan membaliknya; penghapusan rusak mengurangi rusak. Row lock, transaksi, tanggal maksimal hari ini, jumlah positif dan catatan wajib. Barang nonaktif menolak mutasi. Riwayat tidak diubah; koreksi melalui mutasi baru. Stok rendah = tersedia <= minimum untuk barang aktif. Tidak ada posting uang.
- **BR-97 Identitas Academy.** Satu users/APP_KEY/database sessions dengan Team. Login, 2FA, logout, nonaktif dan permission berlaku bersama. Otorisasi berdasarkan permission serta kepemilikan coach/profil murid. student_id kiriman tidak mengubah pemilik portal. Pengajuan calon murid publik tervalidasi/throttle tidak membuat akun atau pendaftaran paket.
- **BR-98 Kelas dan jadwal bersama.** Seluruh sesi/court block atomik, satu bentrok menggagalkan batch. Coach aktif/berizin, konflik coach Team-Academy dua arah. Court block dibulatkan keluar ke jam penuh; jadwal coach tetap menit asli. Tidak menagih court lagi. Blokir Academy hanya dibuka melalui pembatalan kelas; sesi selesai/pembayaran dipertahankan, blokir sesi belum selesai dibuka. Jadwal tersimpan tidak diedit, gunakan siklus baru. Tanggal payload tetap tanggal WIB tanpa mundur karena UTC.
- **BR-99 Paket, absensi dan pengganti.** Satu pendaftaran aktif/menunggu per murid, kapasitas dengan lock dan program harus sesuai. Harga/kuota di-snapshot. Hadir/alpa memakai kuota; izin memberi pengganti hingga batas paket, izin berlebih memakai kuota. Pengganti pada kelas lain berlevel sama dalam siklus dan kapasitas sesi (termasuk tempat peserta yang sudah izin). Pesanan tempat mengunci jatah; batal sesi melepas pesanan belum dipakai. Absensi tidak boleh melebihi kuota atau menghapus jatah terpakai. Izin terlambat memerlukan persetujuan khusus. Pembayaran satu kali via FinancePostingService kategori academy_fees; nominal sesuai snapshot, null berbeda dari Rp0.
- **BR-100 Evaluasi dan kompetisi.** Enam aspek 1-5 (langkah 0,5) dan tujuh tes integer 0-10 wajib lengkap; laporan/rata-rata/promosi di server. Promosi hanya evaluasi akhir yang lolos program asal. Video memerlukan persetujuan dan disembunyikan bila dicabut. Rating mengikuti rumus porsi poin prototype secara kronologis. Empat pemain per laga berbeda; total skor turnamen sesuai poin. Americano meratakan main/mengurangi pengulangan; Mexicano menunggu skor sebelum ronde berikutnya; tim tetap berimbang lalu round robin. Klasemen individual memakai poin cetak, tim tetap 3/1/0 lalu selisih/poin cetak. Rincian [docs/18](18-inventory-academy.md).

Satuan inventaris dikunci setelah pergerakan pertama agar saldo dan riwayat tidak berubah makna; perbedaan satuan menggunakan barang baru. Saldo tidak bisa ditimpa melalui form master.

## Kalender dan event bersama Academy–Team

- **BR-101 Kalender Academy.** Tampilan Hari/Minggu/Bulan, default minggu berisi Senin–Minggu dari hari ini WIB. Bulan menampilkan minggu lengkap, tanggal di luar bulan dibedakan. Navigasi tanggal di server menangani kabisat/lintas tahun dan akhir bulan tanpa overflow. Sesi memakai jam/menit tersimpan; warna kelas stabil lintas tampilan, jenis event/turnamen punya warna kategori dan label. Sesi beririsan diberi lajur terpisah, sesi bersambung tidak dianggap beririsan. Kegiatan multi-hari muncul pada seluruh tanggal yang dicakup. Coach/murid hanya menerima jadwal kelas sesuai scope; event draft tidak ditampilkan ke portal murid. Kalender tidak menulis slot, pembayaran, atau mengubah status.
- **BR-102 Event bersama.** `club_events` menjadi identitas/metadata event yang sama di Team dan Academy. `academy_tournaments.club_event_id` UNIQUE menghubungkan pengaturan kompetisi, peserta, ronde dan skor. Membuat turnamen Academy membuat satu event; mengatur kompetisi untuk event Team memakai event yang ada. Nama, tanggal, deskripsi, biaya daftar dan status disinkronkan atomik melalui Action/Service; pendaftar mengikuti peserta Academy bila tertaut. Lock: event → turnamen → pertandingan. Jadwal/biaya daftar terkunci setelah pertandingan dibuat; mulai kompetisi wajib melalui Academy, selesai memerlukan ronde/skor lengkap, batal menutup pendaftaran/skor dan mengecualikan hasil dari rating sambil mempertahankan riwayat. Event tertaut tidak dihapus langsung. Anggaran/sponsor/realisasi milik Team dipertahankan. Biaya daftar null berarti belum ditetapkan, berbeda dari Rp0; proyeksi null menjadi nol. Posting keuangan tetap manual/idempoten di Team via FinancePostingService dari event yang sama, tidak dibuat otomatis oleh sinkronisasi. Satu koneksi/database MySQL untuk kedua portal, tanpa database Academy terpisah.

- **BR-103 Website publik.** Host utama/www menampilkan website publik hanya bila PUBLIC_WEBSITE_ENABLED aktif. Host Team mempertahankan alur operasional; Academy untuk portal login dan promosi lama menuju /#academy website utama. Preview noindex dan canonical utama. Katalog hanya program aktif, paket aktif dari program aktif atau paket umum. Pengajuan membuat permohonan pending melalui Action Academy yang sama, tanpa akun, enrollment atau posting uang; paket program nonaktif ditolak meskipun ID dimanipulasi. Tidak membagikan data murid/rubrik/keuangan.

- **BR-104 Follow-up calon Academy.** Service server hanya menyediakan tautan wa.me bagi pengguna berizin academy.manage untuk permintaan prospect pending. Nomor Indonesia dinormalisasi dari 08/62/+62, format tidak valid menghasilkan petunjuk tanpa tautan. Draf mencantumkan nama calon dan informasi paket aktif yang tersedia (nominal Rupiah penuh, null bukan gratis), atau ajakan memilih program bila paket hilang/nonaktif. Membuka draf tidak mengirim pesan, mengubah status, mencatat pesan terkirim, membuat akun atau transaksi. Admin memeriksa/mengirim manual melalui WhatsApp.

- **BR-105 Proses calon menjadi murid.** Persetujuan prospect oleh academy.manage wajib melengkapi nama/WhatsApp, paket dan program aktif, tanggal mulai serta pilihan kelas opsional. Profil aktif baru dibuat dengan consent video/komunitas false dan tanpa akun; nomor dinormalisasi. Bila nomor sudah tercatat, admin memilih profil aktif yang sesuai atau mengonfirmasi kontak wali bersama untuk membuat profil murid berbeda; tidak menimpa atau menggabungkan profil berdasarkan nomor. Pendaftaran memakai EnrollAcademyStudent dan snapshot kuota/harga, aktif jika kelas dipilih atau waiting bila belum ada kelas; tidak otomatis dianggap lunas. Request disetujui dan student_id ditautkan hanya setelah seluruh proses berhasil. Lock request lalu setting Academy menyerialisasi konversi, kemudian student/class; replay ditolak dan kegagalan validasi/kuota mengembalikan semua mutasi termasuk audit. Penolakan tidak membuat profil/paket. Tidak membuat akun, ledger, pesan atau consent otomatis.

- **BR-106 Host Academy.** Portal dan endpoint mutasi /academy hanya menerima host persis academy.host, terlepas dari permission/owner. Host salah ditolak 404 sebelum auth/authorization. Loopback localhost/127.0.0.1/::1 hanya di environment local/testing/demo, tidak production. academy/start/apply lama juga tidak tersedia di Team; hanya host Academy dan, setelah website diaktifkan, host website utama untuk bagian publik. Pengajuan publik memakai academy-enquiries (CSRF/throttle/validasi Action tetap), bukan akses portal. Login dan tautan lintas portal menuju host Academy, sesi bersama dan izin server tetap wajib.


- **BR-107 Alokasi event.** Event Team yang memakai lapangan memilih lapangan aktif dan jam operasional; kegiatan luar boleh tanpa alokasi. Alokasi memblokir seluruh tanggal (maksimal 31 hari), atomik dengan event dan pengecekan booking/blokir pada lock lapangan. Edit memindahkan blokir, pembatalan melepasnya; pengulangan tidak menggandakan blokir. Turnamen Academy wajib memilih cukup lapangan fisik dan rentang yang mencakup jam mulai; turnamen lama harus dialokasikan sebelum dimulai. Blokir event hanya dikelola dari sumbernya.

- **BR-108 Ruang lingkup dan permintaan.** Event umum/luar dan event khusus Academy memakai identitas agenda bersama dengan audience berbeda; kompetisi Academy hanya menerima murid, tetap tersinkron dengan Team. Dashboard menampilkan maksimal delapan permintaan pending dan jumlah keseluruhan; menu Permintaan masuk menyediakan pencarian, filter status dan pagination 20 baris termasuk riwayat. Scope izin/kepemilikan tetap berlaku. Pelanggan dan membership memakai identitas Customer yang sama; profil murid tetap terpisah. Sesi coach privat baru diarahkan ke booking coaching, tarif per peserta per sesi (tanpa pengali durasi), sedangkan kelas Academy memakai enrollment paket.

## Investasi dan aktivitas pelanggan (24 November 2026)

- **BR-109 Halaman Investasi.** `investment.view` membuka halaman dan panel BEP/ROI (BR-70..75, tidak berubah, tidak mengikuti filter). `investment.view-reports` membuka laporan keuangan: filter bulan awal-akhir inklusif (maksimal 120 bulan; default sejak mulai operasi atau transaksi pertama sampai bulan ini atau transaksi terakhir, sehingga total sama dengan akumulasi BEP), ringkasan, tabel per bulan beserta akumulasi, pendapatan dan pengeluaran per kategori beserta porsi, serta rincian transaksi (lihat saja, 25 per halaman). Semua dari buku besar. Tanpa izin laporan, datanya dikirim null termasuk partial reload. Dashboard tidak lagi memuat BEP. PDF bulanan memuat bagian BEP hanya bagi pemilik `investment.view`.
- **BR-110 Kunjungan pelanggan.** Datang = jumlah tanggal berbeda dari reservasi tidak batal, tidak dihapus, bukan Tidak Hadir, dan sudah mulai (tanggal lewat, atau hari ini dengan jam mulai sudah tercapai atau sudah check-in), ditambah sesi coach Selesai yang tidak punya reservasi. Beberapa booking sehari = satu kunjungan. Lama main = jumlah durasi booking (menit) + durasi sesi coach tersebut. Rata-rata = lama main / datang. Kehadiran kosong tetap dihitung datang. Booking tanpa pelanggan (walk-in tanpa HP) tidak terhitung. Coach tersering dari sesi Selesai. Peringkat dan daftar bisa dibatasi 30/90/365 hari; Tidak hadir dan Total belanja selalu sepanjang waktu.


## BR-112 Direktori komunitas

Nama komunitas unik dalam kota yang sama, termasuk ketika kota belum diisi. Satu komunitas punya paling banyak satu ketua. Satu pelanggan dapat terdaftar sekali pada tiap komunitas dan dapat terdaftar di beberapa komunitas. Pengarsipan menyembunyikan profil beserta data terkait. Nomor WhatsApp pengurus dibatasi oleh izin dan tidak ditulis ke log aktivitas komunitas.


### BR-113 — Analisa aktivitas komunitas

Main komunitas dihitung sekali per komunitas dan tanggal WIB. Durasi bermain dan total menit seluruh lapangan dicatat terpisah. Tanggal masa depan tidak masuk analisa. Peringkat memakai jumlah main pada periode 30/90/180 hari atau sepanjang waktu, dengan tren relatif terhadap periode sebelumnya yang sama panjang. First/last play, hari sejak main terakhir dan pola keterlambatan memakai seluruh riwayat. Rata-rata pemain mengabaikan catatan tanpa jumlah pemain. Hari dan jam aktual ditampilkan bersama jadwal yang dimasukkan di profil.
