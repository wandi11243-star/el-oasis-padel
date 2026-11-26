# 24 — Plan: Revisi tampilan (Inventaris, Member & Community, Denah Lapangan, Event, Karyawan)

Status: **rencana, belum ada kode** (26 November 2026). Dikerjakan bertahap oleh AI coding assistant (Sonnet), satu PR per fase.
Acuan gambar: [denah 3 lapangan](assets/denah-3-lapangan.png) dan [render tampak lapangan](assets/render-lapangan.png).

## Permintaan pengguna

1. Halaman **Inventaris** terlalu basic → lebih menarik, ada ikon pemanis, tetap mudah dibaca.
2. Menu **Pelanggan & Member** diganti nama jadi **Member & Community**, dan tampilannya dibuat lebih rapi dan menarik (ikon pemanis, tetap mudah dibaca).
3. **Jadwal Lapangan** ditampilkan sebagai **denah 3 lapangan** seperti reservasi meja. Denah ini tampilan pertama; tampilan lain (Lapangan/grid, Tabel, Hari/Minggu/Bulan) tetap bisa dipilih. Latar denah opacity rendah, bergambar tampak atas seperti render.
4. **Event & Turnamen** tidak lagi seperti tabel: tampilan **grid kartu**, ada **kalender**, klik event membuka **detail**.
5. **Karyawan** dibuat seperti versi **HRIS Laksamana**.

> Catatan tafsiran: poin 3 ditulis "sistem pembayaran lapangan", tetapi isinya tentang tampilan jadwal (denah, filter view). Plan ini menganggapnya **Jadwal Lapangan**. Alur pembayaran booking tidak diubah.

## Aturan untuk pelaksana (wajib dibaca Sonnet)

- Ikuti [CLAUDE.md](../CLAUDE.md): Laravel + Inertia + Vue `<script setup lang="ts">` + shadcn-vue + Tailwind 4. Logika di `app/Actions`/`app/Services`, frontend tidak menghitung harga/status sendiri, izin selalu dicek di server, uang integer Rupiah.
- **Jangan ubah `resources/js/components/ui/`.** Komponen baru di `resources/js/components/app/<modul>/`.
- Ikon hanya dari `@lucide/vue` (sudah terpasang). **Jangan tambah dependency** tanpa izin pengguna.
- Warna lewat token tema yang ada (lihat [06-frontend.md](06-frontend.md)); hindari hex langsung kecuali di SVG ilustrasi denah, dan itu pun dikumpulkan di satu file konstanta.
- "Pemanis" = ikon kecil di judul/KPI/badge dan aksen warna lembut. **Teks dan angka tetap jadi yang paling menonjol**; jangan ikon tanpa label untuk aksi penting.
- Setiap fase: satu branch + satu PR (aturan 11 CLAUDE.md). Jangan merge sendiri.
- Setiap halaman yang diubah dicek di browser pada **360/390 px** dan **1366 px**, termasuk keadaan kosong, data banyak, dan akun tanpa izin ubah.
- Jalankan sebelum PR: `vendor/bin/pint --parallel`, `vendor/bin/phpstan analyse`, `php artisan test`, `npm run check:fix && npm run types:check`, `npm test`, `npm run build`. Setelah menambah route: `php artisan wayfinder:generate --with-form`.
- Perbarui [05-modules.md](05-modules.md), centang/ tambah task di [07-roadmap.md](07-roadmap.md), catat keputusan baru di [09-decisions.md](09-decisions.md).

## Urutan fase

| Fase | Isi | Ukuran | Butuh backend? |
| --- | --- | --- | --- |
| R1 | Member & Community: ganti nama + tampilan | Kecil–sedang | Tidak (hanya teks) |
| R2 | Inventaris: tampilan baru | Sedang | Tidak (opsional ringkasan pergerakan) |
| R3 | Jadwal Lapangan: denah 3 lapangan | Besar | Ya, kecil (`view=map`) |
| R4 | Event & Turnamen: grid, kalender, detail | Sedang–besar | Ya, kecil (rentang bulan) |
| R5 | Karyawan ala HRIS | Sangat besar | Ya, banyak — **tunggu keputusan §R5** |

R1 dan R2 dulu karena paling aman dan membangun komponen bersama (`StatCard` berikon, `IconBadge`) yang dipakai fase berikutnya.

---

## Komponen bersama (dibuat di R1, dipakai R2–R4)

Letak: `resources/js/components/app/`.

