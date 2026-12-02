# 02 — Peran & Izin

Implementasi: `spatie/laravel-permission`. Peran & permission di-seed oleh `RolesAndPermissionsSeeder`. Pengecekan di server memakai Policy + middleware `can:`; daftar permission user dikirim ke frontend lewat shared prop `auth.permissions`.

## Peran

| Role (slug) | Nama UI  | Untuk                                   | Ringkasan                                                                                |
| ----------- | -------- | --------------------------------------- | ---------------------------------------------------------------------------------------- |
| `owner`     | Owner    | Pemilik                                 | Semua akses, termasuk kelola user & investasi                                            |
| `manager`   | Manager  | Club manager (= "Management" prototype) | Semua operasional & keuangan; tidak kelola user/investasi                                |
| `cashier`   | Kasir    | Admin / front desk                      | Reservasi, pelanggan, member, input pendapatan F&B/Pro Shop. Tidak lihat profit/BEP/gaji |
| `investor`  | Investor | Pemegang saham (= "Investor" prototype) | Read-only dashboard & laporan                                                            |
| `coach`     | Coach    | Pelatih                                 | Jadwal sesi miliknya, tandai selesai, rekap fee sendiri                                  |

Satu user boleh punya satu role (sederhana). User `is_active = false` tidak bisa login.

Jadwal Lapangan: seluruh kombinasi Hari/Minggu/Bulan dan Lapangan/Tabel memakai `reservation.view` pada route yang sama. Tidak ada izin baru berdasarkan tampilan. Akun dengan izin lihat saja tetap tidak menerima kemampuan create/update/cancel/delete; validasi server mutasi tetap berlaku (BR-18).

## Peran dinamis (ADR-014)

- Peran di atas, ditambah Murid Academy (F6-09), adalah **peran sistem** (`is_system = true`): tidak bisa dihapus atau diganti slug. Permission peran sistem selain `owner` **boleh** diubah Owner (default dari matriks di bawah; ada tombol "Kembalikan ke default").
- Owner bisa **membuat peran baru** (mis. Akuntan, Supervisor, Marketing) di halaman _Peran & Izin_: isi nama + deskripsi, centang permission per modul. Bisa juga "Duplikat dari peran …" sebagai titik awal.
- Peran `owner` selalu punya semua akses dan tidak bisa diedit.
- Peran non-sistem yang masih dipakai user tidak bisa dihapus (pindahkan user dulu).
- **Aturan kode:** cek akses **selalu dengan permission**, tidak pernah `hasRole('cashier')` dsb. Pengecualian: `owner` di `Gate::before`. Scope data coach ditentukan oleh `coaches.user_id` + permission `coach-session.view-own`, bukan nama peran. Dengan begitu peran baru langsung berfungsi tanpa ubah kode.
- Menambah **permission baru** (karena ada fitur baru) = perubahan kode: tambahkan di `PermissionSeeder` + tabel di dokumen ini.

## Daftar permission

| Permission                                                                                                     | Arti                                                                                  |
| -------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- |
| `dashboard.view`                                                                                               | Lihat dashboard (KPI operasional: booking, okupansi, sesi coach, member)              |
| `dashboard.view-financials`                                                                                    | Lihat omset, pengeluaran, profit, grafik keuangan (BEP/ROI pindah ke `investment.view`)                            |
| `investment.view` / `investment.view-reports` | Halaman Investasi: BEP & ROI / laporan keuangan, pendapatan, pengeluaran, rincian transaksi |
| `reservation.view` / `reservation.create` / `reservation.update` / `reservation.cancel` / `reservation.delete` | Reservasi                                                                             |
| `customer.view` / `customer.manage`                                                                            | Pelanggan                                                                             |
| `coach.view` / `coach.manage`                                                                                  | Profil coach                                                                          |
| `coach-session.view-all` / `coach-session.view-own` / `coach-session.manage` / `coach-session.complete-own`    | Sesi coach                                                                            |
| `event.view` / `event.manage` / `event.post-finance`                                                           | Event                                                                                 |
| `partnership.view` / `partnership.manage` / `partnership.post-finance`                                         | Promo & partner                                                                       |
| `competitor.view` / `competitor.manage`                                                                       | Kompetitor padel (BR-127)                                                             |
| `member.view` / `member.manage` / `member.renew`                                                               | Member                                                                                |
| `income.view` / `income.create-basic` / `income.manage`                                                        | Pendapatan (create-basic = hanya kategori F&B / Kiosk & Pro Shop)                     |
| `expense.view` / `expense.manage`                                                                              | Pengeluaran                                                                           |
| `employee.view` / `employee.manage` / `payroll.run`                                                            | Karyawan & gaji                                                                       |
| `report.view` / `report.export`                                                                                | Laporan & unduh Excel/PDF                                                             |
| `settings.operational`                                                                                         | Lapangan, slot tarif, jam operasional, harga raket, iuran default, kategori transaksi |
| `settings.investment`                                                                                          | Investasi awal, tanggal mulai operasi, target omset/profit                            |
| `user.manage`                                                                                                  | Kelola akun user (buat, ubah, nonaktifkan, tetapkan peran)                            |
| `role.manage`                                                                                                  | Buat/ubah/hapus peran & atur permission-nya                                           |
| `settings.revenue-recognition`                                                                                 | Ganti mode pengakuan omset (BR-31a)                                                   |
| `activity-log.view`                                                                                            | Lihat log aktivitas                                                                   |

