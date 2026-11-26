# 26 — Plan: Revisi tampilan lanjutan (halaman lain)

Status: **rencana, belum ada kode** (26 November 2026). Lanjutan dari [24](24-revisi-tampilan-plan.md) (R0–R4 sudah dibuat, menunggu merge). Satu PR per fase.

## Permintaan pengguna

"Bisa ga kamu redesign ulang page yang lain, buat plan dulu." Halaman yang sudah didesain ulang di R0–R4: Jadwal Lapangan (denah), detail pembayaran reservasi, Member & Komunitas (daftar, iuran, analisa, profil), Inventaris, Event & Turnamen. Dokumen ini mencakup sisanya di aplikasi Team.

## Gaya yang dipakai (sama dengan R1–R4)

Semua fase memakai pola dan komponen yang sudah ada, supaya seluruh aplikasi terasa satu:

| Pola | Komponen |
| --- | --- |
| Judul di atas, tombol utama kanan atas, tab/filter di bawah judul | `PageHeader`, `ViewToggle` |
| 4 kartu ringkasan berikon dengan garis warna | `KpiCard` (`icon`, `tone`) |
| Status berikon, teks selalu tampil | `IconBadge`, `lib/tones.ts` |
| Judul bagian di dalam kartu, berikon | `SectionHeading` |
| Daftar orang/benda: inisial berwarna | `AvatarInitials` |
| Kartu/Tabel bila datanya enak dilihat sebagai kartu | `ViewToggle` + `DataTable` (`rowAction`) |
| Kosong: ikon + kalimat + satu tombol | `EmptyState` |
| Semua yang bisa diklik berbentuk tombol; baris/kartu bisa diklik di seluruh area | aturan [06-frontend](06-frontend.md), `isAreaClick`, `RecordLink` |

**Komponen baru (dibuat di fase pertama yang memerlukannya):**

- `ResponsiveTable` (atau prop `mobileCard` di `DataTable`): di bawah ±640 px baris tabel tampil sebagai kartu bertumpuk (label + nilai), bukan tabel yang digeser ke samping. Dipakai Reservasi, Keuangan, Sesi Coach, Karyawan, User, Log.
- `FormSheet`: form tambah/ubah yang sekarang ditulis ulang tiap halaman dipindah ke satu pola dialog/sheet dengan judul berikon, tombol Simpan tetap di bawah, dan tampilan layar penuh di HP.

## Aturan untuk pelaksana

- Sama dengan [24 § Aturan untuk pelaksana](24-revisi-tampilan-plan.md): tidak mengubah `components/ui/`, ikon hanya `@lucide/vue`, tidak menambah dependency, angka/status dihitung di server, izin dicek di server.
- **Tidak mengubah aturan uang, harga, atau posting keuangan.** Bila ringkasan baru butuh angka yang belum dikirim server, hitung di Service/Controller yang sama, tambahkan test Pest, dan catat aturannya di 04.
- Data yang tidak boleh dilihat suatu izin tidak dikirim sama sekali (seperti R1 dan R4), bukan sekadar disembunyikan di Vue.
- Cek di browser 360, 390, 1366, 1920 px; akun berizin penuh dan akun lihat saja; keadaan kosong dan data banyak. Tanpa scroll samping halaman.
- Sebelum PR: Pint, PHPStan, Pest penuh, `npm run check`, `types:check`, `npm test`, `build`. Perbarui 05, 07, 09.

## Urutan fase

Urutan menurut seberapa sering halaman dipakai sehari-hari. Bisa diubah pengguna.

| Fase | Halaman | Ukuran |
| --- | --- | --- |
| T1 | Dashboard | sedang |
| T2 | Daftar Reservasi | kecil |
| T3 | Pendapatan & Pengeluaran | sedang |
| T4 | Coach & Sesi Coach | sedang |
| T5 | Karyawan & Payroll | kecil |
| T6 | Promo & Partner | kecil |
| T7 | Investasi | kecil |
| T8 | Laporan | kecil |
| T9 | Detail komunitas & Riwayat main | sedang |
| T10 | Admin: User, Peran, Pengaturan, Log Aktivitas | sedang |
| T11 | Akun (Profil, Keamanan, Tampilan) & halaman Login | kecil |

Di luar dokumen ini: **portal Academy** (halaman 1.600+ baris, punya warna sendiri) sebaiknya rencana terpisah; **website publik** tidak diubah.

---

## T1 — Dashboard

> **Diterapkan, menunggu review PR** (F6-32). Beda dari rencana: panel "Hari ini" belum dibuat (menunggu persetujuan); ikon kartu keuangan disembunyikan pada lebar sedang agar angka ratusan juta tidak terpotong.