| Komponen | Fungsi |
| --- | --- |
| `KpiCard.vue` (perluas, jangan duplikat) | Tambah prop opsional `icon` (komponen lucide) dan `tone` (`default`/`success`/`warning`/`danger`/`info`). Ikon di lingkaran lembut di kiri atas, angka tetap besar. Prop lama tetap jalan tanpa perubahan pemanggil. |
| `IconBadge.vue` | Badge kecil ikon + teks, dipakai untuk status (Aman, Menipis, Habis, Aktif, Prospek, dll.). |
| `ViewToggle.vue` | Grup tombol tampilan (ikon + label) dengan `aria-pressed`, dipakai Jadwal, Event, Inventaris. Menggantikan markup toggle yang sekarang ditulis ulang di tiap halaman. |
| `AvatarInitials.vue` | Lingkaran inisial nama dengan warna stabil dari hash nama (untuk member, komunitas, karyawan). |

---

## R1 — Member & Community

### Ganti nama

| Tempat | Sekarang | Jadi |
| --- | --- | --- |
| `resources/js/lib/navigation.ts` (3 entri) | Pelanggan & Member | **Member & Community** |
| `<Head>`/`PageHeader` di `customers/Directory.vue`, `customers/Index.vue`, `members/Index.vue`, `communities/Index.vue` | Pelanggan & Member | Member & Community |
| `CustomerMembershipTabs.vue` `aria-label` | Pelanggan dan member | Member dan community |
| Dokumen 05, 07, 23 | sebut nama menu | perbarui |

Nama tab di dalamnya (**Daftar member, Iuran personal, Analisa komunitas**) tetap Bahasa Indonesia kecuali pengguna minta lain (lihat Pertanyaan). Route, permission, dan nama tabel **tidak** diubah.

### Tampilan

- **Header halaman**: judul + deskripsi singkat + tombol utama (Tambah member / Tambah komunitas sesuai izin).
- **Baris KPI berikon** (data sudah ada atau cukup dihitung di controller yang sama): Member personal, Komunitas aktif, Iuran aktif, Iuran jatuh tempo ≤ 7 hari. Ikon: `Users`, `UsersRound`/`Flag`, `IdCard`, `CalendarClock`.
- **Tab** (`CustomerMembershipTabs`) jadi segmented control berikon: `Contact` Daftar member, `Wallet` Iuran personal, `ChartPie` Analisa komunitas.
- **Daftar member (Directory)**: pilihan tampilan **Kartu / Tabel** (`ViewToggle`, simpan pilihan di query string).
  - Kartu: `AvatarInitials`, nama, no. WA (format tampil), badge Personal / anggota komunitas (nama komunitas, maks 2 + "+n"), status iuran (`IconBadge`), kunjungan terakhir, tombol detail.
  - Tabel tetap ada untuk pencarian cepat.
- **Komunitas**: kartu dengan inisial/logo teks, status (prospek/aktif/jarang/nonaktif) berwarna, jumlah anggota, main 30 hari terakhir, PIC.
- **Detail member (`customers/Show.vue`)**: kartu profil di atas (avatar, kontak, komunitas, status iuran), lalu tab Riwayat main / Iuran / Aktivitas.
- Keadaan kosong memakai `EmptyState` dengan ikon dan satu ajakan aksi.

### Selesai jika

Menu dan judul tampil "Member & Community" di semua layar; test yang mencari teks lama diperbarui; tampilan kartu dan tabel sama-sama lengkap; 360 px tanpa scroll samping.

---

## R2 — Inventaris

Tidak ada perubahan skema atau aturan (ADR-053 tetap: pemantauan barang, bukan pembukuan).

- **KPI berikon**: Jenis barang aktif (`Package`), Stok menipis (`TriangleAlert`, tone warning), Habis (`PackageX`, danger), Ada barang rusak (`Wrench`, info). Angka "menipis" dan "habis" diklik = menyaring daftar.
- **Panel "Perlu perhatian"** di atas daftar: barang aktif dengan tersedia ≤ minimum, urut dari yang paling kurang, maks 6, dengan tombol cepat "Catat barang masuk".
- **Ikon kategori**: peta kata kunci → ikon di `resources/js/components/app/inventory/categoryIcon.ts` (mis. bola → `CircleDot`, raket → `Volleyball`, kebersihan → `SprayCan`, furnitur → `Armchair`, minuman → `CupSoda`, elektronik → `Plug`, lainnya → `Package`). Kategori tetap teks bebas; ini hanya tampilan.
- **Pilihan tampilan Kartu / Tabel**:
  - Kartu: ikon kategori, nama, lokasi (`MapPin`), **bar stok** (tersedia terhadap minimum ×2, warna hijau/kuning/merah), angka tersedia + satuan besar, rusak kecil, badge status (Aman / Menipis / Habis / Nonaktif).
  - Tabel: kolom sama dengan sekarang + badge status.