## Matriks peran × permission

| Permission                            | owner | manager | cashier | investor | coach |
| ------------------------------------- | :---: | :-----: | :-----: | :------: | :---: |
| dashboard.view                        |  ✅   |   ✅    |   ✅    |    ✅    |   —   |
| dashboard.view-financials             |  ✅   |   ✅    |    —    |    ✅    |   —   |
| investment.view / view-reports        |  ✅   |   ✅    |    —    |    ✅    |   —   |
| reservation.view/create/update/cancel |  ✅   |   ✅    |   ✅    |    —     |   —   |
| reservation.delete                    |  ✅   |   ✅    |    —    |    —     |   —   |
| customer.view/manage                  |  ✅   |   ✅    |   ✅    |    —     |   —   |
| coach.view                            |  ✅   |   ✅    |   ✅    |    —     |   —   |
| coach.manage                          |  ✅   |   ✅    |    —    |    —     |   —   |
| coach-session.view-all / manage       |  ✅   |   ✅    |   ✅    |    —     |   —   |
| coach-session.view-own / complete-own |   —   |    —    |    —    |    —     |  ✅   |
| event.view                            |  ✅   |   ✅    |   ✅    |    ✅    |   —   |
| event.manage / post-finance           |  ✅   |   ✅    |    —    |    —     |   —   |
| partnership.view                      |  ✅   |   ✅    |    —    |    ✅    |   —   |
| partnership.manage / post-finance     |  ✅   |   ✅    |    —    |    —     |   —   |
| competitor.view / manage              |  ✅   |   ✅    |    —    |    —     |   —   |
| member.view / manage / renew          |  ✅   |   ✅    |   ✅    |    —     |   —   |
| income.view                           |  ✅   |   ✅    |    —    |    ✅    |   —   |
| income.create-basic                   |  ✅   |   ✅    |   ✅    |    —     |   —   |
| income.manage                         |  ✅   |   ✅    |    —    |    —     |   —   |
| expense.view                          |  ✅   |   ✅    |    —    |    ✅    |   —   |
| expense.manage                        |  ✅   |   ✅    |    —    |    —     |   —   |
| employee.view / manage / payroll.run  |  ✅   |   ✅    |    —    |    —     |   —   |
| report.view / export                  |  ✅   |   ✅    |    —    |    ✅    |   —   |
| settings.operational                  |  ✅   |   ✅    |    —    |    —     |   —   |
| settings.investment                   |  ✅   |    —    |    —    |    —     |   —   |
| user.manage                           |  ✅   |    —    |    —    |    —     |   —   |
| role.manage                           |  ✅   |    —    |    —    |    —     |   —   |
| settings.revenue-recognition          |  ✅   |    —    |    —    |    —     |   —   |
| activity-log.view                     |  ✅   |   ✅    |    —    |    —     |   —   |

> Owner diberi `Gate::before` → selalu true.

## Aturan tambahan

- Kasir **membatalkan**, bukan menghapus reservasi. Hapus permanen hanya owner/manager.
- Transaksi otomatis (punya `source`) tidak bisa diedit/dihapus dari menu Keuangan — hanya dari modul sumbernya.
- Coach hanya melihat `coach_sessions` dengan `coach_id` = coach yang terhubung ke user-nya (`coaches.user_id`).
- Investor tidak punya permission tulis **operasional**; test wajib memastikan endpoint mutasi operasional mengembalikan 403 untuk investor. Tindakan akun sendiri (profil/password/logout serta status baca notifikasi pribadi) mengikuti scope akun dan tetap boleh. Ini memperjelas batas read-only, bukan memberikan izin menulis operasi klub.
- Pengingat member membutuhkan member.view + member.renew; booking membutuhkan reservation.view + reservation.update, hanya akun aktif (BR-95). Tidak ada permission baru untuk membaca/menandai inbox sendiri; server membatasi notifiable_id/type dan memeriksa ulang izin sumber. Owner juga tidak boleh menandai inbox akun lain.
- Ekspor: `report.export` mencakup tujuh sheet dasar. Sheet Member/Karyawan masing-masing membutuhkan `member.view`/`employee.view`; investor default tujuh sheet. File hanya dapat diunduh pembuat, dengan pemeriksaan ulang izin saat job dan unduh (BR-90).

