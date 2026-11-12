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

Pilihan terbaru pengguna (2026-11-12) menggantikan deploy manual: push hasil merge ke main memicu workflow `Deploy team (automatic)`. Pemeriksaan PHP 8.4/frontend dijalankan ulang sebelum file rilis disalin melalui SSH/rsync dan diaktifkan (migrasi + cache). Tidak membuat atau mengekstrak ZIP dalam alur otomatis. PR tidak menghubungi hosting.

Lihat [17-auto-deployment.md](17-auto-deployment.md) untuk konfigurasi sekali dan batasan. Menu SSH tersedia menurut pengguna, tetapi koneksi runner, port dan keys belum diverifikasi. Jangan menyatakan hosting sudah otomatis aktif sebelum uji nyata lulus. Workflow FTPS manual lama tetap tersedia sebagai alternatif; tidak memicu otomatis.

Fitur yang sudah ada di main tidak dibuatkan PR kosong atau direvert hanya untuk menampilkan tombol merge.
