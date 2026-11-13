# 00 — Overview

## Latar belakang

Sebelum rekonstruksi Laravel, El Oasis Padel memakai prototype `El Oasis Padel - Sistem Monitoring.html`: satu file HTML, data di `localStorage` browser, login PIN untuk 2 peran (Management, Investor). Prototype membuktikan alur bisnisnya, tetapi:

- data hanya ada di satu browser/komputer, rawan hilang;
- PIN dipakai bersama, tidak ada jejak siapa melakukan apa;
- 2 kasir bisa double-booking lapangan yang sama;
- pelanggan hanya teks nama, nominal DP tidak tercatat;
- gaji bisa tercatat dobel di bulan yang sama.

## Tujuan

Membangun ulang sebagai aplikasi web multi-user (Laravel + Inertia + Vue + shadcn-vue) yang:

1. **Paritas fitur** dengan semua modul prototype (lihat peta di bawah).
2. **Multi user** dengan peran & izin (lihat [02](02-roles-permissions.md)).
3. Data aman di database, ada backup otomatis, ada log aktivitas.
4. Dashboard investor (omset, profit, okupansi, BEP, ROI) yang angkanya bisa dipercaya.
5. Bisa memindahkan data lama dari file backup JSON prototype.

## Di luar scope versi pertama

Portal booking pelanggan, payment gateway, notifikasi WhatsApp, open match, POS dengan stok, multi cabang → Fase 4 ([07](07-roadmap.md)).

## Profil klub (default data)

- 3 lapangan, jam buka 06:00 – tutup 23:00.
- Slot tarif per jam per lapangan:

| Slot  | Jam   | Weekday | Weekend |
| ----- | ----- | ------- | ------- |
| Pagi  | 06–10 | 150.000 | 200.000 |
| Siang | 10–15 | 120.000 | 150.000 |
| Sore  | 15–18 | 180.000 | 250.000 |
| Malam | 18–23 | 250.000 | 300.000 |

- Sewa raket 35.000/raket, iuran member default 1.500.000/bulan.
- Investasi awal 3.500.000.000, mulai operasi 2026-06-01, target omset 450 jt/bulan, target profit 200 jt/bulan.

## Peta prototype → sistem baru

| Menu prototype   | Modul baru                                                  | Catatan                                                           |
| ---------------- | ----------------------------------------------------------- | ----------------------------------------------------------------- |
| Login PIN        | Auth starter kit (email + password) + peran                 |                                                                   |
| Dashboard        | Dashboard                                                   | Sama, + kontrol izin per kartu                                    |
| Reservasi        | Reservasi (Jadwal + Daftar)                                 | + pelanggan, pembayaran DP/pelunasan, kunci anti double-booking   |
| Coach            | Coach + Sesi Coach                                          | + sesi dengan lapangan otomatis memblokir lapangan                |
| Event & Turnamen | Event                                                       | Sama                                                              |
| Promo & Partner  | Partnership                                                 | Sama                                                              |
| Member           | Member                                                      | + riwayat periode                                                 |
| Pendapatan Lain  | Keuangan → Pendapatan                                       | ledger `transactions`                                             |
| Pengeluaran      | Keuangan → Pengeluaran                                      | ledger `transactions`                                             |
| Karyawan         | Karyawan + Payroll                                          | payroll unik per bulan                                            |
| Pengaturan       | Pengaturan (Klub, Lapangan, Tarif, Investasi) + Kelola User | PIN dihapus, diganti akun                                         |
| Data & Backup    | Laporan + Log Aktivitas + Backup otomatis                   | backup JSON diganti spatie/laravel-backup; ada importer data lama |

## Glosarium

| Istilah             | Arti                                                              | Nama di kode                                            |
| ------------------- | ----------------------------------------------------------------- | ------------------------------------------------------- |
| Lapangan            | Court padel                                                       | `Court`                                                 |
| Slot tarif          | Rentang jam dengan harga weekday/weekend                          | `PriceSlot`                                             |
| Reservasi / booking | Sewa lapangan oleh pelanggan                                      | `Reservation`                                           |
| DP                  | Uang muka; booking belum lunas                                    | `ReservationStatus::DownPayment`                        |
| Lunas               | Sudah dibayar penuh                                               | `ReservationStatus::Paid`                               |
| Batal               | Dibatalkan, tidak dihitung omset & tidak memblokir jadwal         | `ReservationStatus::Cancelled`                          |
| Sesi coach          | Les dengan coach                                                  | `CoachSession`                                          |
| Tarif coach         | Harga per jam yang dibayar pelanggan                              | `rate_per_hour`                                         |
| Fee coach           | Bagian coach per jam (biaya klub)                                 | `fee_per_hour`                                          |
| Margin klub         | Tarif − Fee                                                       | (dihitung)                                              |
| Event               | Turnamen/kompetisi/fun games/clinic/community day                 | `ClubEvent` (hindari bentrok nama dengan Laravel Event) |
| Partnership         | Promo, kolaborasi brand, sponsorship, endorse                     | `Partnership`                                           |
| Posting keuangan    | Membuat transaksi pendapatan/pengeluaran otomatis dari modul lain | `FinancePostingService`                                 |
| Omset               | Total pendapatan (semua transaksi `income`)                       |                                                         |
| Okupansi            | Jam lapangan terjual ÷ kapasitas jam                              |                                                         |
| BEP                 | Break Even Point — saat akumulasi profit ≥ investasi awal         |                                                         |
| ROI tahunan         | Rata-rata profit bulanan × 12 ÷ investasi                         |                                                         |

Scope tambahan pengguna 13 November 2026: M13 Inventaris general untuk pemantauan barang dan M14 El Oasis Academy sesuai prototype el-oasis-academy.html, tema Team, akun/sesi bersama, dan kelas memblokir lapangan Team. Panduan [18](18-inventory-academy.md) dan [19](19-academy-hosting.md).
