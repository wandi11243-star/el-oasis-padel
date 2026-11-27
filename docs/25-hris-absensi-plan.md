# 25 — Plan: Absensi karyawan di hris.eloasispadel.com

Status: **H0 lulus, H1–H6 dikerjakan** (27 November 2026). H7 (aktivasi produksi, §13) menunggu perintah pengguna. Bagian dari [24](24-revisi-tampilan-plan.md) fase R5.
Keputusan pengguna dan yang masih menunggu ada di §11.

## 1. Permintaan dan keputusan pengguna

Satu halaman absensi lewat `hris.eloasispadel.com`. Subdomain belum ada (diperiksa 26 November 2026: DNS belum ditemukan).

| Hal | Keputusan pengguna |
| --- | --- |
| Perangkat | HP masing-masing karyawan |
| Radius dari klub | **30 meter** |
| Terlambat | Perlu ditandai; jam masuk **berganti shift** |
| Karyawan | Belum ada saat ini, segera ada |
| Wajah | Foto absen **harus bisa deteksi wajah**, mengikuti logika HRIS Laksamana |

## 2. Logika HRIS Laksamana yang diperiksa

Sumber (hanya dibaca): `HRIS Laksamana/packages/wajah`, `apps/web/src/lib/{wajah,sidik,daftar,lokasi}`, `halaman/DaftarWajah.tsx`, `apps/wajah/README.md`; `laksamana-api/app/Modules/Hris/Services/{FaceMatcher,PunchRules,HrisAttendanceService,HrisSettingsService}.php` dan ADR-0011.

- Ini **pengenalan wajah** (mencocokkan orangnya), bukan hanya mendeteksi ada wajah: YuNet mencari wajah + 5 titik, SFace int8 membuat sidik 128 angka (`sface-2021dec-int8`).
- Syarat foto: **tepat satu wajah**.
- Pencocokan di **server** (PHP): jarak kosinus terkecil terhadap sidik terdaftar, ambang bawaan 0,637.
- Pembuatan sidik: dulu di HP (ADR-0010), sekarang di **layanan Node di VPS** yang menandatangani bukti HMAC berlaku 120 detik, terikat hash foto (ADR-0011), supaya sidik palsu tidak bisa dikirim langsung ke API.
- **Tidak ada liveness** (tercatat eksplisit di `pipeline.ts`). Pemeriksaan arah kepala hanya dipakai saat **pendaftaran**.
- Absen di luar ketentuan **tidak ditolak**: dicatat berstatus menunggu, wajib alasan, lalu diputuskan HR.

### Yang dibawa ke El Oasis

| Bagian | Cara |
| --- | --- |
| Pipeline wajah TypeScript (`yunet`, `sface`, `pipeline`, `arah`, `matematika`, `piksel` tanpa decode JPEG) | Disalin ke `resources/js/lib/face/` beserta testnya. Murni TypeScript, tidak bergantung React |
| Kamera (hanya kamera langsung, pemanasan 2 detik, JPEG 720 px kualitas 0,7 tanpa EXIF) | Ditulis ulang sebagai komponen Vue |
| GPS (`watchPosition` maks 15 detik, ambil akurasi terbaik, berhenti di ≤ 20 m, kedaluwarsa 60 detik) | Disalin ke `resources/js/lib/location.ts` |
| `FaceMatcher`, aturan shift/radius/telat dari `PunchRules` | Ditulis sebagai `app/Services/Attendance/` dengan test Pest |
| Roster, blok shift, Pekerja Harian, lembur, DW | **Tidak** dibawa (blok shift bisa menyusul bila diminta) |

Repo `laksamana-api` sudah milik pengguna (`wandi11243-star/laksamana-api`, diperiksa 26 November 2026; remote lokal lama masih menunjuk `dwipapap`, GitHub mengalihkannya). Logikanya boleh dipakai ulang.

## 3. Tempat sidik wajah dihitung

Shared hosting El Oasis menjalankan PHP; belum ada tempat untuk layanan Node seperti HRIS Laksamana.

