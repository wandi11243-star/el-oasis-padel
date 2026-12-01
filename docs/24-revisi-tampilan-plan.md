# 24 — Plan: Revisi tampilan (Pembayaran Booking, Member & Komunitas, Inventaris, Denah Lapangan, Event, Absensi HRIS)

Status: **rencana, belum ada kode** (26 November 2026). Dikerjakan bertahap oleh AI coding assistant (Sonnet), satu PR per fase.
Acuan gambar: [denah 3 lapangan](assets/denah-3-lapangan.png) dan [render tampak lapangan](assets/render-lapangan.png).

## Permintaan pengguna

1. Halaman **Inventaris** terlalu basic → lebih menarik, ada ikon pemanis, tetap mudah dibaca.
2. Menu **Pelanggan & Member** diganti nama jadi **Member & Komunitas**, dan tampilannya dibuat lebih rapi dan menarik (ikon pemanis, tetap mudah dibaca).
3. **Jadwal Lapangan** ditampilkan sebagai **denah 3 lapangan** seperti reservasi meja. Denah ini tampilan pertama; tampilan lain (Lapangan/grid, Tabel, Hari/Minggu/Bulan) tetap bisa dipilih. Latar denah opacity rendah, bergambar tampak atas seperti render.
4. **Event & Turnamen** tidak lagi seperti tabel: tampilan **grid kartu**, ada **kalender**, klik event membuka **detail**.
5. **Karyawan** dibuat seperti versi **HRIS Laksamana**.

## Jawaban pengguna (26 November 2026)

| # | Pertanyaan | Jawaban |
| --- | --- | --- |
| 1 | "Sistem pembayaran lapangan" | **Pembayaran tidak terlihat** saat membuka detail reservasi dari Jadwal Lapangan, kurang di-highlight → fase **R0**. Denah (R3) tetap dikerjakan. |
| 2 | Nama menu | **Member & Komunitas** |
| 3 | Nama lapangan di denah | Ambil dari Pengaturan |
| 4 | Poster per event | **Perlu** → masuk R4 |
| 5 | Karyawan/HRIS | Mulai dari **satu halaman absensi** di `hris.eloasispadel.com` (subdomain belum ada) → fase **R5**, spesifikasi di [25](25-hris-absensi-plan.md) |

## Aturan untuk pelaksana (wajib dibaca Sonnet)

- Ikuti [CLAUDE.md](../CLAUDE.md): Laravel + Inertia + Vue `<script setup lang="ts">` + shadcn-vue + Tailwind 4. Logika di `app/Actions`/`app/Services`, frontend tidak menghitung harga/status sendiri, izin selalu dicek di server, uang integer Rupiah.
- **Jangan ubah `resources/js/components/ui/`.** Komponen baru di `resources/js/components/app/<modul>/`.
- Ikon hanya dari `@lucide/vue` (sudah terpasang). **Jangan tambah dependency** tanpa izin pengguna.
- Tombol dan area klik mengikuti "Aturan yang bisa diklik" di [06-frontend.md](06-frontend.md): tanpa teks bergaris bawah, tombol berbingkai, baris/kartu yang menyala bisa diklik seluruhnya (`rowAction`, `isAreaClick`, `RecordLink`).
- Warna lewat token tema yang ada (lihat [06-frontend.md](06-frontend.md)); hindari hex langsung kecuali di SVG ilustrasi denah, dan itu pun dikumpulkan di satu file konstanta.
- "Pemanis" = ikon kecil di judul/KPI/badge dan aksen warna lembut. **Teks dan angka tetap jadi yang paling menonjol**; jangan ikon tanpa label untuk aksi penting.
- Setiap fase: satu branch + satu PR (aturan 11 CLAUDE.md). Jangan merge sendiri.
- Setiap halaman yang diubah dicek di browser pada **360/390 px** dan **1366 px**, termasuk keadaan kosong, data banyak, dan akun tanpa izin ubah.
- Jalankan sebelum PR: `vendor/bin/pint --parallel`, `vendor/bin/phpstan analyse`, `php artisan test`, `npm run check:fix && npm run types:check`, `npm test`, `npm run build`. Setelah menambah route: `php artisan wayfinder:generate --with-form`.
- Perbarui [05-modules.md](05-modules.md), centang/ tambah task di [07-roadmap.md](07-roadmap.md), catat keputusan baru di [09-decisions.md](09-decisions.md).

