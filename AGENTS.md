# AksesKelas — Project Engineering Rules

Dokumen ini adalah pedoman kerja Codex untuk seluruh project AksesKelas. Berlaku untuk Laravel/PHP, REST API, Website, Flutter/Android, database, dokumentasi, dan pengujian.

## 1. Prioritas dan batas kerja

1. Patuhi permintaan eksplisit pemilik project dan ruang lingkup tugas yang sedang dikerjakan.
2. Jangan mengubah fitur, kontrak API, autentikasi, otorisasi, skema database, data, atau konfigurasi environment di luar ruang lingkup yang disetujui.
3. Sebelum mengedit, periksa `git status --short`, baca file terkait, dan identifikasi perubahan pengguna yang sudah ada. Jangan menimpa atau membuang perubahan yang bukan hasil pekerjaan saat ini.
4. Jangan menjalankan migration, seeder, reset, truncate, restore, atau operasi destruktif pada database tanpa persetujuan eksplisit dan target database yang telah diverifikasi.
5. Jangan pernah menampilkan, menyalin ke log, atau memasukkan ke dokumentasi nilai rahasia seperti password, token, API key, private key, atau isi sensitif `.env`.
6. Jika instruksi, desain, atau data belum cukup jelas, ajukan satu pertanyaan penentu atau gunakan placeholder yang terlihat jelas. Jangan mengarang keputusan produk.
7. Jika suatu perubahan berisiko memengaruhi data atau layanan, jelaskan dampak dan rencana rollback sebelum melakukannya.

## 2. Cara menggunakan skills

Sebelum tugas yang relevan:
- Baca `.agents/skills/antislop/antislop.md` sebagai aturan inti Anti-Slop.
- Baca `SKILL.md` dari `design-taste-frontend` ketika mengerjakan UI atau desain.
- Baca skill Anti-Slop terkait dari `.agents/skills/` sesuai jenis pekerjaan, misalnya `antislop-code`, `antislop-ui`, `antislop-layoutmobile`, `antislop-human`, `antislop-copywriting`, atau `antislop-pixel`.
- Gunakan `find-skills` hanya untuk menemukan skill tambahan yang benar-benar relevan; jangan memasang skill baru tanpa persetujuan.
- Skill adalah panduan, bukan pengganti pemeriksaan kode, penilaian keamanan, pengujian, atau instruksi pemilik project.
- Jika dua skill bertentangan, jangan memilih diam-diam. Jelaskan konflik dan ikuti instruksi pemilik project serta batas keselamatan.

Jangan menganggap instalasi skill berarti seluruh project telah diaudit atau otomatis memenuhi aturan skill.

## 3. Design system AksesKelas

### Arah visual
- Warna dasar: off-white.
- Warna aksen utama: biru.
- Pertahankan identitas visual AksesKelas yang sudah disetujui.
- Jangan mengganti logo, ilustrasi, ikon merek, tipografi, atau aset yang telah disetujui tanpa arahan.
- Jangan memperkenalkan warna tambahan sebagai warna inti tanpa alasan desain yang terdokumentasi.
- Nilai warna final, token warna, font, skala spacing, radius, dan elevation harus diperiksa dari aset/desain project yang ada sebelum ditetapkan. `#F5F3ED` dan `#1769D2` pada dokumen persiapan bukan token final yang mengikat.

### Prinsip UI/UX
- Desain harus mengikuti kebutuhan nyata setiap halaman dan peran pengguna (siswa, guru, admin), bukan pola template generik.
- Prioritaskan keterbacaan, hierarki visual, konsistensi, responsivitas, dan aksesibilitas.
- Gunakan tooltip untuk ikon atau kontrol yang maknanya tidak jelas, terutama kontrol icon-only. Tooltip tidak menggantikan accessible name.
- Setiap field formulir memiliki label yang terlihat, validasi yang relevan, pesan kesalahan yang dapat ditindaklanjuti, serta status loading/sukses/gagal bila diperlukan.
- Jangan membuat tombol, tautan, tab, menu, atau kontrol dekoratif yang tidak memiliki aksi nyata.
- Setiap halaman berbasis data harus menangani loading, empty, dan error state.
- Jangan menampilkan statistik, testimoni, profil, nama, atau klaim yang tidak bersumber dari data nyata. Gunakan placeholder yang diberi label jika data belum tersedia.
- Pastikan kontras minimal WCAG AA: 4.5:1 untuk teks normal dan 3:1 untuk teks besar.
- Sediakan focus indicator yang jelas, urutan keyboard yang logis, label aksesibel, alt text untuk gambar informatif, dan target sentuh yang memadai.
- Hormati `prefers-reduced-motion`. Animasi harus memiliki tujuan UX dan tidak mengganggu pengguna.
- Uji layout pada ukuran mobile, tablet, dan desktop yang relevan; jangan menganggap scroll mendatar di dalam komponen sebagai horizontal overflow halaman.
- Tooltip, validasi, hover, active, focus, disabled, loading, empty, error, dan success state harus konsisten pada Website dan Mobile bila kontrol tersebut tersedia di keduanya.
- Jangan memaksakan dark mode atau theme toggle secara otomatis. Tinjau kebutuhan pengguna dan arah merek terlebih dahulu. Jika keputusan tema belum jelas, minta persetujuan sebelum membangun mode tambahan.