| Opsi | Cara kerja | Kelebihan | Kekurangan |
| --- | --- | --- | --- |
| **A (dipilih pengguna)** | HP menghitung sidik (`onnxruntime-web`), server PHP mencocokkan | Tanpa biaya server; data wajah tidak keluar dari sistem El Oasis | HP mengunduh ±24 MB sekali; karyawan yang paham teknis bisa mengirim sidik tersimpan tanpa kamera (alasan ADR-0011) |
| B | VPS sendiri menjalankan salinan `apps/wajah` + bukti bertanda tangan | Setara HRIS Laksamana; HP ringan | Biaya VPS bulanan dan satu layanan lagi untuk dirawat |
| C | Menumpang layanan wajah Laksamana | Sudah ada | **Tidak disarankan**: foto wajah karyawan El Oasis melewati server usaha lain, dan secret harus dibagi |

Rancangan A harus siap naik ke B **tanpa migrasi ulang**: server menerima `face_proof` opsional, menyimpan `face_source` (`client`/`server`), dan model id yang sama.

Pengaman pada opsi A: foto selalu disimpan untuk diperiksa admin, sidik terdaftar tidak pernah dikirim ke HP, dan pembatasan frekuensi percobaan. Ini mengurangi, **tidak menghilangkan**, kemungkinan kecurangan.

### Supaya opsi A hemat

| Hal | Cara |
| --- | --- |
| Unduhan HP ±24 MB | Hanya sekali per HP: model dan WASM disimpan di cache browser (Cache API, nama file berversi). Unduhan ulang hanya bila model diganti. Hanya dimuat di halaman HRIS; Team dan website tidak terkena |
| Deploy | Model dan WASM **tidak** ikut tiap rilis: dikecualikan dari `ReleaseBuilder` dan disalin sekali ke `public/hris-assets/` di hosting oleh skrip aktivasi bila sha256 berbeda. Rilis biasa tetap kecil |
| Ruang foto | Foto absen hanya **potongan wajah** 320 px JPEG kualitas 0,7 (±15–25 KB), bukan foto penuh. Foto pendaftaran tetap 720 px. Perkiraan: 10 karyawan × 2 absen × 30 hari ≈ 600 foto/bulan ≈ 15 MB/bulan |
| Server | Pencocokan hanya 128 angka per absen (ringan untuk PHP). Tidak ada layanan atau biaya tambahan |

### Dependency dan berkas baru (disetujui pengguna)

- `onnxruntime-web` (versi dipatok; HRIS memakai 1.30.0).
- Model `face_detection_yunet_2026may.onnx` (±0,2 MB, MIT) dan `face_recognition_sface_2021dec_int8.onnx` (±9,9 MB, Apache-2.0), dari opencv_zoo, dengan pemeriksaan sha256. Varian `int8bq` tidak bisa jalan di ONNX Runtime.
- WASM disajikan sendiri (tanpa CDN). Periksa di hosting: MIME `.wasm`, cache panjang, dan `ReleaseBuilder` ikut menyalinnya. Model hanya diunduh di halaman HRIS, bukan di Team.

## 4. Arsitektur

Sama dengan Academy ([19](19-academy-hosting.md)): **satu** source Laravel, database, `users`, dan APP_KEY.

| Bagian | Rancangan |
| --- | --- |
| Config | `config/hris.php`: `host` (`HRIS_HOST`), `url` (`HRIS_URL`) |
| Middleware | `EnsureHrisHost` meniru `EnsureAcademyHost`; loopback diizinkan di local/testing/demo; berjalan sebelum autentikasi |
| Root host HRIS | Belum login → login; sudah login → Absen |
| Sesi | Cookie bersama `.eloasispadel.com` |
| Layout | Mobile-first, tanpa sidebar Team |
| Deploy | Marker `storage/app/hris-enabled` di `scripts/activate-team-ssh.sh` → salin aset publik ke `/home/howy8856/public_html/hris.eloasispadel.com` dengan pemeriksaan `realpath`; test deployment ditambah |
| Preview lokal | `/hris` pada server demo. Kamera dan lokasi jalan di `localhost`; uji dari HP memerlukan HTTPS |

