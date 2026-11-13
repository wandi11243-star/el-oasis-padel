# 20 — Website utama Laravel dan Academy publik

## Permintaan dan acuan

Website eloasispadel.com diperiksa melalui SSH: index.html berisi HTML/CSS/JavaScript biasa, dengan foto/logo/merchandise di folder assets. Tidak ada aplikasi Laravel atau CMS pada document root tersebut. Pengguna meminta dibuat ulang dengan Laravel full stack, halaman promosi/pengajuan Academy digabung ke website utama, lalu website lama diganti setelah versi baru siap. Pilihan visual eksplisit: pertahankan desain lama semirip mungkin.

## Implementasi

- Tetap satu source Laravel 13 + Inertia 3 + Vue 3/TypeScript + Tailwind 4 dengan Team/Academy, bukan instalasi atau database baru.
- website/Home.vue merekonstruksi markup asli sebagai template Vue, mempertahankan desain, isi, warna, font, foto dan semua bagian lama. Menu mobile, scroll dan animasi ditangani lifecycle Vue. Tujuh belas aset asli disalin ke public/website/assets.
- Bagian Academy memakai AcademyPublicContent.vue bersama halaman publik Academy lama. Katalog berasal dari database yang sama; hanya program/paket aktif dan paket umum ditampilkan. Pengajuan ke Action lama membuat permohonan pending, bukan akun, enrollment atau transaksi. Paket milik program nonaktif ditolak server.
- /website-preview adalah preview lokal dengan noindex; canonical mengarah ke website utama. PUBLIC_WEBSITE_ENABLED=false secara default sehingga perilaku host produksi belum berubah.
- Setelah aktivasi: root eloasispadel.com/www menampilkan website publik, termasuk untuk pengguna yang sudah login. Halaman Academy lama /academy/start menuju website utama /#academy. Root subdomain Academy menuju login bagi pengunjung, portal bagi akun berizin. Sesi bersama tetap berlaku.
- Kontak/alamat/merchandise/jenis kegiatan mengikuti isi website lama. URL booking partner lama masih kosong sehingga CTA mengarah ke kontak; tidak membuat URL Ayo atau nomor WhatsApp rekaan. PUBLIC_BOOKING_URL dapat diisi dengan URL resmi.

## Review lokal

Server demo: http://127.0.0.1:8001/website-preview. Halaman lama Academy tetap tersedia sampai aktivasi. Form preview memakai database demo yang sama. Screenshot browser ada di dist/browser-check/public-website-*.png (diabaikan Git).

PublicWebsiteTest menguji preview tanpa data privat, pembatasan host/flag, redirect Academy, permission portal, katalog aktif, permohonan pending tanpa akun/ledger serta penolakan program nonaktif. Regresi Academy dan deployment tetap dijalankan. Browser menguji teks/foto, tautan/form Academy, menu mobile, lebar 1440/1024/768/390, gambar tidak rusak dan tanpa JS error.

## Penggantian hosting setelah review

1. Review/merge PR sesuai alur repository; branch ini juga memuat perbaikan JSON rilis dari PR #9. Jangan memasang versi yang tidak menyertakan perbaikan itu.
2. Backup privat penuh document root /home/howy8856/public_html/eloasispadel.com, termasuk index.html, .htaccess dan aset. Verifikasi MultiPHP/ekstensi domain utama sesuai Team tanpa file diagnostik publik.
3. Siapkan .env privat dengan PUBLIC_WEBSITE_ENABLED=true dan PUBLIC_WEBSITE_URL=https://eloasispadel.com. Pertahankan konfigurasi sesi/Academy/Team. URL booking hanya bila tersedia. Jangan mengubah APP_KEY/database/password atau membuat akun demo.
4. Setelah persetujuan penggantian, verifikasi realpath/izin folder utama lalu buat marker privat storage/app/public-website-enabled. Tanpa marker, deploy tidak menyalin file ke document root utama. Marker Academy tetap dipertahankan.
5. Deploy memeriksa manifest, maintenance, menyalin rilis ke tiga document root, migrate/seed non-demo/optimize/up. Skrip menyimpan salinan privat index lama sebelum penyalinan pertama. .htaccess memprioritaskan index.php atas index.html; index lama tidak dihapus. Entrypoint tetap memakai source privat yang sama.
6. Periksa root/www, aset, jangkar lama, mobile, pengajuan yang disetujui sebagai data uji, redirect promosi Academy dan login/logout lintas portal. Jangan mengklaim login browser lintas host diuji tanpa akun nyata yang diizinkan.
7. Jika penggantian publik dibatalkan, nonaktifkan flag/marker dan pulihkan .htaccess/index dari backup privat terverifikasi lalu bangun ulang cache. Jangan rollback migrasi/reset data operasional untuk mengembalikan tampilan publik.