Sekarang: 7 kartu angka tanpa ikon (baris terakhir hanya satu kartu), grafik dengan judul huruf besar polos, tabel sumber booking biasa.

- **Dua kelompok ringkasan berikon:** *Keuangan* (Omset dengan progres terhadap target, Pengeluaran, Profit + margin) dan *Operasional* (Booking, Okupansi dengan bar, Sesi coach, Member aktif). Tidak ada lagi kartu yatim di baris terakhir.
- **Panel "Hari ini"** (opsional, perlu persetujuan): booking hari ini, lapangan yang sedang dipakai sekarang, sisa tagihan hari ini, dengan tombol ke Jadwal Lapangan (denah). Butuh satu ringkasan kecil dari server; tidak tergantung filter periode.
- Pilihan periode tetap (Harian/Mingguan/Bulanan/Tahunan) tetapi bulan/tahun jadi satu pemilih dan tombol "Periode ini".
- Grafik memakai `SectionHeading` berikon; donut komposisi omset diberi angka dan persen di legenda; grafik kosong memakai `EmptyState`.
- "Sumber booking" dan "Pendapatan lain" jadi daftar dengan ikon sumber dan bar proporsi.
- Akun tanpa izin keuangan: kelompok Keuangan tidak tampil (sudah disaring server sekarang, dicek ulang).

## T2 — Daftar Reservasi

> **Diterapkan** (F6-33, BR-118). Beda dari rencana: ada pilihan "Belum lunas" (belum bayar + DP) selain empat keadaan; ringkasan tidak mengikuti filter pembayaran; kartu dipakai bila ruang di bawah 60rem; tabel desktop diringkas menjadi sembilan kolom.

Sekarang: filter dan tabel lebar yang digeser ke samping di HP.

- Ringkasan berikon untuk filter aktif: jumlah booking, belum lunas, total sisa tagihan, batal (dihitung server dari filter yang sama).
- Filter status jadi tombol bersegmen (Semua, Belum bayar, DP, Lunas, Batal), memakai keadaan bayar R0.
- HP: tiap booking jadi kartu (kode, pelanggan, lapangan, jam, `PaymentBadge`); klik membuka detail yang sudah ada.

## T3 — Pendapatan & Pengeluaran

Sekarang: form input selalu terbuka di atas, kategori berupa teks biru kecil, tombol hapus terpotong di kanan tabel pada 1366 px.

- Ringkasan bulan: total, jumlah transaksi, kategori terbesar, bagian otomatis vs manual.
- **Komposisi per kategori**: bar horizontal yang bisa diklik untuk menyaring.
- Input pindah ke tombol **"Catat pendapatan/pengeluaran"** (dialog `FormSheet`), atau tetap di atas tetapi bisa dilipat — **perlu pilihan pengguna**.
- Kategori jadi `IconBadge` berikon; transaksi otomatis dari modul lain diberi tanda "Otomatis · Reservasi" yang bisa diklik ke sumbernya (sudah ada datanya), tanpa tombol ubah/hapus.
- Kolom aksi diperbaiki agar tidak terpotong; HP memakai kartu.

## T4 — Coach & Sesi Coach

**Coach** sekarang kartu teks dengan label panjang yang patah baris.

- Kartu coach: foto/inisial besar, level sebagai badge, tiga angka utama (tarif, fee, margin) dalam kotak kecil, ketersediaan sebagai chip hari, bulan ini (sesi · jam) dengan bar, tombol Ubah/Hapus berlabel.
- Klik kartu membuka panel rincian coach: jadwal sesi mendatang, riwayat, akun login.

**Sesi Coach** sekarang tabel; ringkasan "omset Rp 0" tampil di samping baris yang bertarif, sehingga membingungkan (ringkasan hanya menghitung sesi **selesai**).

- Ringkasan berikon dengan label jelas: sesi, sesi selesai, omset/fee/margin **dari sesi selesai**.
- Pilihan Daftar per tanggal (dikelompokkan per hari, kartu sesi dengan status) / Tabel.
- Margin negatif ditandai merah dengan penjelasan singkat (fee lebih besar dari tarif). Ini hanya tampilan; perhitungannya tidak diubah. **Perlu dicek pengguna** apakah angka demo memang begitu atau tarif per peserta perlu dikali jumlah peserta di tampilan.

## T5 — Karyawan & Payroll

