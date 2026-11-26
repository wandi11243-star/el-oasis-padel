# 25 — Plan: Absensi karyawan di hris.eloasispadel.com

Status: **rencana, belum ada kode** (26 November 2026). Bagian dari [24](24-revisi-tampilan-plan.md) fase R5.
Bagian bertanda **(usulan)** belum disetujui pengguna — lihat §8.

## 1. Permintaan pengguna

Satu halaman untuk absensi karyawan, dibuka lewat `hris.eloasispadel.com`. Subdomainnya belum ada (diperiksa 26 November 2026: DNS belum ditemukan).

Acuan alur: proyek HRIS Laksamana (layar Absen dan Riwayat). Kodenya **tidak disalin** (React + API terpisah). Pengenalan wajah **tidak** dibawa: butuh model dan layanan terpisah.

## 2. Arsitektur

Sama dengan Academy ([19](19-academy-hosting.md)): **satu** source Laravel, database, tabel `users`, dan APP_KEY. HRIS hanya host dan halaman baru.

| Bagian | Rancangan |
| --- | --- |
| Config | `config/hris.php`: `host` (`HRIS_HOST`), `url` (`HRIS_URL`) |
| Middleware | `EnsureHrisHost` meniru `EnsureAcademyHost`: route absen hanya di host HRIS; loopback diizinkan di local/testing/demo; berjalan sebelum autentikasi |
| Root host HRIS | Belum login → login; sudah login → halaman Absen |
| Sesi | Cookie bersama `.eloasispadel.com` yang sudah dipakai Team–Academy |
| Layout | Layout sendiri, mobile-first, tanpa sidebar Team |
| Deploy | `scripts/activate-team-ssh.sh`: marker `storage/app/hris-enabled` → salin aset publik ke `/home/howy8856/public_html/hris.eloasispadel.com`, dengan pemeriksaan `realpath` seperti Academy. Test deployment ditambah |
| Preview lokal | `/hris` pada server demo |

## 3. Halaman Absen (HP)

Satu layar:

- Nama karyawan, tanggal, **jam server** WIB.
- Status hari ini: Belum absen / Sudah masuk 08.02 / Selesai 17.05.
- Satu tombol besar yang berubah: **Absen Masuk** → **Absen Pulang**.
- **(usulan)** Saat ditekan: ambil lokasi (GPS) dan foto selfie dari kamera, lalu kirim. Tampilkan jarak ke klub; di luar radius ditolak dengan pesan jelas.
- Di bawahnya: riwayat bulan ini (tanggal, masuk, pulang, total jam, tanda koreksi).
- Keadaan gagal yang harus ada: izin kamera/lokasi ditolak, GPS tidak akurat, tidak ada koneksi, akun belum tertaut ke data karyawan, tombol ditekan dua kali.

Tidak ada gaji atau data karyawan lain di halaman ini.

## 4. Sisi admin (di Team, menu Karyawan)

- **Tautkan akun**: pilih akun `users` untuk karyawan, atau buat akun baru dari data karyawan (memakai Kelola User yang ada). Satu akun satu karyawan.
- Tab **Absensi**: hari ini (sudah masuk, belum, sudah pulang), rekap per bulan per karyawan, detail dengan foto, jarak, dan jam.
- **Koreksi / catat manual** (lupa absen, HP rusak): wajib alasan; nilai asli tetap tersimpan di activity log.
- Karyawan pulang tanpa absen pulang: ditandai "Belum absen pulang", **tidak** diisi otomatis.
- Pengaturan: titik lokasi klub (latitude/longitude), radius meter, wajib foto, wajib lokasi.

## 5. Data

| Perubahan | Isi |
| --- | --- |
| `employees.user_id` | FK `users`, nullable, **unik** |
| Tabel `attendances` | employee_id (RESTRICT), work_date, clock_in_at, clock_out_at nullable; untuk masuk dan pulang masing-masing: lat, lng, accuracy_m, distance_m, photo_path; source (`self`/`manual`), notes, corrected_by, corrected_at, timestamps; **UNIQUE(employee_id, work_date)** |
| `AttendanceSettings` (spatie settings) | venue_lat, venue_lng, radius_m, require_photo, require_location |

Aturan (ditulis sebagai BR di 04 dan dites):