## 5. Alur karyawan

### 5.1 Daftar wajah (sekali, saat pertama masuk)

1. Persetujuan penyimpanan data wajah (wajib dicentang, waktunya disimpan).
2. Tiga foto dari kamera langsung: **lurus**, **toleh kiri**, **toleh kanan**; arah yang salah diminta ulang.
3. Server menolak bila ketiga sidik tidak saling cocok, atau cocok dengan karyawan lain (dicatat untuk admin).
4. Daftar ulang hanya setelah admin mereset.

Tanpa wajah terdaftar, tombol absen terkunci.

### 5.2 Absen

1. Layar menampilkan jam server, shift hari ini, dan status.
2. Ambil lokasi; tampilkan jarak dan akurasi.
3. Kamera depan: **tepat satu wajah**.
4. Kirim. Hasilnya **Tercatat** atau **Menunggu persetujuan**.
5. Riwayat bulan ini: jam masuk/pulang, menit terlambat, status.

Keadaan gagal yang wajib ditangani: izin kamera/lokasi ditolak, tidak ada wajah, lebih dari satu wajah, model gagal diunduh (dengan tombol coba lagi), GPS tidak didapat, tanpa koneksi, akun belum tertaut, tombol ditekan dua kali.

## 6. Shift dan terlambat

- **Master shift** (diatur admin): nama, jam mulai, jam selesai, warna, aktif. Shift yang selesai ≤ jam mulai dianggap melewati tengah malam. Nama dan jam shift diisi admin; tidak ada data contoh di produksi.
- **Jadwal shift**: grid mingguan karyawan × tanggal di Team; isi per sel (shift atau libur), salin minggu sebelumnya.
- Shift disalin (snapshot) ke catatan saat absen masuk. Mengubah jadwal sesudahnya tidak mengubah catatan lama maupun tujuan jam pulang hari itu.

| Pengaturan | Bawaan (mengikuti HRIS) | Arti |
| --- | --- | --- |
| `early_window_minutes` | 180 | Absen masuk sah mulai 180 menit sebelum shift sampai shift selesai |
| `late_tolerance_minutes` | 5 | Terlambat = menit datang − (jam mulai + toleransi), minimal 0 |
| `late_clock_out_minutes` | 180 | Pulang lewat dari jam selesai + 180 menit → menunggu persetujuan |
| `radius_m` | **30** (keputusan pengguna) | Dibatasi 30–2000 |
| `max_accuracy_m` | 100 | Akurasi GPS di atas ini dianggap di luar area |

- Terlambat di dalam jam shift tetap **sah**, hanya dicap menit terlambat.
- Pulang sebelum jam selesai dicap **pulang awal** beserta kekurangan menitnya.
- Absen pulang dipasangkan dengan absen masuk ≤ 18 jam sebelumnya, sehingga shift malam tetap satu hari kerja.
- Lupa absen pulang: ditandai, **tidak** diisi otomatis dan tidak mengunci absen berikutnya. (HRIS Laksamana mengunci absen masuk berikutnya; El Oasis belum punya pengajuan koreksi dari HP.)

### Radius 30 meter

30 m adalah batas **terkecil** yang diizinkan HRIS Laksamana (bawaannya 120 m), dengan catatan di kodenya bahwa GPS HP di dalam ruangan jarang lebih akurat dari itu. Karyawan yang benar-benar berada di klub bisa terbaca di luar radius. Karena absen di luar radius tidak ditolak, akibatnya hanya antrean persetujuan. Saat uji lapangan, ukur jarak dan akurasi dari beberapa titik (pos, tiap lapangan, area ganti), tentukan titik pusat klub di tengah area, lalu sesuaikan radius bila antreannya terlalu banyak.

## 7. Status absen

Absen selalu dicatat. Bila ada pelanggaran, status **Menunggu**, karyawan wajib menulis alasan, dan admin memutuskan **Setujui / Tolak**. Satu alasan sistem, menurut urutan prioritas:

| Urutan | Kode | Arti |
| --- | --- | --- |
| 1 | `outside_area` | Di luar radius atau akurasi buruk |
| 2 | `no_clock_in` | Pulang tanpa masuk ≤ 18 jam |
| 3 | `no_shift` | Tidak ada jadwal hari itu |
| 4 | `day_off` | Jadwalnya libur |
| 5 | `outside_shift` | Di luar jendela jam shift |

Bila lokasi klub belum diatur, pemeriksaan radius dilewati (agar hari pertama tidak antre semua) dan Team menampilkan peringatan.

**Penanda curiga** hanya terlihat admin dan tidak mengubah status: koordinat sama persis dengan absen sebelumnya, tepat di titik pusat, akurasi janggal (≤ 1 atau kelipatan 100), atau koordinat kembar antar karyawan dalam ±5 menit.

Wajah terdaftar yang tidak cocok ditolak langsung. Server tidak menyimpan foto atau catatan absen dari percobaan itu.

## 8. Data dan izin

| Perubahan | Isi |
| --- | --- |
| `employees.user_id` | FK `users`, nullable, **unik** |
| `shifts` | name, start_time, end_time, color, is_active |
| `shift_assignments` | employee_id, date, shift_id nullable, is_day_off; **UNIQUE(employee_id, date)** |
| `employee_faces` | employee_id, model, descriptors (cast **terenkripsi**, 1–3), photo_path (disk privat), consent_at, status (`active`/`reset`), created_by |
| `attendance_punches` | employee_id, work_date, direction (`in`/`out`), punched_at, status (`valid`/`pending`/`rejected`), reason_code, employee_note, decided_by, decided_at, decision_note, snapshot shift (shift_id, name, start, end), late_minutes, early_leave_minutes, lat, lng, accuracy_m, distance_m, photo_path, face_score, face_matched, face_source, flags JSON, source (`self`/`manual`); **UNIQUE(employee_id, work_date, direction)** |
| `AttendanceSettings` | venue_lat, venue_lng, nilai pada tabel §6, face_threshold (0,637) |

| Permission | Default |
| --- | --- |
| `attendance.self` — daftar wajah, absen, riwayat sendiri | Peran baru **Karyawan**, juga Manager dan Kasir |
| `attendance.view` — rekap dan foto | Owner, Manager |
| `attendance.manage` — persetujuan, koreksi, shift, jadwal, reset wajah, pengaturan | Owner, Manager |

Selalu cek permission (ADR-014). Karyawan ditentukan dari `user_id` sesi, tidak dari id kiriman HP. Peran Karyawan tidak bisa membuka halaman Team.

Aturan yang wajib dites: waktu selalu dari server (WIB); jarak, pencocokan, telat, dan status dihitung server; lock baris untuk ketukan ganda; absen masuk kedua tidak menimpa yang pertama; karyawan/akun nonaktif ditolak; foto diverifikasi sebagai gambar ≤ 2 MB di disk privat dan hanya keluar lewat route berizin; sidik wajah **tidak pernah** masuk payload daftar, log, atau activity log; percobaan cek wajah dibatasi (10 per 5 menit); koreksi menyimpan jejak nilai lama.

## 9. Sisi admin (Team → Karyawan)

- Tautkan atau buat akun (login **email**, alur Kelola User yang ada).
- Tab **Absensi hari ini**: sudah masuk, terlambat, belum, pulang.
- Tab **Persetujuan**: antrean berisi foto absen di samping foto pendaftaran, jarak, skor, alasan, penanda curiga.
- Tab **Jadwal shift** dan **Master shift**.
- Tab **Rekap bulanan**: hadir, terlambat (kali dan menit), pulang awal, lupa pulang, menunggu.
- Catat manual / koreksi (wajib alasan), reset wajah, pengaturan lokasi dan aturan.

## 10. Urutan pengerjaan