- Ringkasan: karyawan aktif, total gaji/bulan, gaji terakhir dicatat (periode + tanggal).
- Daftar karyawan sebagai kartu dengan inisial, posisi, gaji, mulai kerja, status; Tabel tetap tersedia.
- "Catat gaji ke Pengeluaran" jadi kartu langkah: pilih periode → pratinjau total dan jumlah orang → tombol catat (konfirmasi yang sudah ada).
- Riwayat pencatatan gaji jadi linimasa; klik membuka rincian.
- Disiapkan supaya fase absensi HRIS ([25](25-hris-absensi-plan.md)) nanti bisa menambah tab tanpa merombak ulang.

## T6 — Promo & Partner

- Ringkasan: program aktif, nilai masuk, biaya, net (sesuai izin keuangan).
- Grid kartu: ikon per tipe (diskon, kolaborasi brand, sponsorship, endorse), partner, periode dengan bar sisa waktu, nilai masuk/biaya/net, status, tanda "sudah dicatat ke keuangan".
- Klik kartu → panel rincian dengan aksi Ubah, Posting, Hapus sesuai izin. Ikon uang 💵 tanpa label diganti tombol berlabel.

## T7 — Investasi

Status: selesai, siap review.

Panel BEP/ROI gelap sudah bagus dan dipertahankan.

- Kartu ringkasan diberi ikon; pilihan rentang (Bulan ini, Tahun ini, Sejak mulai operasi) jadi tombol bersegmen bersama pemilih bulan.
- Tabel laporan bulanan: bulan berjalan disorot, bulan kosong dibuat samar, total tetap di bawah; laporan pendapatan/pengeluaran per kategori memakai bar.

## T8 — Laporan

- Dua kartu aksi besar: **Excel rincian** (rentang tanggal) dan **PDF ringkasan bulanan** (bulan), masing-masing berikon dengan keterangan isi.
- "Isi laporan sesuai izin Anda" jadi daftar chip berikon.
- "Laporan Anda" jadi daftar dengan status (Disiapkan / Siap diunduh / Gagal) dan tombol Unduh.

## T9 — Detail komunitas & Riwayat main

Halaman yang belum tersentuh R1.

- Header profil komunitas seperti profil member: inisial, kota, status, ketua, PIC, tombol WhatsApp/Instagram.
- Bagian (Analisa, Profil, Pengurus, Anggota, Catatan & follow-up) jadi `ViewToggle` berikon.
- Pengurus dan anggota jadi kartu dengan inisial; catatan kontak jadi linimasa dengan tanda follow-up yang jatuh tempo.
- Riwayat main: ringkasan + daftar kartu per tanggal; form catat main dalam `FormSheet`.

## T10 — Admin

- **Kelola User**: inisial, peran sebagai badge berwarna per peran, status, login terakhir relatif ("2 jam lalu"); HP kartu.
- **Peran**: kartu per peran (jumlah user, jumlah izin per kelompok), editor izin dikelompokkan dengan judul berikon.
- **Pengaturan**: tab jadi `ViewToggle` berikon (Operasional, Lapangan, Tarif, Hari Libur, Kategori, Investasi & Target); tiap bagian memakai `SectionHeading`; tombol Simpan menempel di bawah saat ada perubahan.
- **Log Aktivitas**: kata Inggris mentah (`deleted`, `created`, `schedule_synced`, `blocked`, `club_event #30`) diterjemahkan ke Bahasa Indonesia dengan nama yang terbaca ("Event · Uji R4 Poster Cup"); ikon per jenis; dikelompokkan per hari; rincian perubahan bisa dibuka. Terjemahan dibuat di server (satu tempat), bukan di Vue.

## T11 — Akun & Login

- Profil, Keamanan, Tampilan: kartu dengan `SectionHeading`, status 2FA sebagai badge.
- Login: dipertahankan, hanya dirapikan jika perlu (sudah berbentuk tombol sejak F6-26).

---

## Pertanyaan untuk pengguna

1. **Urutan**: setuju mulai dari Dashboard, atau ada halaman yang paling mengganggu?
2. **Dashboard**: perlu panel "Hari ini" (booking hari ini, lapangan yang sedang dipakai, sisa tagihan hari ini)?
3. **Pendapatan/Pengeluaran**: form input dipindah ke tombol + dialog, atau tetap terbuka di atas?
4. **Academy**: ikut didesain ulang (rencana terpisah), atau nanti saja?

## Prompt untuk pelaksana (per fase)

> Kerjakan fase **T\<n\>** dari `docs/26-revisi-tampilan-lanjutan-plan.md` di branch baru. Ikuti "Gaya yang dipakai" dan "Aturan untuk pelaksana". Jangan ubah aturan uang atau izin; data baru dihitung di server dengan test Pest. Cek di browser 360/390/1366/1920 px dengan akun penuh dan lihat saja. Jalankan semua pemeriksaan, perbarui 05/07/09, buat satu PR, jangan merge.
