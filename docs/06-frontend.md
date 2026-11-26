# 06 — Frontend (Inertia + Vue 3 + shadcn-vue)

## Pola data

- **Server-driven.** Controller mengirim props via `Inertia::render('Reservations/Index', [...])`. Tidak ada state global (Pinia tidak diperlukan).
- **Props diketik.** Data dikirim sebagai DTO `spatie/laravel-data` → `php artisan typescript:transform` menghasilkan `resources/js/generated/generated.d.ts`. Jalankan ulang setiap DTO/enum berubah.
- **Shared props** (`HandleInertiaRequests`): `auth.user {id,name,email,phone,…}`, `auth.role {name,label}`, `auth.permissions: string[]`, flash toast lewat `Inertia::flash('toast', ['type' => 'success', 'message' => '…'])`, `club {name, open_hour, close_hour}` (mulai F1-01), `enums` (opsi select + label + warna dari `App\Enums\EnumRegistry`, dikirim sekali via `Inertia::once`; baca dengan `useEnums()`).
- **Form:** `useForm()` → `form.post(route)`; sukses = redirect back + flash → toast Sonner. Error → `form.errors.field`.
- **Filter & paginasi:** query string; `router.get(url, filters, {preserveState: true, replace: true})`. Paginasi dari `->paginate()->withQueryString()`.
- **Endpoint JSON** hanya untuk hal live/kecil: `reservations.quote`, pencarian customer combobox (`customers.search`). Panggil via `fetch`/axios, bukan Inertia visit.
- **Deferred props** (Inertia 3) untuk grafik dashboard & BEP; tampilkan Skeleton saat memuat.
- **Polling** opsional di Jadwal Lapangan (`usePoll(30000, {only: ['reservations']})`) agar 2 kasir melihat booking terbaru.

## Komponen shadcn-vue yang dipakai

Button, Card, Input, Label, Select, Combobox, Textarea, Checkbox, Switch, Tabs, Table, Badge, Dialog, Sheet, AlertDialog (konfirmasi hapus/posting), DropdownMenu, Popover, Calendar/DatePicker, Tooltip, Sonner (toast), Skeleton, Sidebar, Separator, Pagination, Progress.

## Komponen domain (`components/app/`)

| Komponen                                                   | Fungsi                                                                                                |
| ---------------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| `PageHeader`                                               | Judul + subjudul + slot aksi (pola `.pagehead` prototype)                                             |
| `KpiCard`                                                  | Label uppercase kecil, nilai besar, sub-teks, garis atas berwarna (`tone`: default/positive/negative) |
| `StatusBadge`                                              | Badge dari enum (label & warna dari shared `enums`)                                                   |
| `MoneyInput`                                               | Input angka dengan pemisah ribuan, nilai integer                                                      |
| `MoneyText`                                                | Tampil Rupiah penuh/ringkas (`short` prop)                                                            |
| `PriceQuoteBox`                                            | Kotak hijau putus-putus preview harga (pola `.pricepreview`)                                          |
| `ConflictAlert`                                            | Alert merah bentrok jadwal                                                                            |
| `ScheduleGrid`                                             | Grid jam × lapangan untuk Jadwal                                                                      |
| `CustomerCombobox`                                         | Cari/buat pelanggan                                                                                   |
| `PeriodFilter`                                             | Tabs periode + date/month/year                                                                        |
| `DataTable`                                                | Wrapper TanStack Table + paginasi server                                                              |
| `ChartCard` + `TrendChart`, `DonutChart`, `OccupancyChart` | vue-chartjs, warna dari palet                                                                         |
| `BreakEvenPanel`                                           | Panel gelap gradien BEP & ROI + progress bar gradien                                                  |
| `EmptyState`                                               | Pesan kosong                                                                                          |
| `ConfirmDialog`                                            | AlertDialog generik                                                                                   |
| `FinanceLinkIcon`                                          | Ikon 🔗 + tooltip sumber transaksi                                                                    |