Follow-up WhatsApp manual pada Jadwal (BR-19): route tetap reservation.view, server hanya mengirim tautan draf kepada pemilik reservation.update. Tidak memeriksa nama peran, tidak ada permission baru. Akun lihat-saja tidak mendapat payload tautan. Tidak mengirim pesan dari aplikasi atau menjanjikan nomor terdaftar di WhatsApp.

F6-05/BR-17: create/update coaching pada booking membutuhkan coach-session.manage bersama izin reservation.create/update pada route. Action juga memeriksa izin itu saat menambah/menghapus/mengubah coaching; bukan nama peran. Actor tanpa izin coaching tidak menerima daftar pilihan coach, tetapi dapat membaca rincian harga coaching booking yang sudah boleh dilihatnya. Quote Sesi Coach baru memakai coach-session.manage. Pembatalan booking yang sah tetap membatalkan coaching tambahannya sebagai aturan konsistensi, tanpa memerlukan izin terpisah dari actor pembatalan.

## Tambahan Inventaris dan Academy (F6-08/F6-09)

Peran sistem keenam: student, label Murid Academy. Default hanya academy.access dan academy.portal; tidak memberi akses operasional Team. Owner tetap semua izin. Manager mendapat izin Academy/inventaris selain portal personal; Kasir bisa melihat Academy/mencatat pembayaran dan melihat/mencatat inventaris; Coach mengajar kelas sendiri. Semua peran sistem mendapat academy.access; peran custom tetap diatur Owner melalui izin.

Katalog baru: inventory.view, inventory.manage, inventory.move, academy.access, academy.view, academy.manage, academy.teach, academy.finance, academy.portal. Matriks lengkap dan scope server ada di [18-inventory-academy.md](18-inventory-academy.md#izin). Halaman calon murid adalah pengecualian publik yang tidak membuat akun. Tidak mengecek nama peran di Action/Controller.


## M17 — Komunitas

Owner, Manager, dan Kasir mendapat izin community.view, community.manage, community.contact, community.play, dan community.analytics. Izin community.delete hanya untuk Owner dan Manager. Izin main dan analisa disiapkan untuk tahap berikutnya. Nomor WhatsApp pengurus membutuhkan community.manage atau community.contact.

## Absensi HRIS (H1, 27 November 2026)

Grup izin baru **Absensi**: `attendance.self` (daftar wajah, absen, riwayat sendiri), `attendance.view` (rekap dan foto), `attendance.manage` (akun karyawan, persetujuan, shift, pengaturan). Peran sistem ketujuh **Karyawan** (slug `staff`) hanya mendapat `attendance.self` dan tidak bisa membuka halaman Team. Bawaan: Owner semua, Manager semua (termasuk `attendance.self`), Kasir `attendance.self`; Investor, Coach, Murid tanpa izin absensi. Peran custom diatur Owner.

`attendance.manage` boleh membuat akun baru **hanya** berperan Karyawan (bukan peran lain) dan menautkan akun yang sudah ada tanpa mengubah perannya. Membuat akun berperan lain tetap lewat Kelola User (`user.manage`). Rincian: [25](25-hris-absensi-plan.md) §8, BR-120.

## Akses per akun (BR-130)

Peran tetap satu per akun dan menjadi **titik awal**. Di Kelola User, `user.manage` bisa mencentang atau menghapus centang izin per akun: izin di luar peran disimpan sebagai *direct permission* spatie (tambahan), izin peran yang tidak dicentang disimpan di kolom `users.denied_permissions` (dicabut). Izin efektif = izin peran + tambahan − dicabut. `User::hasPermissionTo` dan `Gate::before` menolak izin yang dicabut, dan `permissionNames()` (menu, prop `auth.permissions`) ikut menguranginya. Owner selalu semua; tidak bisa mengubah modul akun sendiri. Mengganti peran tanpa daftar modul (misalnya dari halaman Karyawan) menghapus penyesuaian dan kembali ke bawaan peran baru. Contoh: akun berperan Karyawan bisa diberi modul Karyawan dan Absensi agar Admin/HRD membuka Team sekaligus tetap absen di HRIS.

## Username dan password sementara (BR-131)

Login memakai satu kolom **Username atau email** (`fortify.username = login`). Username wajib, unik, huruf kecil `a-z 0-9 . _ -`, 3–50 karakter; email opsional. Akun lama diberi username dari bagian depan emailnya saat migrasi. Password yang ditetapkan admin untuk akun orang lain (akun baru, ubah password, atau reset ke password default) bersifat sementara: `must_change_password` aktif dan middleware `EnsurePasswordChanged` mengarahkan semua halaman ke `/password/change` sampai pemilik akun membuat password baru.