| ID | Isi | Selesai jika |
| --- | --- | --- |
| H0 | **Uji kelayakan**: halaman uji lokal yang memuat model, mendeteksi wajah, dan menampilkan skor + waktu proses | Jalan di minimal satu Android dan satu iPhone asli. Bila terlalu lambat atau gagal, bahas opsi B sebelum lanjut |
| H1 | Migrasi, izin, peran Karyawan, tautan akun, pengaturan | Owner bisa menautkan akun |
| H2 | Master shift + jadwal mingguan | Shift malam tersimpan benar |
| H3 | Host HRIS + layout + daftar wajah | Wajah orang lain ditolak pada test |
| H4 | Halaman Absen + aturan status | Semua baris §7 punya test |
| H5 | Persetujuan, rekap, koreksi di Team | Owner memutuskan antrean |
| H6 | Deploy script, `ReleaseBuilder`, dokumen aktivasi | Test deployment lulus |
| H7 | Aktivasi produksi + uji radius di lokasi (hanya atas perintah pengguna) | `https://hris.eloasispadel.com` diuji dengan akun yang disetujui |

Karena belum ada karyawan, H0–H6 diuji dengan karyawan demo di database lokal. Seeder demo tidak dijalankan di produksi. Jangan menaruh foto wajah orang asli di repository.

H0 diuji lewat `https://hris.eloasispadel.com` (keputusan 7). Urutannya:

1. Pengguna membuat subdomain dan menunggu SSL terbit (§12).
2. Halaman uji H0 berupa satu halaman statis (`h0-test.html` + model + `onnxruntime-web`), tanpa Laravel, database, akun, atau penyimpanan foto. Semua hitungan berjalan di HP; tidak ada data yang dikirim ke server.
3. Halaman diunggah ke document root subdomain hanya atas perintah pengguna, diuji di satu Android dan satu iPhone asli, lalu langsung dihapus setelah uji. Hasilnya (skor, waktu muat model, waktu proses per HP) dicatat di plan ini.
4. Deploy otomatis tidak menyentuh subdomain ini sebelum H7.

### Hasil H0 (27 November 2026, halaman `h0-2026-11-27`, ort 1.30.0, `sface-2021dec-int8`)

Diunggah ke `public_html/hris.eloasispadel.com` (salinan `.htaccess` asli: `.htaccess.before-h0`). Uji lokal dengan foto fixture HRIS: orang sama 0,205, orang beda 0,739.

| Perangkat | Muat model | Deteksi | Sidik | Orang sama (jarak) | Orang lain (jarak) |
| --- | --- | --- | --- | --- | --- |
| iPhone, iOS 18.7, Safari, 4 CPU | 1,1 s (unduhan dari cache) | 16–31 ms | 77–84 ms | 0,033 (daftar lurus); 0,29–0,34 (daftar toleh kanan, uji lurus) | 0,912 → ditolak |
| Android 10, Chrome 144, RAM 2 GB, 8 CPU (HP kelas bawah) | 10,8 s (unduhan pertama) | ±100 ms (pertama 241 ms) | ±1,3 s | 0,29–0,35 | 0,936 → ditolak |

**H0 lulus.** Kedua HP memisahkan wajah sama (≤ 0,35) dan wajah lain (≥ 0,91) jauh dari ambang 0,637. Daftar dari pose toleh tetap cocok dengan uji lurus, mendukung pendaftaran 3 pose (§5.1).

Bawaan untuk H3/H4:
- HP kelas bawah butuh ±1,4 s per foto dan ±11 s untuk unduhan model pertama. Tampilkan indikator proses, kunci tombol selama memproses, dan cache model (Cache API) agar unduhan hanya sekali.
- Android memblokir izin kamera bila ada aplikasi lain yang tampil mengambang ("Situs ini tidak dapat meminta izin Anda"). Halaman absen menampilkan petunjuk menutup balon/overlay aplikasi lain saat izin kamera gagal.

Halaman uji dihapus dari hosting setelah uji; `.htaccess` dikembalikan dari `.htaccess.before-h0`.

## 11. Keputusan pengguna

