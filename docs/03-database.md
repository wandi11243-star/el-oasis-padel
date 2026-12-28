# 03 — Database

Konvensi: `id` bigint auto increment, `timestamps()` di semua tabel, uang = `unsignedBigInteger` Rupiah, tanggal bisnis = `date`, jam = `unsignedTinyInteger` (0–24). Kolom `created_by` = FK `users.id` nullable `nullOnDelete`.

## Diagram relasi (ringkas)

```
users 1─0..1 coaches
customers 1─* reservations 1─* reservation_slots *─1 courts
customers 1─* members 1─* membership_periods
coaches 1─* coach_sessions *─0..1 reservations
reservations / membership_periods ─* payments (morph payable)
reservations / coach_sessions / club_events / partnerships / membership_periods / payroll_runs ─* transactions (morph source)
transaction_categories 1─* transactions
```

## Master & pengaturan

### `legacy_import_runs` (F3-06)

`id` bigint, `source` string UNIQUE (nilai prototype), `sha256` char(64) checksum konten input yang dibaca, `user_id` FK nullable/nullOnDelete, `summary` JSON (jumlah modul/omset/selisih/link diabaikan), timestamps. Penanda impor sekali dibuat atomik bersama data impor; simulasi/failure tidak menyimpan marker. Tidak menyimpan file JSON atau PIN. Morph activity: `legacy_import_run`, model/factory tersedia. ID unik tetap melindungi impor ulang bila sumber kosong atau cache lock berakhir.

### `report_exports` dan `notifications` (F3-03)

`report_exports`: id bigint, uuid unique (route key), user_id FK cascadeOnDelete, from/to date inklusif, status string (`queued|processing|ready|failed`), sheets JSON (cakupan izin saat diminta/diproses), path nullable (disk local privat), finished_at nullable, timestamps; index user_id/created_at. Morph activity: `report_export`. UUID tidak dipakai sebagai subject_id activity log yang bertipe bigint. Model/factory tersedia.

`notifications`: struktur Laravel database notification (UUID id, type, notifiable morph, data text, read_at nullable, timestamps). Notifiable memakai morph `user`. F3-03 menyimpan ReportReady; F3-08 menambahkan MemberExpiring/ReservationUnpaid dengan payload ID sumber dan tanggal siklus. Pengingat memakai UUIDv5 deterministik (user/jenis/ID/tanggal) dan UNIQUE primary key sebagai deduplikasi, tanpa migrasi/model/morph baru. read_at adalah state inbox pribadi; row tak relevan disaring, tidak dihapus. Lihat docs/14.

### `users` (dari starter kit, ditambah)

| Kolom         | Tipe                 | Catatan                          |
| ------------- | -------------------- | -------------------------------- |
| phone         | string(20) nullable  |                                  |
| is_active     | boolean default true | user nonaktif ditolak saat login |
| last_login_at | timestamp nullable   |                                  |

### Peran & izin (spatie/laravel-permission)

Tabel bawaan package: `roles`, `permissions`, `model_has_roles`, `role_has_permissions`. Tambahan kolom di `roles`:

| Kolom       | Tipe            | Catatan                                                         |
| ----------- | --------------- | --------------------------------------------------------------- |
| label       | string          | nama tampil, mis. "Kasir"                                       |
| description | string nullable |                                                                 |
| is_system   | boolean         | 5 peran bawaan = true → tidak bisa dihapus/ganti slug (ADR-014) |

Permission **tidak** dibuat lewat UI — hanya lewat `PermissionSeeder` (karena harus dicek di kode). Tiap permission punya `group` (modul) & `label` untuk tampilan checklist.

### `ClubSettings` (spatie/laravel-settings, grup `club`)

