# Dokumen Perencanaan — El Oasis Padel

Kumpulan dokumen ini adalah **sumber kebenaran** untuk membangun sistem. Ditulis supaya bisa dibaca manusia maupun AI coding assistant: setiap file fokus pada satu topik, berisi tabel & aturan yang eksplisit, dan saling merujuk.

| #   | File                                               | Isi                                                                                    |
| --- | -------------------------------------------------- | -------------------------------------------------------------------------------------- |
| 00  | [00-overview.md](00-overview.md)                   | Latar belakang, tujuan, scope, glosarium, peta prototype → sistem baru                 |
| 01  | [01-tech-stack.md](01-tech-stack.md)               | Stack, package, struktur folder, konvensi kode                                         |
| 02  | [02-roles-permissions.md](02-roles-permissions.md) | 5 peran, daftar permission, matriks akses                                              |
| 03  | [03-database.md](03-database.md)                   | Semua tabel, kolom, tipe, index, relasi, enum                                          |
| 04  | [04-business-rules.md](04-business-rules.md)       | Aturan & rumus (harga, bentrok, posting keuangan, member, payroll, dashboard, BEP/ROI) |
| 05  | [05-modules.md](05-modules.md)                     | Per modul: route, halaman, form, tabel, aksi, izin                                     |
| 06  | [06-frontend.md](06-frontend.md)                   | Inertia + Vue + shadcn-vue: struktur, komponen, tema warna, pola data                  |
| 07  | [07-roadmap.md](07-roadmap.md)                     | Fase & checklist task ber-ID                                                           |
| 08  | [08-testing.md](08-testing.md)                     | Daftar test wajib                                                                      |
| 09  | [09-decisions.md](09-decisions.md)                 | Catatan keputusan (ADR) & pertanyaan terbuka                                           |
| 10 | [10-implementation-plan.md](10-implementation-plan.md) | **Serah terima**: status per modul, cara menjalankan, pola kode wajib, rencana detail sisa task |
| 11 | [11-backup-operations.md](11-backup-operations.md) | Backup lokal/cPanel, penyimpanan privat, pemantauan, dan langkah pemulihan |
| 12 | [12-legacy-import.md](12-legacy-import.md) | Format, pemetaan, simulasi, pemeriksaan selisih dan pengoperasian importer prototype |
| 13 | [13-demo-data.md](13-demo-data.md) | Profil demo terpisah, isi data tetap dan snapshot dashboard Juni 2026 |
| 14 | [14-notifications.md](14-notifications.md) | Pengingat, audience, deduplikasi, scope inbox pribadi, scheduler dan demo |
| 15 | [15-manual-deployment.md](15-manual-deployment.md) | GitHub Actions manual, FTPS, layout cPanel privat/publik dan operasi tanpa Terminal |
| 16 | [16-git-workflow.md](16-git-workflow.md) | Branch per task, PR untuk review/merge pengguna, CI dan deploy setelah merge |
| 17 | [17-auto-deployment.md](17-auto-deployment.md) | Deploy otomatis setelah merge dan konfigurasi SSH sekali |

**Cara pakai untuk AI:** sebelum mengerjakan task `Fx-yy` dari roadmap, baca bagian terkait di 03, 04, 05. Jika dokumen dan kode bertentangan, ikuti dokumen lalu laporkan; jika dokumen salah/kurang, perbarui dokumen di commit yang sama.

Tambahan: [18 - Inventaris dan Academy](18-inventory-academy.md), [19 - Hosting dan sekali login Academy](19-academy-hosting.md).

- [20 — Website utama Laravel dan Academy publik](20-public-website.md): acuan HTML lama, preview rekonstruksi dan penggantian hosting setelah review.

- [Laporan fitur El Oasis](../laporan-fitur-el-oasis.html): laporan HTML mandiri berisi ringkasan, alur, 21 tangkapan layar demo, daftar fitur dan tindak lanjut (13 November 2026). Buka file mentah di browser; tampilan source GitHub tidak merender laporan.

- [24 — Plan revisi tampilan](24-revisi-tampilan-plan.md): pembayaran di detail reservasi, Member & Komunitas, Inventaris, denah 3 lapangan, Event grid/kalender/detail/poster, dan absensi HRIS (rencana, belum ada kode).

- [25 — Plan absensi HRIS](25-hris-absensi-plan.md): satu halaman absen di hris.eloasispadel.com pada aplikasi yang sama (rencana, belum ada kode).