- **Riwayat pergerakan** jadi linimasa: ikon per jenis (`ArrowDownToLine` masuk, `ArrowUpFromLine` keluar, `Wrench` rusak, `CheckCircle2` diperbaiki, `Trash2` dihapus), tanggal, jumlah bertanda, catatan, pencatat.
- Dialog catat pergerakan: pilihan jenis jadi tombol berikon, bukan dropdown.

Selesai jika: semua aksi lama tetap bisa (tambah/ubah barang, catat pergerakan, nonaktifkan), akun `inventory.view` saja tidak melihat tombol ubah, test lama lulus.

---

## R3 — Jadwal Lapangan: Denah 3 Lapangan

### Perilaku

- Tampilan **Denah** jadi pilihan pertama dan **bawaan** di Jadwal Lapangan. Pilihan tampilan menjadi: **Denah · Lapangan · Tabel** (`ViewToggle`).
- Denah selalu satu **hari**. Bila pengguna memilih Denah saat periode Minggu/Bulan, periode kembali ke Hari pada tanggal yang dipilih; tombol periode disembunyikan selama Denah aktif.
- Ada **penunjuk jam**: hari ini = jam sekarang (ikut jam server di `useScheduleClock`), tanggal lain = jam buka. Slider/jam picker untuk melihat keadaan lapangan di jam lain.
- Tiap lapangan menampilkan keadaan pada jam itu:

| Keadaan | Warna/tanda | Isi kotak |
| --- | --- | --- |
| Kosong | hijau rumput normal | "Kosong" + jam booking berikutnya bila ada |
| Booked, belum lunas (DP) | aksen kuning | nama pemesan, jam mulai–selesai, badge DP |
| Booked lunas | aksen hijau tua | nama, jam, badge Lunas |
| Sedang main | aksen biru + denyut halus | nama, sisa waktu (countdown dari `ScheduleLive`) |
| Mau selesai / mau mulai (15 menit) | badge fase dari `phaseAt()` | sama dengan Linimasa yang ada |
| Diblokir (Academy/event/maintenance) | arsir abu-abu | alasan blokir |

- Di bawah tiap lapangan: **strip jam mini** (jam buka–tutup) berisi blok booking/blokir hari itu, supaya satu pandangan menunjukkan seluruh hari.
- **Klik lapangan**: bila ada booking pada jam itu → buka dialog aksi booking yang sudah ada (`ReservationActionDialogs`); bila kosong dan pengguna boleh membuat → `openCreate(courtId, jam)` dengan form booking yang sama. Klik blok di strip jam = sama.
- Tidak ada aturan harga/bentrok baru: semua tetap lewat endpoint quote dan Action yang ada.

### Gambar denah

Komponen `resources/js/components/app/reservations/CourtFloorPlan.vue`, SVG `viewBox` tetap (mis. 1600×900) supaya skala mengikuti lebar seperti denah meja Laksamana. Susunan mengikuti [denah-3-lapangan.png](assets/denah-3-lapangan.png):

```
┌──────────────────────────────────────────────────────────────┐
│ [pos]  P  P  P  P  P  P  P  P  P      (parkir, garis putus)  │
├──────────────────────────┬───────┬───────────────────────────┤
│  COURT 01 (horizontal)   │ meja  │                           │
│                          │ kursi │   COURT 03 (vertikal)     │
│  meja · meja · meja      │ taman │                           │
│  COURT 02 (horizontal)   │       │   [bangku] [bangku]       │
│                          │       ├─────────┬─────────────────┤
│                          │       │ FEMALE  │ MALE (toilet)   │
└──────────────────────────┴───────┴─────────┴─────────────────┘
        taman/hijau di tepi kiri, bawah, dan kanan
```

