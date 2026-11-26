# 16 — Branch, Pull Request, dan review

Pengguna memilih **PR untuk direview dan di-merge sendiri**. Pilihan ini berlaku mulai 2026-11-12; fitur Jadwal F6-01 sebelumnya sudah di-push ke main dan tidak ditulis ulang riwayatnya.

## Alur setiap task berikutnya

1. Baca aturan/dokumen, periksa perubahan lokal dan baseline, lalu buat branch khusus dari main terbaru. Gunakan nama sesuai pekerjaan, misalnya feature/schedule-filter atau fix/reservation-validation. Jangan menimpa pekerjaan lokal atau melakukan reset/force push.
2. Kerjakan perubahan mengikuti pola yang ada, tambahkan test relevan, perbarui roadmap/keputusan/dokumen. Jaga AGENTS.md dan CLAUDE.md sinkron untuk aturan bersama.
3. Jalankan gerbang kualitas yang sesuai **di komputer**, karena CI tidak berjalan otomatis. Perubahan aplikasi memerlukan Pest/Pint/PHPStan serta lint/types/Vitest/build. Untuk dokumentasi saja, periksa diff/konsistensi/link; tidak perlu mengubah kode atau menambah test yang meniru dokumentasi.
4. Commit dan push **branch task**, lalu buat PR menuju main. Deskripsi menyebut masalah/perilaku akhir, perubahan utama, validasi dan batasan. Bila ada pemeriksaan yang belum dijalankan atau gagal, nyatakan; gunakan Draft bila belum siap review.
5. Workflow `tests` (PHP 8.3 dan 8.4) hanya dijalankan bila pengguna memintanya. Berikan tautan PR, ringkasan, dan hasil pemeriksaan di komputer. Jangan mematikan test atau menambah ignore untuk meluluskan pemeriksaan.
6. **Pengguna meninjau dan menekan Merge pull request.** Agent tidak push langsung ke main, tidak merge PR, dan tidak mengaktifkan auto-merge kecuali diperintahkan eksplisit.

Ini aturan kerja repository/agent. Tidak mengklaim bahwa branch protection atau persetujuan wajib sudah dikonfigurasi di pengaturan GitHub.

## Merge dan hosting

Pilihan terbaru pengguna (2026-11-27) menggantikan deploy otomatis: **merge ke main tidak menjalankan apa pun**. Menit GitHub Actions untuk repo privat terbatas, jadi semua workflow hanya manual. Website diperbarui hanya saat workflow `Deploy team (SSH, manual)` dijalankan, yaitu ketika pengguna memintanya. Beberapa PR dapat dikumpulkan lalu diterapkan sekali.

Cara menjalankan: tab **Actions → Deploy team (SSH, manual) → Run workflow → branch main**, atau `gh workflow run deploy-team-auto.yml --ref main`. Lihat [17-auto-deployment.md](17-auto-deployment.md). Workflow FTPS manual lama tetap tersedia sebagai alternatif.

Fitur yang sudah ada di main tidak dibuatkan PR kosong atau direvert hanya untuk menampilkan tombol merge.
