# RBAC & Database Integrity — Fase 2

**Status:** Implementasi Fase 2 selesai. Kedua migration diterapkan dan diuji hanya pada `akseskelas_migration_test`; database utama tidak menjadi target perintah tulis.

## Keputusan dan perilaku

- Role aktif akun dibaca dari assignment server. `User::activeRole()` hanya mengembalikan role bila jumlah assignment tepat satu dan slug termasuk `admin`, `teacher`, atau `student`; `hasRole()` menggunakan aturan yang sama.
- Login Website dan API menolak akun tanpa role valid atau dengan role ganda. API tidak menerbitkan token untuk akun tersebut.
- `user_roles` menyimpan role saat ini. Satu row maksimum per user ditegakkan unique index. Perubahan role dicatat di `user_role_histories`, yang mempunyai snapshot backfill dan event perubahan append-only.
- Perubahan role memakai transaksi dan row lock, memvalidasi role, menolak role aktif yang berbenturan dengan anggota kelas aktif, mencabut token Sanctum, dan menghapus seluruh row sesi database milik user.
- Pembatalan sesi dilakukan hanya saat `SESSION_DRIVER=database`, tabel sesi mempunyai `user_id`, dan koneksi sesi sama dengan koneksi transaksi aplikasi. Jika kondisi tidak terpenuhi, perubahan role gagal tertutup sebelum perubahan data.
- Assignment admin global maksimal satu dipertahankan oleh generated column dan unique constraint yang sudah ada serta pemeriksaan service.

## Bentuk riwayat

`user_role_histories` memiliki `id`, `user_id`, `old_role_id` nullable, `new_role_id`, `changed_by` nullable, `changed_at`, `reason`, dan `created_at`. Snapshot awal menggunakan `old_role_id = null`, `changed_by = null`, dan reason `snapshot_initial_backfill`; timestamp sumber diambil dari `user_roles.created_at` atau waktu backfill bila kosong. Snapshot menggambarkan keadaan saat migration, bukan histori perubahan sebelum migration.

Riwayat dilindungi foreign key `RESTRICT` terhadap penghapusan user/role, dan model menolak update/delete. Tidak tersedia endpoint untuk mengubah atau menghapus history. `down()` migration role tidak menghapus tabel history maupun isinya.

## Preflight agregat — database pengujian

Pemeriksaan baca-saja pada 30 November 2026 sebelum migration menemukan:

| Pemeriksaan | Hasil |
|---|---:|
| Target runtime | `akseskelas_migration_test` |
| MySQL / user koneksi | 8.4.3 / `root@localhost` |
| Akun | 3 |
| Akun tanpa role | 0 |
| Akun dengan lebih dari satu role | 0 |
| Slug role tersedia | `admin`, `student`, `teacher` |
| Assignment dengan slug tidak diizinkan | 0 |
| Assignment admin global | 1 |
| Keanggotaan lintas sekolah | 0 |
| Kelas dengan tahun ajaran sekolah lain | 0 |
| Tahun ajaran keanggotaan tidak cocok | 0 |
| Role keanggotaan aktif tidak cocok dengan role user | 0 |

Konfigurasi runtime yang diperiksa: session driver `database`, tabel `sessions` tersedia dan memiliki `user_id`, koneksi session menggunakan koneksi database default yang sama. Tidak ada nama/email/password/token yang disertakan dalam bukti ini.

## Skema relasi sekolah

`class_members.school_id` menjadi discriminator untuk composite foreign key ke `(classes.id, classes.school_id)` dan `(users.id, users.school_id)`. `classes.(school_id, academic_year_id)` direlasikan ke `academic_years.(school_id, id)`. Foreign key kelas-tahun ajaran yang sudah ada dipertahankan. Penghapusan kelas dibatasi oleh foreign key keanggotaan agar riwayat tidak ikut terhapus; aplikasi tetap menonaktifkan kelas.

Perubahan sekolah pada akun yang memiliki keanggotaan kelas—termasuk riwayat nonaktif—ditolak aplikasi agar relasi historis tetap satu sekolah.

## Verifikasi akhir

Kedua migration tercatat `Ran` pada database pengujian:

- `2026_11_30_100000_create_user_role_histories_and_enforce_single_role`
- `2026_11_30_100100_enforce_school_relationship_integrity`

Pemeriksaan MySQL 8.4.3 lulus: assignment role tetap 3; snapshot riwayat awal 3; constraint role, foreign key, singleton admin, dan relasi komposit sekolah/tahun ajaran menolak data tidak valid. Uji perubahan role memastikan riwayat tercatat dan token serta sesi database dicabut. Seluruh uji MySQL dijalankan dalam transaksi yang di-rollback.

Hasil QA terakhir:

- `php artisan test`: 52 test, 272 assertion lulus (SQLite in-memory; mencakup regresi autentikasi, rate limit, token, API siswa, dan role).
- Uji integrasi eksplisit pada MySQL 8.4.3 dan `akseskelas_migration_test`: 4 test, 37 assertion lulus.
- PHP syntax check untuk migration, service, controller, request, dan test terkait: lulus.
- Laravel Pint `--test` pada file terkait: lulus.
- `php artisan route:list --path=api/admin/users`: route `PATCH api/admin/users/{user}/role` tersedia.
- `git diff --check`: lulus; hanya menampilkan peringatan line ending pada file Flutter yang telah berubah sebelumnya.

`akseskelas_db` tidak digunakan sebagai target migration atau pengujian tulis. Tidak ada seeder yang dijalankan. UI/Flutter dan desain halaman tidak diubah dalam Fase 2.