| Properti               | Tipe                   | Default                       |
| ---------------------- | ---------------------- | ----------------------------- |
| club_name              | string                 | "El Oasis Padel"              |
| open_hour              | int                    | 6                             |
| close_hour             | int                    | 23 (24 = sampai 00.00; harga baru Desember 2026 memakai 24) |
| racket_price           | int                    | 35000                         |
| member_packages        | array                  | `[{hours: 10, discount_percent: 30, price: 2275000}, {hours: 20, discount_percent: 50, price: 3250000}]` — paket jam member dibayar di muka (BR-141); 1–4 paket, jam unik |
| promo_enabled          | bool                   | false (dinyalakan migrasi harga baru, BR-142) |
| promo_percent          | int                    | 20 — diskon sewa lapangan saat promo aktif |
| promo_label            | string                 | "Promo pre-opening"           |
| trial_follow_up_message | string                | template WhatsApp follow-up trial; placeholder `{nama}`, `{tanggal}`, `{jam}`, `{lapangan}`, `{klub}` (BR-140) |
| investment_amount      | int                    | 3500000000                    |
| operation_start_date   | string (Y-m-d)         | 2026-06-01                    |
| target_monthly_revenue | int                    | 450000000                     |
| target_monthly_profit  | int                    | 200000000                     |
| revenue_recognition    | string (`full`/`paid`) | `full` — lihat BR-31, ADR-005 |

### `courts`

| Kolom      | Tipe                 | Catatan                                                    |
| ---------- | -------------------- | ---------------------------------------------------------- |
| name       | string               | "Lapangan 1"                                               |
| type       | string nullable      | indoor/outdoor                                             |
| is_active  | boolean default true | nonaktif = tidak tampil di grid & tidak dihitung kapasitas |
| sort_order | unsignedSmallInteger |                                                            |

### `price_slots`

| Kolom         | Tipe    | Catatan                                |
| ------------- | ------- | -------------------------------------- |
| name          | string  | Pagi/Siang/Sore/Malam                  |
| start_hour    | tinyint | inklusif                               |
| end_hour      | tinyint | eksklusif                              |
| weekday_price | bigint  | per jam per lapangan                   |
| weekend_price | bigint  | Sabtu, Minggu, & tanggal di `holidays` |

### `holidays`

`date` (unique), `name`.

### `court_blocks` (blokir lapangan untuk maintenance/event)

`court_id`, `date`, `start_hour`, `end_hour`, `reason`, `created_by`. Jam terblokir tidak bisa dibooking dan dikurangi dari kapasitas okupansi.

`court_id` FK restrictOnDelete; index `(court_id, date)` dan `date`. Jam unsignedTinyInteger, mulai inklusif dan selesai eksklusif; alasan string maksimal 255 karakter. Morph activity log: `court_block`. Action blokir dan Action create/update reservasi memakai row lock lapangan yang sama sebelum memeriksa konflik dan menulis, sehingga booking dan blokir baru tidak dapat saling melewati pemeriksaan saat request bersamaan (ADR-029).

### `customers`

| Kolom | Tipe                            | Catatan             |
| ----- | ------------------------------- | ------------------- |
| name  | string                          |                     |
| phone | string(20) nullable, **unique** | dinormalisasi `08…` |
| email | string nullable                 |                     |
| notes | text nullable                   |                     |

### `transaction_categories`

| Kolom      | Tipe          | Catatan                                       |
| ---------- | ------------- | --------------------------------------------- |
| name       | string        |                                               |
| slug       | string unique | dipakai kode untuk kategori sistem            |
| type       | string        | `income` / `expense`                          |
| is_system  | boolean       | kategori sistem tidak bisa dihapus/ganti slug |
| sort_order | smallint      |                                               |

Seed (slug → nama):

- **income:** `court_rental` Sewa Lapangan*, `racket_rental` Sewa Raket*, `fnb` F&B / Kiosk, `pro_shop` Pro Shop, `coach_booking` Coach Booking*, `event_registration` Event Bulanan*, `membership` Membership*, `sponsorship` Sponsorship / Partnership*, `forfeited_deposit` DP Hangus*, `other_income` Lainnya
- **expense:** `salary` Gaji Karyawan*, `utilities` Listrik & Air, `internet` Internet, `maintenance` Maintenance, `marketing` Marketing*, `land_rent` Sewa Lahan, `coach_fee` Fee Coach*, `equipment` Peralatan & Perlengkapan, `event_cost` Event (Biaya)*, `other_expense` Operasional Lain

(* = `is_system`, dipakai posting otomatis)

## Operasional

### `reservations`