| # | Hal | Keputusan |
| --- | --- | --- |
| 1 | Tempat hitung sidik | **Opsi A**, dengan langkah hemat §3 |
| 2 | `onnxruntime-web` + model | **Disetujui**; ditambahkan sekali, berubah hanya bila model diganti |
| 3 | Absen di luar ketentuan | **Masuk antrean persetujuan** |
| 4 | Toleh acak saat absen | **Tidak dipasang.** HRIS Laksamana hanya memeriksa arah kepala saat daftar wajah, tidak saat absen; El Oasis mengikuti |
| 5 | Lama simpan foto absen | **6 bulan.** Foto pendaftaran disimpan selama karyawan aktif, dihapus saat akun dinonaktifkan. Catatan jam/lokasi/status tetap disimpan (dasar gaji) |
| 6 | Pakai ulang logika `laksamana-api` | **Boleh**, repo milik pengguna |
| 7 | Akses HTTPS untuk uji H0 | **Subdomain `hris.eloasispadel.com` di hosting**; dibuat pengguna lewat cPanel (§12) sebelum H0 |

Penghapusan foto lama: scheduler kosong (ADR-065), jadi dibuat tombol admin **"Hapus foto absen lebih lama dari N bulan"** dengan pratinjau jumlah dan konfirmasi, dicatat di activity log. Cron hosting bisa menyusul bila pengguna mengaktifkannya.

Foto, sidik wajah, dan lokasi adalah data pribadi (sidik wajah termasuk data biometrik): karyawan harus diberi tahu dan menyetujui, akses dibatasi.

## 12. Membuat subdomain

Boleh disiapkan lebih dulu karena DNS dan SSL butuh waktu. Di cPanel Rumahweb:

1. **Domains / Subdomains** → buat `hris.eloasispadel.com`.
2. Document root: `/home/howy8856/public_html/hris.eloasispadel.com`, tanpa redirect.
3. Versi PHP sama dengan Team (ea-php84, MultiPHP Manager).
4. Jalankan **AutoSSL**, tunggu sertifikat terbit. Kamera dan lokasi hanya jalan lewat HTTPS.

Sebelum H7 subdomain hanya menampilkan folder kosong/halaman bawaan hosting. Marker `hris-enabled`, `.env` (`HRIS_HOST`, `HRIS_URL`), dan deploy dikerjakan pada H7. Jangan membuat instalasi Laravel, database, atau APP_KEY baru.

## 13. Aktivasi produksi (H6 disiapkan, H7 dijalankan atas perintah pengguna)

Selama marker `storage/app/hris-enabled` belum ada, deploy tidak menyentuh `public_html/hris.eloasispadel.com` (placeholder tetap tampil). Langkah H7, berurutan:

1. Merge PR H1–H6 ke `main` lalu jalankan workflow deploy seperti biasa (migrasi tabel absensi dan seeder izin `staff`/`attendance.*` ikut berjalan; belum ada data karyawan yang berubah).
2. Lokal: `npm run hris:assets` lalu `bash scripts/install-hris-assets-ssh.sh`. Hasil yang diharapkan: "Aset HRIS terpasang dan sha256 cocok."
3. `.env` produksi (salin dulu ke `storage/app/hris-env-before-<timestamp>`, izin 0600): `HRIS_HOST=hris.eloasispadel.com`, `HRIS_URL=https://hris.eloasispadel.com`. APP_KEY dan database tidak diubah. `SESSION_DOMAIN` dibiarkan; sesi per host.
4. `touch storage/app/hris-enabled`, lalu jalankan deploy sekali lagi. Aktivasi gagal sebelum maintenance bila salah satu dari empat aset hilang.
5. Uji: `https://hris.eloasispadel.com/login` 200; akun Owner diarahkan ke Team; `/hris-assets/models/*.onnx` 200; atur lokasi klub di Team → Absensi → Pengaturan; buat satu akun karyawan uji, daftar wajah dan absen di lokasi (radius 30 m) dengan Android dan iPhone.

**Rollback:** hapus marker `hris-enabled`, kembalikan `index.html` dan `.htaccess` dari `storage/app/hris-original-*` ke document root HRIS, dan hapus file Laravel yang tersalin di sana. Data absensi di database tetap ada dan Team tidak terpengaruh.