## Composables & lib

- `usePermission()` → `can(perm)`, `hasRole(role)`.
- `usePriceQuote(form)` → watch field, debounce, panggil `reservations.quote`.
- `usePeriodFilter()` → sinkron filter dashboard dengan URL.
- `lib/format.ts` → `formatRupiah`, `formatRupiahShort`, `formatDate`, `formatHour`, `MONTHS_ID` (BR-80, BR-81).

## Tema (dari prototype)

- **Logo & ikon (2026-11-11):** sumber asli di root project — `El Oasis Logo-04.png` (logo + teks, dipakai di login) & `El Oasis Visual Asset-07.png` (ikon). Versi web dioptimasi di `public/images/brand/` (`el-oasis-logo.webp` ~12 KB, `el-oasis-icon.webp` ~5 KB, + PNG fallback, `icon-192/512.png`) dan `public/favicon.ico` (16/32/48), `favicon-32x32.png`, `apple-touch-icon.png`. Login memakai varian `el-oasis-logo-on-dark.webp` (tanpa latar putih — permintaan owner): ikon warna asli, teks diwarnai ulang gradien brand terang (#3DDC84 → #2FC4D8 → #6FB6FF) karena biru tua aslinya tidak terbaca di latar gelap. Logo asli `el-oasis-logo.webp` untuk latar terang (laporan, PDF). Jangan pakai PNG asli langsung (300+ KB).
- **Font:** Plus Jakarta Sans (400–800, via Bunny Fonts di `vite.config.ts`), fallback Segoe UI — lebih lembut dari font bawaan starter kit (keputusan owner 2026-11-11).
- **Sidebar:** semua menu prototype selalu tampil sesuai izin. Modul yang belum dibangun diberi `soon: 'Fase N'` di `lib/navigation.ts` → tampil non-aktif dengan badge "Segera". Saat modul selesai, ganti `href: '#'` dengan route Wayfinder dan hapus `soon`.

Ubah CSS variable shadcn di `resources/css/app.css`. Nilai acuan prototype:

| Token prototype | Hex       | Dipetakan ke                            |
| --------------- | --------- | --------------------------------------- |
| green           | `#2ECC71` | `--success`, chart-1                    |
| teal            | `#17A2B8` | `--primary` (fokus ring, link), chart-2 |
| blue            | `#1B6FD8` | `--info`, chart-3                       |
| dark            | `#0B2540` | `--foreground` judul, sidebar bawah     |
| deep            | `#0B3D2E` | sidebar atas                            |
| bg              | `#F2F7F6` | `--background`                          |
| card            | `#FFFFFF` | `--card`                                |
| txt             | `#12333F` | `--foreground`                          |
| muted           | `#6B8390` | `--muted-foreground`                    |
| line            | `#E2ECEA` | `--border`, `--input`                   |
| red             | `#E74C3C` | `--destructive`                         |
| amber           | `#F39C12` | `--warning`                             |

- Gradien brand `linear-gradient(120deg,#2ECC71 0%,#17A2B8 55%,#1B6FD8 100%)` → utility `bg-brand-gradient`: tombol primer, tab aktif, teks logo "EL OASIS" (bg-clip-text), progress BEP, sel Lunas di jadwal.
- Sidebar: `linear-gradient(175deg,#0B3D2E 0%,#0B2540 100%)`, teks putih 75%, item aktif latar hijau 14% + border kiri hijau 3px.
- Login: latar `linear-gradient(160deg,#0B3D2E,#0B2540)`, logo gradien, kartu form transparan.
- Radius kartu 14px, tombol pill (rounded-full).
- Palet chart: `#2ECC71 #17A2B8 #1B6FD8 #9B59B6 #F39C12 #E74C3C #1ABC9C #34495E #E67E22 #7F8C8D #27AE60 #2980B9`.
- Tampilan utama ditetapkan **terang** sesuai permintaan pengguna (2026-11-11); sidebar tetap memakai gradien gelap El Oasis. Inisialisasi browser mengabaikan preferensi gelap/sistem lama dan menyimpan `light`; render awal Blade juga terang agar tidak berkedip. Pengaturan tampilan menjelaskan tema tetap ini.

## Aturan yang bisa diklik (F6-26, ADR-069)

- **Tidak ada teks bergaris bawah sebagai tombol.** Aksi dan tautan memakai `<Button>` (`variant="outline"` untuk aksi kedua; `as-child` untuk `<Link>`/`<a>`). Jangan pakai `variant="link"`, `underline`, atau teks berwarna saja.
- **Tombol aksi harus terlihat berbentuk tombol sebelum disorot.** `ghost` hanya untuk ikon di bilah atas/sidebar dan pilihan di dalam kotak segmen yang berbingkai.
- **Bila sebuah area menyala saat disorot, seluruh areanya bisa diklik.** Baris `DataTable` yang punya halaman/rincian memakai prop `rowAction`; kartu dan baris buatan sendiri memakai `isAreaClick` (`lib/row-click.ts`) agar tombol di dalamnya tetap bekerja sendiri. Tetap sediakan satu tombol/tautan di dalamnya untuk pengguna keyboard.
- Nama record yang membuka halaman: `components/app/RecordLink.vue`.
- Judul `<details>` memakai kelas `disclosure-button` (`resources/css/app.css`).
- Website publik (`pages/website/`) memakai gayanya sendiri di `resources/css/website.css`.

## Responsif

≥ 1080px: grid dashboard 2:1 dan 1:1. < 1080px: satu kolom. < 800px: sidebar collapse jadi ikon (komponen Sidebar shadcn-vue `collapsible="icon"`), tabel di-scroll horizontal, `ScheduleGrid` min-width 760px dengan scroll.

## Jadwal live (F6-04)

ScheduleTimeline memperluas jadwal harian dengan kartu durasi, sumbu jam, garis sekarang dan sticky header. ScheduleLiveService memasok epoch server/WIB, batas hari serta interval status, countdown target dan tautan draf WhatsApp. provideScheduleClock memakai performance.now untuk elapsed time dan timer dibersihkan saat unmount. ScheduleLiveBadge/Contact dipakai ulang pada kalender, tabel dan detail. Polling 30 detik memuat ulang data tampilan aktif, dijeda saat form/dialog aksi dibuka. UI tetap menampilkan pembayaran/kehadiran terpisah dari fase waktu; tidak ada perubahan state booking otomatis. Kalender bulan ringkas menampilkan fase; kontak melalui detail. Belum ada drag/drop.

F6-05: ReservationFormSheet memakai coachingOptions dan can.coaching dari server. Input coach/peserta ikut usePriceQuote; frontend tidak menghitung total coaching, fee atau total gabungan. PriceQuoteBox menampilkan biaya terpisah, payment fieldset bernama Pembayaran lapangan/raket. Tarif master per peserta/sesi dapat diatur pada Coach. useCoachSessionQuote menggantikan rumus uang di preview Sesi Coach dengan GET server (AJAX, abort saat input berubah). Jadwal/tabel menampilkan coach; polling juga memperbarui pilihan coach dan kemampuan actor saat form tertutup. Booking/sesi lama tetap memakai snapshot lama.

Academy (F6-09) menggunakan token CSS, logo, font, AppLayout dan komponen domain Team yang sama. Sidebar berganti menurut portal dan permission; tautan berpindah subdomain menggunakan navigasi dokumen biasa agar sesi cookie bersama berlaku. Halaman calon murid memakai layout publik dari tema yang sama. Data bisnis/kuota/rating/laporan dari server; Vue hanya memformat dan mengedit input. Tanggal model Academy diserialisasi YYYY-MM-DD untuk menghindari pergeseran UTC.