| Kolom            | Tipe                                     | Catatan                              |
| ---------------- | ---------------------------------------- | ------------------------------------ |
| code             | string unique                            | `RSV-YYYYMMDD-<id 4 digit>` (ADR-018) |
| date             | date, index                              |                                      |
| court_id         | FK courts                                |                                      |
| start_hour       | tinyint                                  |                                      |
| duration_hours   | tinyint                                  | 1–4                                  |
| customer_id      | FK customers nullable                    |                                      |
| customer_name    | string                                   | snapshot / walk-in tanpa data        |
| member_id        | FK members nullable, nullOnDelete        | terisi = memakai jam paket member (BR-141; booking lama: jatah gratis BR-125); index (member_id, date) |
| membership_period_id | FK membership_periods nullable, nullOnDelete | paket yang jamnya dipakai booking ini (BR-141) |
| is_trial         | boolean default false, index             | booking trial pemain baru, gratis: semua nominal 0 (BR-140) |
| trial_followed_up_at | timestamp nullable                   | kapan pemain trial ditandai sudah dihubungi |
| trial_followed_up_by | FK users nullable, nullOnDelete      | siapa yang menandai                  |
| source           | string (enum `BookingSource`)            |                                      |
| racket_qty       | tinyint default 0                        | 0–12                                 |
| court_amount     | bigint                                   | snapshot harga                       |
| promo_amount     | int unsigned default 0                   | potongan promo otomatis atas sewa lapangan (BR-142) |
| racket_amount    | bigint                                   | snapshot                             |
| discount_amount  | bigint default 0                         |                                      |
| total_amount     | bigint                                   | court + racket − discount            |
| paid_amount      | bigint default 0                         | Σ `payments.amount` (refund negatif) |
| forfeited_amount | bigint default 0                         | dana hangus saat batal (BR-23)       |
| status           | string (enum `ReservationStatus`), index |                                      |
| attendance       | string nullable (enum `Attendance`)      | checked_in / no_show; null = belum dicatat (BR-17) |
| cancelled_reason | string nullable                          |                                      |
| recurring_group  | uuid nullable                            | booking berulang                     |
| notes            | text nullable                            |                                      |
| created_by       | FK users                                 |                                      |
| softDeletes      |                                          |                                      |

Index: `(date, court_id)`, `(date, status)`.

F2-09 memakai kolom `recurring_group` yang sudah tersedia, tanpa tabel/migrasi baru. UUID dibuat server per batch mingguan dan tidak menerima nilai dari client (BR-16).

### `reservation_slots` — kunci anti double-booking

| Kolom          | Tipe               |
| -------------- | ------------------ |
| reservation_id | FK cascadeOnDelete |
| court_id       | FK                 |
| date           | date               |
| hour           | tinyint            |

**UNIQUE (`court_id`, `date`, `hour`)**. Satu baris per jam yang dipakai. Dihapus saat reservasi dibatalkan/dihapus.

### `payments`

| Kolom                     | Tipe                          | Catatan                                     |
| ------------------------- | ----------------------------- | ------------------------------------------- |
| payable_type / payable_id | morphs                        | Reservation, MembershipPeriod               |
| kind                      | string (enum `PaymentKind`)   | `payment` / `refund`                        |
| amount                    | bigInteger (signed)           | positif untuk payment, negatif untuk refund |
| method                    | string (enum `PaymentMethod`) | cash, transfer, qris, ayo, other            |
| paid_at                   | datetime                      |                                             |
| received_by               | FK users                      |                                             |
| notes                     | string nullable               |                                             |

### `coaches`

| Kolom           | Tipe                       | Catatan                        |
| --------------- | -------------------------- | ------------------------------ |
| user_id         | FK users nullable unique   | untuk login coach              |
| name            | string                     |                                |
| specialization  | string nullable            |                                |
| level           | string (enum `CoachLevel`) |                                |
| phone           | string nullable            |                                |
| rate_per_hour   | bigint                     | tarif ke customer              |
| rate_per_participant_session | unsigned bigint nullable | tarif booking per peserta untuk seluruh sesi; null = belum diatur |
| fee_per_hour    | bigint                     | fee coach                      |
| available_days  | string nullable            | teks bebas, mis. "Senin–Jumat" |
| available_hours | string nullable            | mis. "16:00–21:00"             |
| bio             | text nullable              |                                |
| photo_path      | string nullable            |                                |
| is_active       | boolean                    |                                |

### `coach_sessions`

