<!-- AGENTS.md = instruksi untuk agent AI (OpenAI Codex/ChatGPT, dll.). Isinya disalin dari CLAUDE.md — JAGA KEDUANYA SINKRON. -->

> **Mulai dari [docs/10-implementation-plan.md](docs/10-implementation-plan.md)** — status proyek, cara menjalankan, pola kode wajib, dan rencana sisa pekerjaan.

# El Oasis Padel — Sistem Manajemen

Aplikasi web manajemen klub padel **El Oasis** (reservasi lapangan, coach, event, member, keuangan, dashboard investor BEP/ROI).
Dibangun ulang dari prototype single-file `El Oasis Padel - Sistem Monitoring.html` (acuan historis; dua file HTML prototype dihapus dari repository sesuai permintaan pengguna 13 November 2026, versi lama tetap tersedia melalui riwayat Git).

## Baca dulu sebelum mengerjakan apa pun

Dokumen perencanaan ada di [docs/](docs/). Mulai dari [docs/README.md](docs/README.md).

| Butuh info tentang…                                                      | Buka                                                         |
| ------------------------------------------------------------------------ | ------------------------------------------------------------ |
| Tujuan, scope, istilah                                                   | [docs/00-overview.md](docs/00-overview.md)                   |
| Tech stack & konvensi kode                                               | [docs/01-tech-stack.md](docs/01-tech-stack.md)               |
| Peran & izin                                                             | [docs/02-roles-permissions.md](docs/02-roles-permissions.md) |
| Skema database                                                           | [docs/03-database.md](docs/03-database.md)                   |
| Rumus & aturan bisnis (harga, bentrok, posting keuangan, dashboard, BEP) | [docs/04-business-rules.md](docs/04-business-rules.md)       |
| Halaman, route, isi tiap modul                                           | [docs/05-modules.md](docs/05-modules.md)                     |
| Struktur frontend Vue + shadcn-vue, tema                                 | [docs/06-frontend.md](docs/06-frontend.md)                   |
| Urutan kerja & checklist task                                            | [docs/07-roadmap.md](docs/07-roadmap.md)                     |
| Strategi testing                                                         | [docs/08-testing.md](docs/08-testing.md)                     |
| Keputusan arsitektur & pertanyaan terbuka                                | [docs/09-decisions.md](docs/09-decisions.md)                 |
| **Serah terima: status, pola kode, rencana sisa pekerjaan** | [docs/10-implementation-plan.md](docs/10-implementation-plan.md) |

## Aturan wajib

1. **Stack:** Laravel 13 + Inertia 3 + Vue 3 (`<script setup lang="ts">`) + shadcn-vue + Tailwind 4. **Bukan** Livewire, **bukan** API terpisah/SPA.
2. **Bahasa:** teks UI Bahasa Indonesia; nama kode, tabel, kolom, route dalam Bahasa Inggris.
3. **Uang** selalu integer Rupiah (`unsignedBigInteger` / `number` tanpa desimal). Jangan pakai float/decimal.
4. **Logika bisnis** di `app/Actions` & `app/Services`, bukan di controller atau komponen Vue. Frontend tidak menghitung harga sendiri — minta ke endpoint quote.
5. **Otorisasi** selalu di server (Policy + middleware `can:`). Menyembunyikan tombol di Vue hanya kosmetik. Selalu cek **permission**, jangan pernah nama peran (peran bisa ditambah Owner lewat UI — ADR-014).
6. **Semua uang masuk/keluar** lewat tabel `transactions` via `FinancePostingService`. Jangan tulis ke `transactions` langsung dari controller.
7. Setiap mutasi data penting tercatat di activity log.
8. Jangan ubah file di `resources/js/components/ui/` (hasil generate shadcn-vue) kecuali untuk tema; buat komponen domain di `resources/js/components/app/`.
9. Setiap task selesai: centang di [docs/07-roadmap.md](docs/07-roadmap.md). Keputusan baru: catat di [docs/09-decisions.md](docs/09-decisions.md).
10. Tulis/perbarui test Pest untuk setiap aturan di [docs/04-business-rules.md](docs/04-business-rules.md) yang disentuh.
11. **Alur Git (pilihan pengguna):** buat branch per task dan Pull Request untuk review pengguna. Jangan push langsung ke `main`, merge PR, atau mengaktifkan auto-merge tanpa instruksi eksplisit pengguna. **GitHub Actions hanya manual** (menit terbatas): jangan menambah pemicu `push`, `pull_request`, atau jadwal, dan jangan menjalankan workflow tanpa diminta. Karena itu jalankan semua pemeriksaan di komputer sebelum merge, lalu berikan tautan PR beserta hasilnya. Merge ke `main` **tidak** mengubah website; deploy dijalankan hanya saat pengguna memintanya (docs/17). Detail [docs/16-git-workflow.md](docs/16-git-workflow.md).

## Perintah

Laragon belum di PATH? Tambahkan dulu: `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64` dan `C:\laragon\bin\composer` (Wayfinder butuh `php` saat Vite jalan).

```bash
composer run dev                        # server + vite + queue
php artisan migrate --seed              # tabel + peran/izin + akun demo (<peran>@eloasis.test / password)
php artisan test                        # Pest (DB MySQL `el_oasis_test`)
npm test                                # Vitest (resources/js/**/*.test.ts)
vendor/bin/pint --parallel             # format PHP
vendor/bin/phpstan analyse             # analisis statis (level 7)
npm run check:fix && npm run types:check   # format + lint + type check frontend
php artisan typescript:transform        # setelah mengubah enum/DTO PHP
php artisan wayfinder:generate --with-form  # setelah menambah route (otomatis saat `vp dev`)
npm run hris:assets                     # model wajah + WASM ke public/hris-assets (HRIS, tidak masuk git)
```