- **Lapisan latar** (satu `<g>` dengan `opacity` ±0.25–0.35): parkir, jalur, tanaman (lingkaran daun/palem tampak atas), meja-kursi lounge, toilet/locker, taman tepi. Gaya: ilustrasi datar tampak atas, nuansa render (hijau tropis, kayu, krem), bukan garis CAD.
- **Lapisan lapangan** (opacity penuh): tiap court digambar tampak atas — rumput hijau, garis putih, net di tengah, dinding kaca tipis di tepi, label "COURT 01/02/03" — lalu overlay keadaan di atasnya.
- Koordinat dan warna di `resources/js/components/app/reservations/floor-plan.ts` (satu tempat, boleh hex karena ilustrasi).
- **Pemetaan lapangan**: `courts` aktif berurutan (`ordered()`) dipetakan ke slot COURT 01/02/03 sesuai urutan. Bila jumlah lapangan aktif ≠ 3, tampilkan pesan "Denah dirancang untuk 3 lapangan" dan arahkan ke tampilan Lapangan; jangan menebak posisi.
- **Mobile (< 768 px)**: denah mengecil jadi gambar kecil di atas (tetap bisa diketuk), di bawahnya tiga kartu lapangan berisi keadaan + strip jam. Halaman tidak boleh scroll ke samping.
- Aksesibilitas: tiap court adalah `<button>`/`role="button"` dengan `aria-label` lengkap ("Court 01, sedang main, Budi, sisa 25 menit"); latar `aria-hidden`.

### Backend

| Berkas | Perubahan |
| --- | --- |
| `app/Http/Controllers/ReservationController.php` | `view` boleh `map`; bawaan `view` = `map`. Bila `view=map`, paksa `period=daily`. |
| `app/Services/Reservations/ScheduleService.php` | `map` diperlakukan seperti `grid` (koleksi, bukan paginasi). |
| `resources/js/components/app/reservations/types.ts` | `ScheduleView = 'map' \| 'grid' \| 'table'`. |
| `tests/Feature/...Schedule...` | Tambah: bawaan `map`, `map` + `weekly` jadi harian, `view` tidak dikenal ditolak, izin sama dengan grid. |

Catat di 09-decisions: ADR baru "Denah jadi tampilan bawaan Jadwal Lapangan", dan perbarui BR-18 di 04-business-rules.

Selesai jika: semua keadaan pada tabel di atas tampil benar dengan data demo (termasuk blokir Academy dan booking DP), klik membuka dialog yang benar, polling 30 detik tetap jalan, 360 px dan 1366 px rapi.

---

## R4 — Event & Turnamen: Grid, Kalender, Detail

### Tampilan

Pilihan **Grid · Kalender · Daftar** (`ViewToggle`); bawaan Grid. Filter yang ada (semua/akan datang/selesai, audience) tetap.

- **Grid kartu**: pita warna + ikon per jenis event (turnamen `Trophy`, kompetisi `Medal`, fun games `PartyPopper`, coaching clinic `GraduationCap`, community day `Users`, lainnya `CalendarDays`; pakai enum `EventType`), nama, tanggal (rentang bila multi-hari) dengan ikon `CalendarDays`, lapangan dipakai (`MapPin`), pendaftar/kuota bila ada, biaya daftar (`MoneyText`), badge status (`EventStatus`), penanda "terhubung Academy" bila ada turnamen Academy. Kartu diklik → detail.
- **Kalender bulan**: pakai ulang helper `resources/js/components/app/academy/calendar.ts` (rentang minggu Senin–Minggu) atau ekstrak ke `resources/js/lib/calendar.ts` bila dipakai dua modul. Event multi-hari tampil di setiap tanggalnya sebagai pita berwarna jenisnya. Klik pita → detail. Navigasi bulan lewat query (`month=YYYY-MM`), dihitung di server.
- **Daftar**: tabel yang sekarang, untuk yang butuh cepat.
- **Detail event** (Sheet dari kanan; di HP layar penuh): header berwarna jenis + ikon, status, tanggal & jam, lapangan, audience, biaya, pendaftar, catatan; bagian keuangan (anggaran/realisasi/sponsor) **hanya bila izin** `event.post-finance`; tombol aksi yang sudah ada (Ubah, Operasional event, Catat keuangan, Atur kompetisi/Academy, Hapus) sesuai izin. URL bisa dibuka langsung (`?event=<id>`) supaya bisa dibagikan.

### Backend

| Berkas | Perubahan |
| --- | --- |
| `ClubEventController@index` | Terima `view` (`grid`/`calendar`/`list`) dan `month` (`Y-m`). Untuk `calendar`, kirim event yang beririsan dengan bulan itu (mulai ≤ akhir bulan dan selesai ≥ awal bulan), tanpa paginasi; selain itu perilaku lama. Data keuangan tetap disaring izin seperti sekarang. |
| Test | Kalender mengembalikan event lintas bulan, filter audience tetap berlaku, data anggaran tidak terkirim tanpa izin. |