| Kolom            | Tipe                               | Catatan                                 |
| ---------------- | ---------------------------------- | --------------------------------------- |
| date             | date, index                        |                                         |
| start_hour       | tinyint                            |                                         |
| duration_minutes | smallint                           | 60, 90, 120, 180, 240                        |
| coach_id         | FK coaches                         | `restrictOnDelete`                      |
| customer_id      | FK nullable                        |                                         |
| customer_name    | string                             |                                         |
| court_id         | FK nullable                        |                                         |
| reservation_id   | FK nullable                        | reservasi milik sesi lama atau booking induk tambahan |
| status           | string (enum `CoachSessionStatus`) |                                         |
| rate_snapshot    | bigint                             | tarif/jam saat dibuat                   |
| fee_snapshot     | bigint                             | fee/jam saat dibuat                     |
| booking_managed | boolean default false | coaching tambahan dikelola dari Reservasi |
| participant_count | unsigned smallint default 1 | jumlah peserta |
| participant_rate_snapshot | unsigned bigint nullable | tarif peserta/sesi saat dibuat; null untuk per jam lama |
| created_by       | FK users                           |                                         |

Tambahan F6-05 pada coach_sessions: booking_managed (boolean default false) menandai coaching tambahan yang dikelola dari Reservasi; participant_count (unsigned smallint default 1); participant_rate_snapshot (unsigned bigint nullable). Null pada snapshot peserta mempertahankan perhitungan per jam lama. Rate/fee lama tidak ditimpa oleh migration. Booking dapat memiliki riwayat sesi batal; SaveBooking menjaga paling banyak satu sesi aktif per reservasi. Model tetap CoachSession (morph map coach_session sudah terdaftar), tidak menambah model ledger baru.

### `club_events`

| Kolom                 | Tipe                        |
| --------------------- | --------------------------- |
| name                  | string                      |
| type                  | string (enum `EventType`)   |
| start_date / end_date | date                        |
| target_participants   | unsignedInteger default 0   |
| registration_fee      | bigint default 0            |
| registered_count      | unsignedInteger default 0   |
| budget                | bigint default 0            |
| actual_cost           | bigint default 0            |
| sponsor               | string nullable             |
| description           | text nullable               |
| status                | string (enum `EventStatus`) |
| visibility            | string(20) default `public`, index (enum `EventVisibility`) |
| client_name           | string(150) nullable        |
| client_phone          | string(40) nullable         |
| created_by            | FK users                    |

### `partnerships`

| Kolom          | Tipe                              |
| -------------- | --------------------------------- |
| name           | string                            |
| type           | string (enum `PartnershipType`)   |
| partner_name   | string nullable                   |
| start_date     | date                              |
| end_date       | date nullable                     |
| contract_value | bigint default 0                  |
| cost           | bigint default 0                  |
| description    | text nullable                     |
| status         | string (enum `PartnershipStatus`) |
| created_by     | FK users                          |

### `competitors` (BR-127)

| Kolom         | Tipe                                                             |
| ------------- | ---------------------------------------------------------------- |
| name          | string(150)                                                      |
| status        | string(20): operating / coming_soon / closed, index              |
| area          | string(100) nullable                                             |
| address       | string(255) nullable                                             |
| maps_url      | string(500) nullable, https                                      |
| distance_km   | decimal(5,1) nullable, jarak dari El Oasis                       |
| courts_count  | unsigned smallint nullable                                       |
| court_type    | string(20) nullable: indoor / outdoor / mixed                    |
| open_time     | string(5) nullable, HH:MM                                        |
| close_time    | string(5) nullable, HH:MM                                        |
| offpeak_price | unsigned int nullable, Rp per jam per lapangan                   |
| peak_price    | unsigned int nullable, Rp per jam per lapangan                   |
| facilities    | json nullable, daftar kunci `Competitor::FACILITIES`             |
| phone         | string(30) nullable                                              |
| instagram     | string(150) nullable, @akun atau tautan https                    |
| website       | string(255) nullable, https                                      |
| opened_on     | date nullable                                                    |
| checked_on    | date nullable, tidak boleh setelah hari ini                      |
| notes         | text nullable                                                    |
| created_by    | FK users nullable, nullOnDelete                                  |

### `members`

| Kolom       | Tipe         | Catatan                        |
| ----------- | ------------ | ------------------------------ |
| customer_id | FK customers, restrictOnDelete | Pelanggan tetap ada setelah member dihapus |
| start_date  | date         |                                |
| end_date    | date, index  | Aktif jika `end_date >= today` |
| created_by  | FK users     |                                |