## Urutan fase

| Fase | Isi | Ukuran | Butuh backend? |
| --- | --- | --- | --- |
| R0 | Detail reservasi: pembayaran terlihat jelas | Kecil–sedang | Ya, kecil (riwayat & keadaan bayar) |
| R1 | Member & Komunitas: ganti nama + tampilan | Kecil–sedang | Tidak (hanya teks/ringkasan) |
| R2 | Inventaris: tampilan baru | Sedang | Tidak (opsional ringkasan pergerakan) |
| R3 | Jadwal Lapangan: denah 3 lapangan | Besar | Ya, kecil (`view=map`) |
| R4 | Event & Turnamen: grid, kalender, detail, poster | Sedang–besar | Ya (poster + rentang bulan) |
| R5 | Absensi di hris.eloasispadel.com | Besar | Ya — lihat [25](25-hris-absensi-plan.md) |

R0 dulu karena mengganggu operasional kasir. R1 membangun komponen bersama (`KpiCard` berikon, `IconBadge`) yang dipakai fase berikutnya.

---

## R0 — Pembayaran terlihat jelas di detail reservasi

> **Diterapkan, menunggu review PR** (F6-25). Beda dari rencana: badge status di judul dialog dihapus (panel tepat di bawahnya); kolom pembayaran di Daftar Reservasi dipindah ke sebelah Pelanggan agar terlihat pada 1366 px; kartu linimasa yang sudah selesai tetapi belum lunas tidak dipudarkan; "sisa sesudah bayar" pada dialog tidak dibuat.

### Keadaan sekarang

Klik booking di jadwal → `openEdit` → `ReservationFormSheet.vue` (form edit panjang). Total/Dibayar/Sisa hanya kotak abu-abu kecil di **paling bawah**, setelah pelanggan, jadwal, coaching, quote dan absensi. Tombol **Bayar** berupa tombol `outline`. Riwayat pembayaran baru terlihat setelah dialog Bayar dibuka.

### Yang dibuat

Komponen `resources/js/components/app/reservations/PaymentSummaryPanel.vue`, dipasang **paling atas** dialog untuk booking yang sudah ada (di bawah judul, sebelum field form):

- **Status besar** berikon dan berwarna: **Lunas** (`CircleCheck`, hijau) · **DP, belum lunas** (`Clock`, kuning) · **Belum bayar** (`CircleAlert`, merah) · **Dibatalkan** (abu-abu, dengan nilai hangus/refund).
- **Angka utama**: bila ada sisa → "**Sisa Rp …**" paling besar; bila lunas → "**Lunas Rp …**".
- Bar progres dibayar terhadap total, dengan teks "Dibayar Rp … dari Rp …".
- Tombol utama **"Terima pembayaran Rp <sisa>"** (varian utama, lebar penuh di HP) bila `can.update` dan masih ada sisa; membuka dialog Bayar yang sudah ada. **Cetak bil** di sebelahnya.
- **Riwayat pembayaran** langsung tampil (tanggal, metode, penerima, nominal; refund merah), diambil dari endpoint `reservations.payments.index` yang sudah ada, dengan keadaan memuat/gagal.
- **Coaching** (bila ada): kartu terpisah di bawahnya "Biaya coaching Rp … — ditagih terpisah, tidak termasuk sisa di atas". Jangan menampilkan status bayar coaching bila datanya tidak ada.
- Hapus kotak ringkasan lama dan tombol Bayar `outline` di bawah form supaya tidak dobel. Setelah pembayaran dicatat, panel menampilkan data terbaru (jangan memakai salinan baris lama).

