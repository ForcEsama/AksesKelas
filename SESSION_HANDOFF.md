# SESSION_HANDOFF.md — AksesKelas UI redesign

## A. Informasi proyek

- Proyek: AksesKelas.
- Tujuan: redesign antarmuka website berdasarkan `DESIGN_AKSESKELAS.md`, BRD, dan referensi Figma.
- Teknologi: Laravel 13, Blade, Tailwind CSS 4, Vite 7, JavaScript.
- Pilihan pemilik: palet biru + teal; website lebih dulu dan Flutter belakangan; seluruh styling memakai Tailwind utility, tanpa stylesheet komponen terpisah.
- Cakupan aktif: halaman masuk, siswa, guru, dan admin pada website.

## B. Pekerjaan selesai

- Audit struktur repository, desain/BRD, rute dan kemampuan backend; Figma MCP dipakai untuk membaca frame Login Web, Materi Siswa, dan Detail Materi serta screenshot-nya.
- Konversi tampilan website ke Tailwind. `resources/css/app.css` sekarang memuat Tailwind entrypoint, token, font, dan aturan dasar; styling konten dinamis di `admin.js` dan JS materi menggunakan utility Tailwind.
- Siswa: beranda, kelas, daftar materi, detail materi, sidebar, header, navigasi mobile; data memakai endpoint siswa yang tersedia dengan loading/empty/error/retry yang relevan.
- Guru: ringkasan penugasan kelas dan tahun ajaran, memakai data backend aktual.
- Admin: shell, navigasi, CRUD dan monitoring yang sudah tersedia, dengan styling dinamis Tailwind.
- Login: susunan desktop diperbarui agar ilustrasi lokal berada di kiri dan form di kanan, mengikuti hierarki frame Figma; salinan label login dikoreksi menjadi email sekolah sesuai validasi backend yang hanya menerima email.
- Tautan lewati konten keyboard ditambahkan pada layar siswa, guru, dan admin.
- Font Poppins tersedia di `public/fonts`; Vite memberi peringatan resolusi build-time karena path font public tetap diselesaikan saat runtime.
- Fitur yang backend/API-nya belum tersedia tetap ditandai belum tersedia; tidak ada mock data permanen.

## C. Pekerjaan berlangsung / belum selesai

- Implementasi redesign website sudah diterapkan pada halaman yang tersedia. Belum ada klaim selesai akhir karena pemeriksaan visual browser manual belum dilakukan.
- Belum ada QA login menggunakan akun nyata; tidak ada akun/data uji yang dibuat.
- Verifikasi responsive interaktif pada breakpoint mobile, tablet, desktop dan navigasi keyboard belum dilakukan di browser.
- Halaman sukses autentikasi masih halaman informasi sementara yang mengikuti arsitektur saat ini; alur redirect peran tetap dipertahankan.
- Figma tidak menyediakan sistem komponen/variabel terpublikasi yang dapat digunakan langsung. Frame produk lain yang tidak didukung backend belum diimplementasikan.

## D. Keputusan teknis dan desain

- Arah visual: off-white, biru untuk navigasi/aksi, teal sebagai aksen; Poppins dan ilustrasi lokal dipertahankan.
- Pilihan rasa desain yang tercatat: ENERGY 1, RHYTHM 2, MOTION 1 (tenang, jelas, ramah belajar).
- Siswa, guru, dan admin memiliki shell navigasi dan fokus konten yang berbeda.
- Tidak mengubah Laravel, backend, API, autentikasi, otorisasi, database, migration, atau aturan bisnis.
- Jangan menambahkan tombol untuk fitur yang belum memiliki aksi backend.
- Dokumen untracked pemilik `DESIGN_AKSESKELAS.md` dan `docs/BRD AksesKelas.docx` harus dipertahankan dan tidak diedit tanpa arahan.

## E. Kendala dan masalah

- Doctor `antislop-pixel` sebelumnya menemukan Pillow tersedia, sementara NumPy, SciPy, Playwright, Chromium, ffmpeg, dan ffprobe tidak tersedia. Tidak ada dependency yang dipasang. Pemeriksaan pixel otomatis belum dapat dijalankan dengan lingkungan ini.
- Vite menampilkan peringatan empat font Poppins tidak ditemukan saat build-time. Berkas aktual tersedia di `public/fonts`; URL `/fonts/Poppins-*.ttf` tetap diselesaikan saat runtime.
- Tidak ada kegagalan build atau Blade cache pada validasi terbaru.

## F. Langkah selanjutnya

1. Baca `AGENTS.md` dan checkpoint ini, periksa `git status --short`, lalu cocokkan dengan repository sebelum melanjutkan.
2. Jika browser lokal dan akun QA resmi tersedia, periksa login serta alur baca materi pada desktop/mobile; jangan membuat akun atau data lewat database.
3. Periksa navigasi keyboard dan fokus skip-link siswa, guru, admin; periksa state loading/empty/error materi/admin di browser jika endpoint bisa diakses.
4. Jika pixel-gate masih diperlukan, minta izin sebelum memasang dependency yang hilang atau gunakan lingkungan yang sudah menyediakan tool tersebut.
5. Tinjau diff, laporkan bagian yang belum diuji; jangan commit/push otomatis.

## G. Validasi dan Git

- `npm run build`: PASS; Vite 7.3.8 memproses 64 modul dan membangun CSS/JS, dengan warning path font build-time yang dijelaskan di atas.
- `php artisan view:cache`: PASS.
- `git diff --check`: PASS.
- Test suite: tidak dijalankan.
- Browser/manual QA: belum dilakukan.
- Database/migration: tidak diubah dan tidak dijalankan.
- Perubahan masih belum di-commit. Pertahankan file source yang sudah berubah serta dokumen untracked milik pemilik.
