# 16 — Branch, Pull Request, dan review

Pengguna memilih **PR untuk direview dan di-merge sendiri**. Pilihan ini berlaku mulai 2026-11-12; fitur Jadwal F6-01 sebelumnya sudah di-push ke main dan tidak ditulis ulang riwayatnya.

## Alur setiap task berikutnya

1. Baca aturan/dokumen, periksa perubahan lokal dan baseline, lalu buat branch khusus dari main terbaru. Gunakan nama sesuai pekerjaan, misalnya feature/schedule-filter atau fix/reservation-validation. Jangan menimpa pekerjaan lokal atau melakukan reset/force push.
2. Kerjakan perubahan mengikuti pola yang ada, tambahkan test relevan, perbarui roadmap/keputusan/dokumen. Jaga AGENTS.md dan CLAUDE.md sinkron untuk aturan bersama.
3. Jalankan gerbang kualitas yang sesuai. Perubahan aplikasi memerlukan Pest/Pint/PHPStan serta lint/types/Vitest/build. Untuk dokumentasi saja, periksa diff/konsistensi/link dan ikuti hasil CI GitHub; tidak perlu mengubah kode atau menambah test yang meniru dokumentasi.
4. Commit dan push **branch task**, lalu buat PR menuju main. Deskripsi menyebut masalah/perilaku akhir, perubahan utama, validasi dan batasan. Jika CI belum selesai atau masih gagal, nyatakan statusnya; gunakan Draft bila belum siap review.
5. Periksa CI PHP 8.3 dan 8.4. Perbaiki penyebab kegagalan di branch yang sama tanpa mematikan test/menambah ignore. Saat siap, berikan tautan PR, ringkasan dan hasil CI kepada pengguna.
6. **Pengguna meninjau dan menekan Merge pull request.** Agent tidak push langsung ke main, tidak merge PR, dan tidak mengaktifkan auto-merge kecuali diperintahkan eksplisit.

Ini aturan kerja repository/agent. Tidak mengklaim bahwa branch protection atau persetujuan wajib sudah dikonfigurasi di pengaturan GitHub.

## Merge dan hosting

Merge hanya memasukkan perubahan ke main. CI tests tetap berjalan pada push main; workflow deploy tetap **workflow_dispatch** manual. Tidak menambahkan trigger deploy pada push/merge dan tidak mengubah secrets/hosting ketika membuat PR.

Untuk rilis, gunakan alur build/ZIP/Terminal pada [15-manual-deployment.md](15-manual-deployment.md). Pisahkan status “kode sudah di-merge”, “ZIP sudah dibangun/diunggah privat”, dan “aplikasi hosting sudah diaktifkan”. Fitur yang sudah ada di main tidak dibuatkan PR kosong atau direvert hanya untuk menampilkan tombol merge.