### `membership_periods`

`member_id`, `period_start`, `period_end`, `amount`, `hours` (jam paket; 0 = periode iuran lama), `discount_percent` (snapshot diskon yang ditampilkan), `kind` (`registration`/`renewal`), `is_paid` boolean, `created_by`. Migrasi 2026-12-28 menghapus `members.monthly_fee` (BR-141).

`member_id` cascadeOnDelete; posting polimorfik seluruh periode dibersihkan lewat `DeleteMember` + `FinancePostingService` sebelum penghapusan. Periode merupakan snapshot dan tidak diubah saat profil member diedit (ADR-026).

### `employees`

`name`, `position`, `monthly_salary` bigint, `start_date`, `is_active`.

`monthly_salary` unsignedBigInteger (integer Rupiah), `start_date` date, `is_active` boolean default true. Mutasi master dicatat di activity log (morph `employee`).

### `payroll_runs`

| Kolom          | Tipe               | Catatan                                |
| -------------- | ------------------ | -------------------------------------- |
| period         | char(7) **unique** | `2026-07`                              |
| total_amount   | bigint             |                                        |
| employee_count | smallint           |                                        |
| details        | json               | snapshot [{employee_id, name, salary}] |
| posted_by      | FK users           |                                        |

`posted_by` nullable/nullOnDelete. Model sumber buku besar menggunakan morph `payroll_run`. Rincian JSON merupakan snapshot; tidak ada FK ke master karyawan di dalam snapshot. Mengubah/menghapus karyawan tidak mengubah riwayat payroll atau pengeluaran yang telah diposting.

## Keuangan

### `transactions` — buku besar tunggal

| Kolom                   | Tipe                        | Catatan             |
| ----------------------- | --------------------------- | ------------------- |
| type                    | string (`income`/`expense`) |                     |
| date                    | date                        |                     |
| category_id             | FK transaction_categories   |                     |
| description             | string                      |                     |
| amount                  | bigint                      | selalu positif      |
| source_type / source_id | nullableMorphs              | null = input manual |
| created_by              | FK users                    |                     |

Index: `(type, date)`, `(category_id, date)`, `(source_type, source_id)`.

## Enum (PHP backed string, masing-masing punya `label()` Bahasa Indonesia & `color()` untuk badge)

| Enum                 | Nilai → Label                                                                                                                                                                                                    |
| -------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `ReservationStatus`  | `down_payment` DP · `paid` Lunas · `cancelled` Batal                                                                                                                                                             |
| `BookingSource`      | `ayo_app` Ayo App · `whatsapp` WhatsApp · `walk_in` Walk-in · `instagram` Instagram · `other` Lainnya                                                                                                            |
| `Attendance`         | `checked_in` Hadir · `no_show` Tidak Hadir                                                                                                                                                                       |
| `PaymentMethod`      | `cash` Tunai · `transfer` Transfer · `qris` QRIS · `ayo` Ayo · `other` Lainnya                                                                                                                                   |
| `PaymentKind`        | `payment` Pembayaran · `refund` Pengembalian                                                                                                                                                                     |
| `RevenueRecognition` | `full` Penuh saat tanggal main · `paid` Sebesar yang dibayar                                                                                                                                                     |
| `CoachLevel`         | `beginner` Beginner · `intermediate` Intermediate · `advanced` Advanced · `all` Semua Level                                                                                                                      |
| `CoachSessionStatus` | `scheduled` Terjadwal · `completed` Selesai · `cancelled` Batal                                                                                                                                                  |
| `EventType`          | `tournament` Turnamen · `competition` Kompetisi · `fun_games` Fun Games · `coaching_clinic` Coaching Clinic · `community_day` Community Day · `other` Lainnya                                                    |
| `EventStatus`        | `planned` Direncanakan · `registration_open` Buka Pendaftaran · `ongoing` Berlangsung · `completed` Selesai · `cancelled` Batal                                                                                  |
| `PartnershipType`    | `discount_promo` Promo Diskon · `brand_collab` Kolaborasi Brand · `sponsorship` Sponsorship · `endorsement` Endorse Pemain/Tim · `media_partner` Media Partner · `community` Program Komunitas · `other` Lainnya |
| `PartnershipStatus`  | `draft` Draft · `active` Aktif · `completed` Selesai · `cancelled` Batal                                                                                                                                         |
| `TransactionType`    | `income` Pendapatan · `expense` Pengeluaran                                                                                                                                                                      |