Highlight yang sama di luar dialog:

| Tempat | Tambahan |
| --- | --- |
| Kartu booking Linimasa (`ScheduleTimeline.vue`) | Pil "Sisa Rp …" kuning/merah, atau "Lunas" hijau berikon |
| `ScheduleTable.vue` & Daftar Reservasi | Kolom pembayaran memakai badge yang sama + nominal sisa |
| `ScheduleCalendar.vue` | Titik warna keadaan bayar pada booking |
| Dialog Bayar | Sisa tagihan tampil besar di atas input; setelah isi nominal tampil "sisa sesudah bayar" dari server atau disembunyikan (frontend tidak menghitung aturan uang) |

Keadaan bayar (`unpaid` / `partial` / `paid` / `cancelled`) dikirim server dari `ReservationPresenter::row` supaya semua tampilan sama. Tidak ada perubahan aturan pembayaran, posting Keuangan, atau skema.

Selesai jika: saat dialog dibuka, status dan sisa terlihat **tanpa scroll** pada 390 px dan 1366 px untuk keempat keadaan; akun tanpa `reservation.update` melihat informasi tetapi tidak tombol bayar; test pembayaran lama lulus dan ada test untuk keadaan bayar di presenter.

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

## R1 — Member & Komunitas

> **Diterapkan, menunggu review PR** (F6-27, BR-115). Beda dari rencana: ringkasan hanya di Daftar member (Iuran personal memakai ringkasannya sendiri yang kini berikon); direktori 24 data per halaman agar kisi kartu rata; tab Aktivitas berisi grafik kunjungan, kebiasaan, dan coach tersering. Atas permintaan pengguna, Analisa komunitas ikut didesain ulang dengan pola yang sama (tanpa mengubah angka atau aturannya).

### Ganti nama

| Tempat | Sekarang | Jadi |
| --- | --- | --- |
| `resources/js/lib/navigation.ts` (3 entri) | Pelanggan & Member | **Member & Komunitas** |
| `<Head>`/`PageHeader` di `customers/Directory.vue`, `customers/Index.vue`, `members/Index.vue`, `communities/Index.vue` | Pelanggan & Member | Member & Komunitas |
| `CustomerMembershipTabs.vue` `aria-label` | Pelanggan dan member | Member dan komunitas |
| Dokumen 05, 07, 23 | sebut nama menu | perbarui |

Nama tab di dalamnya (**Daftar member, Iuran personal, Analisa komunitas**) tetap. *Sejak 2026-12-01 "Iuran personal" bernama **Membership** (docs/07). Route, permission, dan nama tabel **tidak** diubah.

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

Menu dan judul tampil "Member & Komunitas" di semua layar; test yang mencari teks lama diperbarui; tampilan kartu dan tabel sama-sama lengkap; 360 px tanpa scroll samping.

---

## R2 — Inventaris

> **Diterapkan, menunggu review PR** (F6-28, BR-116). Beda dari rencana: kartu kedua bernama "Perlu diisi" (menipis dan habis, sesuai BR-96), bukan "Stok menipis"; keempat kartu ringkasan bisa diklik; filter dropdown menjadi tombol bersegmen dengan pilihan "Habis"; 24 barang per halaman.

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

> **Diterapkan, menunggu review PR** (F6-29, BR-18). Beda dari rencana: tautan tanpa `view` yang meminta minggu/bulan tetap membuka kalender; lapangan adalah tombol HTML di atas SVG; batas tampilan kartu mengikuti lebar ruang denah (sekitar 768 px, jadi jendela selebar ±1100 px juga memakai kartu); tinggi denah dibatasi agar muat setinggi jendela; pengatur jam bergeser per jam; tombol WhatsApp ada di samping garis jadwal.

### Perilaku