### Catatan keputusan desain
Untuk setiap pekerjaan UI yang signifikan, catat secara singkat alasan keputusan utama:
- warna dan kontras;
- layout dan hierarki;
- tipografi;
- spacing dan radius;
- ikon/ilustrasi;
- animasi, bila digunakan.

Sebelum membuat UI baru, baca `DESIGN.md` bila tersedia. Jika tidak ada, gunakan arahan design system dalam dokumen ini dan minta klarifikasi untuk keputusan merek yang belum ditentukan. Jangan menyebut desain final jika masih berupa draft.

## 4. Clean code dan best practices

### Umum
- Pilih solusi paling sederhana yang memenuhi kebutuhan dan mudah dipelihara.
- Gunakan nama variabel, fungsi, class, file, dan komponen yang spesifik serta konsisten dengan konvensi bahasa/framework.
- Hindari duplikasi, fungsi terlalu besar, abstraksi prematur, magic number, dead code, dan dependency yang tidak diperlukan.
- Pisahkan presentation, business logic, data access, dan validasi sesuai arsitektur project.
- Jangan mengubah banyak file yang tidak berkaitan dengan tugas.
- Jangan melakukan rewrite besar hanya demi preferensi gaya.
- Jangan memakai script eksternal yang memodifikasi source/CSS melalui pencarian dan penggantian string. Edit source pada lokasi dan lapisan yang semestinya.
- Tangani error secara eksplisit; jangan menelan exception atau mengembalikan sukses palsu.
- Jangan menambahkan komentar yang hanya mengulang kode.

### Komentar dan dokumentasi fungsi
- Tambahkan docblock/docstring pada fungsi atau method publik, API boundary, service penting, atau logika bisnis yang kompleks ketika dokumentasi membantu pemeliharaan.
- Jelaskan tujuan, aturan bisnis, asumsi, efek samping, batasan, format input/output, atau alasan keamanan yang tidak terlihat dari signature.
- Jangan mewajibkan komentar pada setiap fungsi privat yang sudah jelas dari nama dan implementasinya.
- Hindari komentar dekoratif, banner, emoji, narasi langkah demi langkah, dan TODO yang tidak spesifik.
- Pertahankan komentar yang menjelaskan kontrak API, keputusan arsitektur, keamanan, concurrency, workaround, dan edge case.
- Jika tugas hanya membersihkan komentar menggunakan `antislop-code`, patuhi batas skill tersebut: jangan mengubah executable code, identifier, import, format, atau logika.

## 5. Keamanan

### Laravel dan backend
- Validasi semua input di server; validasi client hanya untuk UX dan tidak menggantikan validasi server.
- Terapkan autentikasi dan otorisasi pada setiap endpoint/aksi sesuai role dan kepemilikan resource.
- Jangan percaya `user_id`, `school_id`, `class_id`, role, atau identifier sensitif yang dikirim client tanpa pemeriksaan otorisasi server.
- Gunakan Form Request atau mekanisme validasi project yang konsisten.
- Gunakan mass-assignment protection, parameterized query/ORM, escaping output, dan proteksi CSRF sesuai konteks.
- Jangan membocorkan detail exception, stack trace, query, token, atau data pengguna ke respons produksi.
- Batasi data respons sesuai kebutuhan dan prinsip least privilege.
- Terapkan rate limiting pada endpoint sensitif seperti login dan pemulihan akun.
- Gunakan hashing password yang sesuai; jangan menyimpan password dalam bentuk plaintext.
- Token harus disimpan dan dikirim dengan mekanisme aman; jangan dicatat ke log.
- Jangan mengubah alur login, penerbitan token, masa berlaku token, atau middleware tanpa persetujuan dan regression test.

### Flutter dan Android
- Jangan menyimpan password atau token di source code, shared preferences biasa, atau log.
- Gunakan penyimpanan aman yang sesuai untuk kredensial/token.
- Tangani timeout, koneksi gagal, respons non-JSON, status HTTP, dan error parsing secara terpisah.
- Jangan menonaktifkan validasi sertifikat TLS atau memperluas izin jaringan produksi demi mempermudah debugging.
- Konfigurasi HTTP cleartext, bila memang diperlukan untuk development lokal, harus dibatasi pada debug dan tidak bocor ke release.
- Jangan memasukkan kredensial pengujian ke repository.