Status saat rekonstruksi: file/config produksi belum disentuh dan website lama dipertahankan. Status ini digantikan aktivasi berikut setelah pengguna meminta website utama diperbarui.

## Aktivasi produksi 13 November 2026 (F6-20)

Pengguna meminta eloasispadel.com diperbarui ke versi terbaru. Rilis aktif 754d7f6d72b8cdfcc3a167a7881cb7eb2e4d34ba-43403059939-1 (deploy sebelumnya hijau) diverifikasi manifestnya sebelum digunakan. cPanel melaporkan domain utama/Team/Academy sama-sama ea-php84; tidak ditemukan open_basedir/auto_prepend_file aktif pada konfigurasi domain utama yang diperiksa.

Backup penuh document root lama dibuat privat: storage/app/before-public-website-20261113-754d7f6.tar.gz. Salinan .env sebelum aktivasi disimpan berizin 0600 pada storage/app/public-site-env-before-20261113-754d7f6. APP_KEY, database, users dan cookie bersama tidak diubah.

PUBLIC_WEBSITE_ENABLED=true, PUBLIC_WEBSITE_URL=https://eloasispadel.com dan marker public-website-enabled kini aktif. Dengan deploy.lock, maintenance singkat, public dari rilis tervalidasi disalin ke document root utama; optimize:clear/optimize/up berhasil. Salinan index.html lama juga tersedia privat. Tidak mengulang migrasi/seed atau mengubah kode sumber/menjalankan deploy baru; rilis aplikasi tetap 754d7f6. Deploy berikutnya otomatis memperbarui ketiga document root.

Verifikasi produksi: root/main dan www 200; academy/start menuju https://eloasispadel.com/#academy; root subdomain Academy menuju login; Team /academy tetap 404. Chrome menguji tampilan utama/www, bagian Academy, semua gambar, canonical, halaman utama tidak noindex, menu mobile dan tidak ada overflow/JS error. POST kosong dengan CSRF valid ke academy-enquiries menghasilkan 422 validasi (tanpa membuat pengajuan). Tidak menguji login akun nyata atau mengirim pesan. Screenshot lokal di dist/browser-check/public-website-live*.png.

## Pembersihan website lama (F6-21)

Atas instruksi pengguna, 20 file legacy di document root publik dihapus: index.html, dua gambar _sheet_logos.png/_sheet_merch.png, dan 17 file dalam assets lama beserta folder assets kosongnya. Sebelum penghapusan: archive backup penuh diverifikasi, realpath setiap target diperiksa, hash index lama dicocokkan dan 17 aset dibandingkan SHA-256 dengan salinan aktif pada website/assets. Tidak menghapus file PHP/Laravel, build, website/assets, konfigurasi PHP, .htaccess atau .well-known. Log daftar file tersedia privat di storage/app/public-website-legacy-cleanup.json.

Website utama tetap HTTP 200; index.html lama sekarang 404. Browser produksi kembali memverifikasi main/www, gambar, Academy, mobile dan validasi form tanpa membuat pengajuan. Backup privat sebelum penggantian tetap disimpan; pemulihan versi HTML membutuhkan ekstraksi index/aset/.htaccess dari backup, bukan hanya mengubah DirectoryIndex. Rilis Laravel selanjutnya tidak membawa index.html/assets lama sehingga file legacy tidak muncul kembali.