- Tampilan **Denah** jadi pilihan pertama dan **bawaan** di Jadwal Lapangan. Pilihan tampilan menjadi: **Denah · Lapangan · Tabel** (`ViewToggle`).
- Denah selalu satu **hari**. Bila pengguna memilih Denah saat periode Minggu/Bulan, periode kembali ke Hari pada tanggal yang dipilih; tombol periode disembunyikan selama Denah aktif.
- Ada **penunjuk jam**: hari ini = jam sekarang (ikut jam server di `useScheduleClock`), tanggal lain = jam buka. Slider/jam picker untuk melihat keadaan lapangan di jam lain.
- Tiap lapangan menampilkan keadaan pada jam itu:

| Keadaan | Warna/tanda | Isi kotak |
| --- | --- | --- |
| Kosong | hijau rumput normal | "Kosong" + jam booking berikutnya bila ada |
| Booked, belum lunas | aksen kuning (DP) / merah (belum bayar) | nama pemesan, jam mulai–selesai, "Sisa Rp …" |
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

- **Lapisan latar** (satu `<g>` dengan `opacity` ±0.25–0.35): parkir, jalur, tanaman (lingkaran daun/palem tampak atas), meja-kursi lounge, toilet/locker, taman tepi. Gaya: ilustrasi datar tampak atas, nuansa render (hijau tropis, kayu, krem), bukan garis CAD. Tampak atas, bukan foto.
- **Lapisan lapangan** (opacity penuh): tiap court digambar tampak atas — rumput hijau, garis putih, net di tengah, dinding kaca tipis di tepi, label "COURT 01/02/03" — lalu overlay keadaan di atasnya.
- Koordinat dan warna di `resources/js/components/app/reservations/floor-plan.ts` (satu tempat, boleh hex karena ilustrasi).
- **Nama lapangan** diambil dari Pengaturan (`courts.name`); tulisan "COURT 01/02/03" pada gambar acuan tidak dipakai. Nama panjang dipotong dengan elipsis, nama lengkap ada di `aria-label`.
- **Pembayaran di denah**: kotak lapangan memakai keadaan bayar dari R0, termasuk "Sisa Rp …".
- **Pemetaan lapangan**: `courts` aktif berurutan (`ordered()`) dipetakan ke tiga slot denah sesuai urutan. Bila jumlah lapangan aktif ≠ 3, tampilkan pesan "Denah dirancang untuk 3 lapangan" dan arahkan ke tampilan Lapangan; jangan menebak posisi.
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

## R4 — Event & Turnamen: Grid, Kalender, Detail, Poster

> **Diterapkan, menunggu review PR** (F6-30, BR-117). Beda dari rencana: ditambah empat ringkasan berikon seperti halaman lain; kalender memuat event pada minggu penuh yang tampil (termasuk hari bulan sebelah); keuangan terlihat oleh `event.manage` juga, karena form ubah memuat anggaran; grid 5 kolom di layar sangat lebar; tombol "Salin tautan".

### Tampilan

Pilihan **Grid · Kalender · Daftar** (`ViewToggle`); bawaan Grid. Filter yang ada (semua/akan datang/selesai, audience) tetap.

- **Grid kartu**: pita warna + ikon per jenis event (turnamen `Trophy`, kompetisi `Medal`, fun games `PartyPopper`, coaching clinic `GraduationCap`, community day `Users`, lainnya `CalendarDays`; pakai enum `EventType`), nama, tanggal (rentang bila multi-hari) dengan ikon `CalendarDays`, lapangan dipakai (`MapPin`), pendaftar/kuota bila ada, biaya daftar (`MoneyText`), badge status (`EventStatus`), penanda "terhubung Academy" bila ada turnamen Academy. Kartu diklik → detail.
- **Kalender bulan**: pakai ulang helper `resources/js/components/app/academy/calendar.ts` (rentang minggu Senin–Minggu) atau ekstrak ke `resources/js/lib/calendar.ts` bila dipakai dua modul. Event multi-hari tampil di setiap tanggalnya sebagai pita berwarna jenisnya. Klik pita → detail. Navigasi bulan lewat query (`month=YYYY-MM`), dihitung di server.
- **Daftar**: tabel yang sekarang, untuk yang butuh cepat.
- **Detail event** (Sheet dari kanan; di HP layar penuh): **poster** di atas (bila ada), header berwarna jenis + ikon, status, tanggal & jam, lapangan, audience, biaya, pendaftar, catatan; bagian keuangan (anggaran/realisasi/sponsor) **hanya bila izin** `event.post-finance`; tombol aksi yang sudah ada (Ubah, Operasional event, Catat keuangan, Atur kompetisi/Academy, Hapus) sesuai izin. URL bisa dibuka langsung (`?event=<id>`) supaya bisa dibagikan.