Warna badge (ikut prototype): hijau = Lunas/Aktif/Selesai; kuning = DP/Terjadwal/Buka Pendaftaran; merah = Batal/Expired/Nonaktif; abu = Draft/Direncanakan; biru = Berlangsung.

## Inventaris dan Academy (F6-08/F6-09)

Migration 2026_11_16_000000: inventory_items (name/category/unit/location, available_quantity/damaged_quantity/minimum_quantity unsigned integer, is_active, notes); inventory_movements (FK item RESTRICT, kind, quantity, available_after/damaged_after, date, notes, created_by). Saldo ditulis hanya melalui RecordInventoryMovement dengan row lock; riwayat tidak dihapus.

Migration 2026_11_16_010000:

| Tabel | Isi utama |
| --- | --- |
| academy_settings | Satu row; kontak/tagline, batas izin, JSON policies/rubric |
| academy_programs | Slug UNIQUE, nama, sasaran, fokus, aktif, JSON curriculum/promotion |
| academy_packages | Program nullable FK, jenis/nama, jumlah sesi/pengganti, price unsignedBigInteger nullable, aktif |
| academy_students | User nullable UNIQUE FK, program FK, profil/kontak/sisi, level awal, tanggal, consent/opt-in/kandidat tim |
| academy_classes | Program, coach_user_id, court_id FK, siklus/jadwal, JSON days, menit durasi, minggu, kapasitas, status |
| academy_sessions | Class FK, court_block_id nullable UNIQUE FK, number/week/date/time, JSON blocks, tema/mode/status/summary; UNIQUE(class_id, number) |
| academy_enrollments | Student/package/class FK, status/start, snapshot kuota/harga, paid_amount unsignedBigInteger, paid_on/method, JSON targets |
| academy_attendances | Session/enrollment FK, status, is_makeup, notes; UNIQUE(session_id, enrollment_id) |
| academy_assessments | Student/class/coach FK, tahap/date, JSON scores/tests, report/notes/video_url; UNIQUE(student_id,class_id,stage) |
| academy_tournaments | Format/jadwal, jumlah court/ronde/poin, level, fee unsignedBigInteger nullable, JSON registrations/teams, status |
| academy_matches | Tournament nullable FK, date/round/court, JSON team_a/team_b/stats, team keys, score_a/score_b nullable |
| academy_requests | Student/session/package/creator nullable FK, type/status, calon/contact/experience/reason/response |

Semua ber-timestamps, semua FK operasional RESTRICT; created_by dapat null saat akun dihapus. Foreign key registrasi/pemain yang disimpan sebagai JSON divalidasi Action; profil operasional tidak dihapus, dinonaktifkan. Uang tetap integer Rupiah. Morph map semua model dengan activity log ditambahkan; academy_enrollment mengimplementasikan PostsToLedger. Kategori sistem income baru academy_fees. Struktur dan aturan di [18](18-inventory-academy.md).

Migration additive 2026_11_16_020000 memberi academy_packages.seed_key nullable UNIQUE untuk identitas default yang stabil. Seed ulang tidak membuat ulang nama paket lama setelah pengguna mengganti nama/harga. Field ini tidak dapat ditulis melalui form katalog.

Migration 2026_11_16_030000 menormalkan key aspek penilaian prototype menjadi control/serve/glass/positioning/decisions/teamwork sambil mempertahankan nilai/rubrik. Teks UI tetap Indonesia.

Migration `2026_11_17_000000`: `academy_tournaments.club_event_id` nullable UNIQUE FK RESTRICT ke `club_events`; Action selalu memasang hubungan saat membuat turnamen. Turnamen lama diberi event bersama satu per record, tanpa pencocokan nama yang berisiko mencampur histori dan tanpa posting uang. `club_events.registration_fee` menjadi unsignedBigInteger nullable untuk mempertahankan nilai “belum ditetapkan” dari Academy. Salinan metadata kompatibilitas di tournament disinkronkan Action/Service; event menjadi identitas bersama. Tidak menambah koneksi atau database baru.

