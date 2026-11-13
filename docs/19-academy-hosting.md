# 19 — Mengaktifkan academy.eloasispadel.com

Implementasi disiapkan untuk review lokal dan PR. Pengguna melakukan merge. Task ini belum mengubah hosting/secrets.

## Hosting

- Source privat/.env tetap `/home/howy8856/eloasis-team`.
- Team: `/home/howy8856/public_html/team.eloasispadel.com`.
- Academy: `/home/howy8856/public_html/academy.eloasispadel.com`.
- Index hasil ReleaseBuilder mencari `dirname(__DIR__, 2).'/eloasis-team'`; dipakai di kedua folder publik. APP_PUBLIC_PATH tetap folder Team.
- Jangan membuat APP_KEY, database, users atau instalasi Laravel kedua.

## Konfigurasi sekali setelah PR siap diterapkan

1. Buat subdomain Academy di cPanel dengan document root di atas, pasang DNS/SSL dan versi PHP yang sama dengan Team. Domain harus melayani aplikasinya, bukan redirect ke Team.
2. Tambahkan ke .env privat yang sudah ada, tanpa membagikan isi .env/APP_KEY:

```dotenv
ACADEMY_HOST=academy.eloasispadel.com
ACADEMY_URL=https://academy.eloasispadel.com/academy
TEAM_URL=https://team.eloasispadel.com
SESSION_DRIVER=database
SESSION_DOMAIN=.eloasispadel.com
SESSION_COOKIE=el_oasis_shared_session
SESSION_PATH=/
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
```

Nama cookie baru memerlukan login sekali lagi saat aktivasi awal. Setelah itu login berlaku pada kedua subdomain. Logout dan penonaktifan akun ikut berlaku bersama. APP_KEY tidak dirotasi; pengajuan calon murid tidak membuat akun.

3. Setelah domain, SSL, .env dan folder siap, aktifkan salinan aset Academy untuk rilis berikutnya:

```bash
cd /home/howy8856/eloasis-team
test "$(realpath /home/howy8856/public_html/academy.eloasispadel.com)" = /home/howy8856/public_html/academy.eloasispadel.com
test -w /home/howy8856/public_html/academy.eloasispadel.com
touch storage/app/academy-enabled
```

Marker di luar Git/artifact. Skrip aktivasi memverifikasi path, menyalin aset publik rilis yang sama ke dua folder, migrate, seed izin/default Academy idempoten, optimize/up. Tidak menaruh source/.env di publik, tidak mereset data. Tanpa marker, hanya folder publik Team yang ditulis.

4. Merge/rilis melalui PR biasa. Untuk pembaruan manual: migrate, seed `RolesAndPermissionsSeeder` dan `AcademyDefaultsSeeder`, salin aset **artifact tervalidasi**, optimize. Jangan memakai index.php development karena path bootstrap berbeda.
5. Uji HTTPS: pengunjung Academy melihat halaman program; login dari Team, klik Buka Academy lalu kembali Team tanpa password lagi. Uji logout, nonaktif, 2FA, izin coach/portal. Cek cookie Secure/domain induk tanpa membagikan nilainya.
6. Buat kelas uji yang disetujui, cek blokir Team, lalu batalkan dari Academy. Jangan menjalankan demo seeder di produksi.

DNS/SSL/folder Academy produksi belum diperiksa/diubah. Uji browser lintas subdomain produksi dilakukan setelah konfigurasi sebenarnya tersedia. Cron yang ditunda tetap tidak diaktifkan.