### Poster event

- Satu poster per event, opsional, diunggah dari form Buat/Ubah event dengan pratinjau, ganti dan hapus.
- Kolom baru `club_events.poster_path` (nullable). Disimpan di disk `public_uploads` folder `events/` (pola foto coach di `CoachController`, tanpa `storage:link`).
- Validasi server: JPG/PNG/WebP, maks 2 MB; nama file acak. Poster lama dihapus setelah penggantinya tersimpan.
- Tanpa poster: kartu memakai latar warna jenis event + ikon (bukan gambar kosong). Rasio kartu tetap 4:5, `object-cover`; di detail tampil utuh.
- **Perhatikan beberapa subdomain:** file upload ditulis ke folder publik Team, sedangkan portal Academy memakai folder publik sendiri, sehingga URL relatif `/uploads/...` akan 404 di sana. URL poster harus absolut ke host Team (`TEAM_URL`) bila dibaca dari host lain. Cek juga bahwa deploy tidak menghapus `public/uploads`.

### Backend

| Berkas | Perubahan |
| --- | --- |
| Migration baru, `SaveClubEvent` / request event | `poster_path`, unggah/ganti/hapus, izin `event.manage` |
| `ClubEventController@index` | Terima `view` (`grid`/`calendar`/`list`) dan `month` (`Y-m`). Untuk `calendar`, kirim event yang beririsan dengan bulan itu (mulai ≤ akhir bulan dan selesai ≥ awal bulan), tanpa paginasi; selain itu perilaku lama. Data keuangan tetap disaring izin seperti sekarang. |
| Test | Kalender mengembalikan event lintas bulan, filter audience tetap berlaku, data anggaran tidak terkirim tanpa izin; unggah poster (`Storage::fake('public_uploads')`), tolak tipe/ukuran salah, ganti menghapus file lama. |

Selesai jika: ketiga tampilan konsisten dengan filter, detail lengkap tanpa membuka form ubah, aksi lama tetap bisa dari detail.

---

## R5 — Absensi di hris.eloasispadel.com

Spesifikasi lengkap ada di **[25-hris-absensi-plan.md](25-hris-absensi-plan.md)**. Ringkasnya: aplikasi Laravel yang sama pada subdomain baru; karyawan absen dari HP dengan **pengenalan wajah** (logika HRIS Laksamana), radius 30 m, **shift bergantian** dengan tanda terlambat, dan antrean persetujuan di Team. Cuti, payroll berkomponen, rekrutmen, dan KPI **ditunda** sampai diminta.

Dependency `onnxruntime-web` pada R5 hanya ditambahkan setelah pengguna menyetujuinya (25 §11).

---

## Pertanyaan yang masih terbuka

Hanya untuk R5, ada di [25 §11](25-hris-absensi-plan.md). R0–R4 sudah bisa dikerjakan.

## Prompt untuk Sonnet (per fase)

```
Kerjakan fase R<n> dari docs/24-revisi-tampilan-plan.md di repo El Oasis
(untuk R5, ikuti docs/25-hris-absensi-plan.md).
Baca dulu CLAUDE.md, docs/06-frontend.md, dan bagian R<n> + "Aturan untuk pelaksana".
Buat branch baru dari main, kerjakan hanya fase itu, jalankan semua pemeriksaan
di bagian aturan, cek tampilan 360 px dan 1366 px, perbarui dokumen 05/07/09,
lalu push dan buat PR. Jangan merge.
```