## Revisi operasional F6-22

`club_events` menambah `audience` (general/academy), `court_ids` JSON dan `start_hour`/`end_hour` nullable. `court_blocks.club_event_id` nullable menunjuk sumber event dengan RESTRICT saat delete. Agenda tetap satu database dan identitas bersama; detail kompetisi tetap pada academy_tournaments.

`event_finance_entries`: club_event_id (FK RESTRICT), type income/expense, date, amount unsignedBigInteger Rupiah, description, method, token UUID UNIQUE, created_by nullable, timestamps. Setiap bukti memiliki morph source event_finance_entry pada transactions; tidak menjadikan registered_count/budget sebagai pembayaran. Posting historis source club_event tetap terpisah sampai rekonsiliasi eksplisit dengan snapshot audit. Migration 2026_11_18 hanya telah diterapkan lokal demo/test.


Migration `2026_11_26_000000`: `poster_path` string nullable, jalur relatif di disk `public_uploads` (folder `events/`). File ikut backup lewat `public/uploads`.

## M17 Tahap 1 — Direktori komunitas

communities menyimpan profil dan status hubungan, dengan nama+kota unik dan soft delete. community_officers memakai leader_of unik dan nullable untuk membatasi satu ketua. community_members menghubungkan pelanggan yang sudah ada dengan komunitas lewat pasangan unik; pelanggan dengan hubungan anggota tidak dapat dihapus. community_contacts menyimpan riwayat komunikasi dan penyelesaian tindak lanjut.


### Riwayat main komunitas

community_plays memakai pasangan unik community_id dan played_on; community_play_attendees menyimpan profil pelanggan yang hadir dengan pasangan play_id dan customer_id unik. Waktu main dan tanggal mengikuti Asia/Jakarta.

## HRIS H1 — akun karyawan dan pengaturan absensi

- `employees.user_id`: FK `users` nullable, **UNIQUE**, `nullOnDelete`. Satu akun login per karyawan; menghapus user melepas tautan tanpa menghapus karyawan.
- `AttendanceSettings` (spatie/laravel-settings, grup `attendance`): `venue_lat`/`venue_lng` float nullable (null = lokasi belum diatur, radius dilewati), `radius_m` 30, `max_accuracy_m` 100, `early_window_minutes` 180, `late_tolerance_minutes` 5, `late_clock_out_minutes` 180, `face_threshold` 0,637.
- Tabel shift, wajah, dan absen menyusul di H2–H4 ([25](25-hris-absensi-plan.md) §8).

## HRIS H2 — shift

- `shifts`: name (unik, ≤ 50), start_time/end_time (TIME; selesai ≤ mulai = lewat tengah malam), color (#rrggbb), is_active. Morph activity: `shift`.
- `shift_assignments`: employee_id (FK cascade), date, shift_id (FK nullable, **restrictOnDelete**), is_day_off, created_by; **UNIQUE(employee_id, date)**, index date. Sel kosong = tidak ada baris.

## HRIS H3 — wajah karyawan

- `employee_faces`: employee_id (FK cascade), model (`sface-2021dec-int8`), descriptors (TEXT, cast `encrypted:array` dengan APP_KEY, 3 × 128 angka, **hidden**), photo_path (disk `local` privat, `hris/faces/{employee}/{uuid}.jpg`), consent_at, status (`active`/`reset`), created_by, reset_at, reset_by; index (employee_id, status). Satu wajah aktif per karyawan dijaga Action dengan lock. Reset mengosongkan descriptors, menghapus foto, dan menyimpan barisnya sebagai jejak.

## HRIS H4 — absen

- `attendance_punches`: employee_id (FK cascade), work_date, direction (`in`/`out`), punched_at (waktu server WIB), status (`valid`/`pending`/`rejected`), reason_code, employee_note, decided_by/decided_at/decision_note (H5), snapshot shift (shift_id nullOnDelete, shift_name, shift_start, shift_end sebagai datetime), late_minutes, early_leave_minutes, lat/lng (decimal 10,7), accuracy_m, distance_m, photo_path (disk privat `hris/punches/{employee}/{Y-m}/`), face_distance, face_matched, face_source (`client`), flags JSON, source (`self`/`manual`), created_by; **UNIQUE(employee_id, work_date, direction)**, index (status, work_date), (work_date, punched_at).