1. Waktu selalu dari **server**; jam HP diabaikan.
2. Satu catatan per karyawan per `work_date`; lock baris sehingga dua ketukan tidak membuat dua catatan.
3. Absen pulang menutup catatan masuk yang masih terbuka bila umurnya ≤ 18 jam **(usulan)**, sehingga shift yang melewati tengah malam tetap satu catatan.
4. Jarak dan keputusan di dalam/luar radius dihitung **server**. Akurasi GPS lebih buruk dari 100 m **(usulan)** → minta ulang.
5. Karyawan nonaktif atau akun nonaktif tidak bisa absen.
6. Foto disimpan di disk **privat** (`local`), bukan `public_uploads`; hanya diunduh lewat route berizin. Dikompres di HP, server menolak > 2 MB dan memverifikasi bahwa berkas benar gambar.
7. Setiap catat dan koreksi masuk activity log, tanpa menyalin foto atau koordinat ke log.

## 6. Izin

| Permission | Default |
| --- | --- |
| `attendance.self` — absen dan lihat riwayat sendiri | Peran baru **Karyawan**, juga Manager dan Kasir |
| `attendance.view` — rekap semua karyawan + foto | Owner, Manager |
| `attendance.manage` — koreksi, catat manual, pengaturan lokasi | Owner, Manager |

Selalu cek permission (ADR-014). Pemilik data ditentukan dari `user_id` di server, bukan dari id yang dikirim HP. Peran Karyawan tidak boleh membuka halaman Team mana pun.

## 7. Batasan yang perlu diketahui pengguna

- **GPS bisa dipalsukan** (aplikasi lokasi palsu). Radius mengurangi kecurangan, tidak menghilangkannya.
- **Selfie bukan pengenalan wajah.** Sistem tidak memastikan wajahnya cocok; admin yang memeriksa foto.
- Foto dan lokasi adalah data pribadi: karyawan perlu diberi tahu, akses dibatasi, dan lama penyimpanan perlu diputuskan (belum ada penghapusan otomatis; scheduler kosong, ADR-065).
- Kamera dan lokasi di browser hanya jalan lewat **HTTPS**, jadi SSL subdomain harus sudah terbit.
- Perlu internet; tidak ada mode offline.

## 8. Pertanyaan untuk pengguna (jawab sebelum dikerjakan)

1. Cara absen: **(usulan)** HP masing-masing + lokasi + selfie. Alternatif: satu tablet di klub dengan PIN per karyawan + foto.
2. Radius dari klub? **(usulan)** 100 m.
3. Perlu tanda **terlambat**? Bila ya, jam masuk tetap per karyawan, atau berganti shift (butuh roster, fase terpisah)?
4. Berapa karyawan, dan apakah semuanya punya email untuk login? Bila tidak, perlu login nomor HP/PIN — itu perubahan cara login yang dirancang terpisah.
5. Foto absen disimpan berapa lama?

## 9. Urutan pengerjaan

| ID | Isi | Selesai jika |
| --- | --- | --- |
| H1 | Migrasi, izin, peran Karyawan, tautan akun, pengaturan lokasi | Owner bisa menautkan akun ke karyawan |
| H2 | Config + middleware host + layout + halaman Absen (preview lokal) | Absen masuk/pulang jalan di HP lewat preview |
| H3 | Rekap, detail foto, koreksi di Team | Owner melihat rekap bulanan |
| H4 | Script deploy + marker + dokumen aktivasi | Test deployment lulus, PR siap |
| H5 | Aktivasi produksi (hanya atas perintah pengguna) | `https://hris.eloasispadel.com` terbuka, diuji dengan akun yang disetujui |

## 10. Membuat subdomain

Boleh disiapkan lebih dulu karena DNS dan SSL butuh waktu. Di cPanel Rumahweb:

1. **Domains / Subdomains** → buat `hris.eloasispadel.com`.
2. Document root: `/home/howy8856/public_html/hris.eloasispadel.com`. Matikan opsi redirect ke domain utama.
3. Versi PHP sama dengan Team (ea-php84, lewat MultiPHP Manager).
4. Jalankan **AutoSSL** (SSL/TLS Status), tunggu sertifikat terbit.

Sebelum H5, subdomain hanya menampilkan folder kosong/halaman bawaan hosting — itu normal. Marker `hris-enabled`, `.env` (`HRIS_HOST`, `HRIS_URL`), dan deploy dikerjakan pada H5. Jangan membuat instalasi Laravel, database, atau APP_KEY baru.