### Database
- Verifikasi nama database dan koneksi runtime sebelum operasi tulis atau migration.
- Gunakan constraint, foreign key, unique index, dan transaksi untuk menjaga integritas data.
- Periksa dampak migration terhadap data yang sudah ada, kompatibilitas rollback, dan urutan deployment.
- Jangan menguji migration destruktif pada database utama.
- Gunakan database pengujian terpisah dan data uji yang tidak sensitif.
- Jangan membuat atau mengubah data produksi untuk keperluan screenshot/demo.

## 6. Validasi produk dan formulir

- Validasi format, panjang, rentang, field wajib, relasi, dan aturan bisnis di server.
- Berikan pesan validasi yang jelas, spesifik, dan menggunakan Bahasa Indonesia yang konsisten pada UI berbahasa Indonesia.
- Pertahankan input pengguna yang valid ketika validasi gagal, kecuali data sensitif seperti password.
- Tampilkan kesalahan dekat field terkait dan sediakan ringkasan bila form panjang.
- Cegah double submission saat request sedang diproses.
- Nonaktifkan kontrol hanya ketika memang tidak dapat digunakan dan jelaskan statusnya.
- Tooltip menjelaskan istilah atau aksi yang tidak jelas; jangan gunakan tooltip untuk menyembunyikan instruksi penting atau pesan validasi.
- Uji validasi client dan server, termasuk input kosong, batas panjang, format salah, akses tanpa izin, dan konflik data.

## 7. QA dan testing per modul

Setiap modul harus melalui siklus berikut sebelum dinyatakan selesai:

1. **Scope review:** tetapkan perilaku yang diminta, file yang boleh berubah, dependensi, dan risiko.
2. **Implementation review:** periksa clean code, keamanan, aksesibilitas, dan konsistensi UI.
3. **Automated tests:** tambahkan atau perbarui unit, feature, widget, atau integration test yang relevan.
4. **Static checks:** jalankan formatter, analyzer, linter, atau pemeriksaan tipe yang tersedia.
5. **Build:** build target yang terdampak.
6. **Manual QA:** uji alur utama, validasi, loading, empty, error, success, akses role, keyboard/touch, dan breakpoint terkait.
7. **Regression:** jalankan test suite relevan untuk memastikan modul lain tidak rusak.
8. **Evidence:** catat perintah, hasil, perangkat/browser, breakpoint, dan kontrol yang benar-benar diuji.
9. **Review diff:** periksa `git diff` dan `git status`; pastikan tidak ada perubahan tak terkait atau rahasia.

### Perintah pemeriksaan yang dapat digunakan
Jalankan hanya perintah yang relevan dengan perubahan dan sesuaikan dengan script/dependency project aktual:

- Laravel: `php artisan test`
- Laravel migration inspection: `php artisan migrate:status` setelah koneksi target diverifikasi
- Frontend: `npm run build` dan script test/lint yang benar-benar tersedia di `package.json`
- Flutter: `flutter analyze` dan `flutter test`
- Android: build debug/release sesuai kebutuhan dan konfigurasi project

Jangan mengklaim test, build, screenshot, click-through, atau pengujian perangkat berhasil jika tidak benar-benar dijalankan. Laporkan test yang gagal dan pengujian yang belum dapat dilakukan.

## 8. Definition of Done

Pekerjaan hanya boleh dinyatakan selesai jika:
- ruang lingkup dan perubahan sesuai persetujuan;
- tidak ada perubahan tidak terkait atau rahasia yang masuk diff;
- validasi dan otorisasi server benar;
- UI memiliki state dan perilaku yang diperlukan;
- aksesibilitas dan responsive telah diperiksa pada cakupan yang relevan;
- test, analyzer, dan build yang relevan lulus;
- kontrol interaktif yang diklaim selesai benar-benar diuji;
- regresi diperiksa;
- keterbatasan dan pengujian yang belum dilakukan dinyatakan secara terbuka.

Gunakan laporan PASS/FAIL dengan bukti konkret. FAIL tidak boleh disamarkan sebagai selesai.

## 9. Format laporan Codex

Di akhir setiap modul, laporkan:
- **Ruang lingkup:** apa yang dikerjakan dan tidak dikerjakan.
- **File berubah:** daftar file dan alasan perubahan.
- **Keamanan:** pemeriksaan dan risiko yang relevan.
- **QA:** perintah dan hasil aktual.
- **Manual verification:** alur/kontrol/perangkat yang benar-benar dicoba.
- **Database:** target koneksi dan status migration, bila relevan.
- **Belum terverifikasi:** hal yang belum dapat diuji dan alasannya.
- **Git diff/status:** ringkasan perubahan akhir.

Jangan menyatakan database utama, akun, atau file backup aman tanpa bukti pemeriksaan yang sesuai.