Selesai jika: ketiga tampilan konsisten dengan filter, detail lengkap tanpa membuka form ubah, aksi lama tetap bisa dari detail.

---

## R5 — Karyawan ala HRIS Laksamana

Acuan: proyek `D:\Documents\Project Website\HRIS Laksamana` (React PWA + `laksamana-api`). **Jangan menyalin kode** (stack berbeda: React vs Vue, API terpisah vs Inertia); yang diambil adalah alur dan susunan layar.

Sekarang El Oasis punya `employees` (nama, jabatan, gaji bulanan, tanggal mulai, aktif) dan payroll bulanan unik per periode yang diposting ke Keuangan (ADR-027). HRIS Laksamana jauh lebih luas: absensi wajah, roster/shift, pengajuan izin/cuti/lembur/klaim, saldo cuti, payroll berkomponen + slip, rekrutmen, onboarding, KPI/penilaian, disiplin, organisasi.

### Usulan cakupan bertahap

| Sub-fase | Isi | Catatan |
| --- | --- | --- |
| R5a Profil & organisasi | Profil karyawan lengkap (NIK/ID karyawan, kontak, divisi, jabatan, status kerja tetap/kontrak/harian, tanggal masuk, akhir kontrak, rekening, kontak darurat, dokumen), tautan opsional ke akun `users`, daftar karyawan bergaya kartu + tabel, halaman detail ber-tab | Dasar semua sub-fase berikut |
| R5b Jadwal & absensi | Shift (jam kerja), roster mingguan per karyawan, absensi **tanpa wajah**: masuk/pulang dicatat kasir/manager, atau karyawan sendiri bila punya akun; koreksi absen dengan alasan; rekap telat/alpa | Absensi wajah HRIS **di luar cakupan** (butuh model ONNX & layanan terpisah, tidak cocok shared hosting) |
| R5c Pengajuan | Izin/cuti/sakit/lembur dengan persetujuan Owner/Manager, saldo cuti tahunan | |
| R5d Payroll berkomponen | Komponen gaji (pokok, tunjangan, lembur dari R5c, potongan, kasbon), slip gaji PDF (dompdf sudah ada), tetap satu posting ke Keuangan per periode lewat `FinancePostingService` | Mengubah ADR-027; snapshot payroll lama tidak diubah |
| R5e (opsional) | Rekrutmen, onboarding, KPI/penilaian, disiplin | Hanya bila diminta |

Izin baru mengikuti pola `employee.*` (mis. `employee.attendance`, `employee.leave.approve`, `payroll.run`); selalu permission, bukan nama peran (ADR-014). Data gaji tetap tidak terlihat oleh Kasir/Investor.

**Sebelum R5 dikerjakan**, pengguna menjawab pertanyaan R5 di bawah, lalu dibuat dokumen spesifikasi terpisah (`docs/25-hris-plan.md`) dengan model data dan aturan bisnis, mengikuti format doc 23. Sonnet **tidak** memulai R5 tanpa dokumen itu.

---

## Pertanyaan untuk pengguna

1. (R1) Tab di dalam menu tetap Indonesia (Daftar member, Iuran personal, Analisa komunitas) atau ikut Inggris (Members, Dues, Community analytics)?
2. (R3) Benar maksud poin 3 adalah **Jadwal Lapangan**, bukan alur pembayaran booking?
3. (R3) Nama court di denah: "COURT 01/02/03" seperti gambar, atau nama lapangan dari Pengaturan?
4. (R4) Perlu gambar/poster per event (unggah foto)? Saat ini event tidak punya gambar; kalau perlu, butuh kolom dan penyimpanan file baru.
5. (R5) Sub-fase mana yang dibutuhkan dulu (R5a–R5e)? Apakah karyawan akan login sendiri (absen/pengajuan dari HP) atau semua dicatat admin?
6. (R5) Komponen gaji apa saja yang dipakai di El Oasis (tunjangan, lembur, potongan, BPJS, PPh 21)?

## Prompt untuk Sonnet (per fase)

```
Kerjakan fase R<n> dari docs/24-revisi-tampilan-plan.md di repo El Oasis.
Baca dulu CLAUDE.md, docs/06-frontend.md, dan bagian R<n> + "Aturan untuk pelaksana".
Buat branch baru dari main, kerjakan hanya fase itu, jalankan semua pemeriksaan
di bagian aturan, cek tampilan 360 px dan 1366 px, perbarui dokumen 05/07/09,
lalu push dan buat PR. Jangan merge.
```
