# AksesKelas — BRD Feature Roadmap & Remaining Backlog

Dokumen ini mencatat status fitur berdasarkan `docs/BRD AksesKelas.docx` agar pengembangan bertahap tetap terarah dan terdokumentasi di repository.

## 1. Selesai (Fondasi & Core Learning)
- Autentikasi Web & Sanctum API, RBAC 3 peran (`student`, `teacher`, `admin`), dan penegakan Single Admin (`BR-03`, `BR-04`).
- Manajemen Sekolah, Tahun Ajaran, Kelas, Mata Pelajaran, Guru, dan Siswa pada Panel Admin.
- Pengaturan Aksesibilitas Siswa (ukuran teks, jenis huruf Plus Jakarta Sans/sistem, kontras tinggi, spasi baris/paragraf, kecepatan audio, format materi) di Website & Android (`BR-01`, `BR-05`).
- Materi Pembelajaran Multi-Format (Mode Standar 8 bagian, Mode Sederhana, Audio TTS Bahasa Indonesia neural `Gadis`/`Ardi`, Visual & Video terverifikasi) di Website & Android (`BR-06`, `BR-07`).
- Evaluasi & Penilaian (otomatis objektif + manual uraian + publikasi hasil) di Website & Android (`BR-09`, `BR-12`, `BR-13`).
- Navigasi Seamless Client-Side (Website) dan Stateful Shell Navigation (Flutter Android).
- **Modul Siswa Lanjutan (Sedang Dikerjakan):** Progres Belajar, Bookmark Tersinkronisasi Server, Profil Saya, dan Pusat Notifikasi (`6.1`, `BR-15`).

---

## 2. Backlog Tersisa (Untuk Tahap Berikutnya)

### A. Fitur AI & Inclusive Content Studio (Tahap 4 BRD)
- [ ] **AI Material Simplification (`BR-10`):** Penyederhanaan teks materi otomatis oleh AI untuk Guru, tampilan perbandingan *asli vs hasil AI*, penyuntingan, dan persetujuan eksplisit Guru sebelum publikasi.
- [ ] **Accessibility Checker (`BR-11`):** Pemeriksaan otomatis keterbacaan, struktur heading, panjang kalimat, dan kelengkapan alt-text lampiran beserta saran perbaikan sebelum publikasi.
- [ ] **Ekstraksi Dokumen (PDF/DOCX → Draft Materi):** Unggah dokumen di Inclusive Content Studio yang otomatis mengekstrak teks menjadi draft materi.
- [ ] **AI Learning Adaptation Assistant (`BR-08`):** Rekomendasi pembelajaran berbasis analisis preferensi aksesibilitas, riwayat baca, dan hasil evaluasi disertai alasan rekomendasi dan aksi terima/abaikan.

### B. Fitur Guru & Multi-Platform Android (`BR-02`, `BR-14`)
- [x] **Dashboard Perkembangan Siswa untuk Guru (`BR-14`):** Pemantauan progres baca materi dan rekap nilai evaluasi seluruh siswa per kelas yang diampu Guru.
- [ ] **Antarmuka Guru di Aplikasi Android (`BR-02`):** Implementasi halaman kelas, materi, evaluasi, dan pemantauan siswa bagi akun Guru pada Flutter Android.
- [ ] **Antarmuka Administrator di Aplikasi Android (`BR-02`):** Implementasi dashboard dan kontrol inti Administrator pada Flutter Android.
- [x] **Profil Guru & Notifikasi Guru.**

### C. Akses Offline & Sinkronisasi Android (`BR-18`)
- [ ] **Unduh Materi Offline di Android:** Menyimpan materi terpilih dan lampiran ke penyimpanan lokal perangkat agar dapat dibaca tanpa koneksi internet.
- [ ] **Sinkronisasi Aktivitas Offline:** Antrean lokal untuk status baca/bookmark saat offline dengan validasi konflik dan deduplikasi saat kembali online.

### D. Fitur Administrator & Keamanan Lanjutan (`6.3`, `BR-16`, `BR-17`)
- [ ] **Emergency Admin Control (`BR-16`):** Emergency Content Control (takedown/arsip darurat materi), User Access Control darurat (blokir/cabut sesi), dan Emergency Notification dengan alasan wajib.
- [ ] **Audit Log & Emergency Activity Log (`BR-17`):** Pencatatan dan halaman peninjauan seluruh aktivitas penting sistem dan tindakan darurat.
- [ ] **MFA / Verifikasi Keamanan Tambahan Administrator (`7.1`):** Verifikasi dua langkah khusus login akun Administrator.
- [ ] **Prosedur Resmi Pengalihan Kepemilikan Admin (`5.3`) & Konfigurasi Sistem Global.**

---

## 3. Batch 6 closure and next feature scope (2026-12-13)

- **Batch 6:** CLOSED / ACCEPTED FOR DEVELOPMENT CONTINUATION. Owner-reported Website and Android manual acceptance: **16/16 PASS** across Administrator login/MFA/dashboard/security navigation/logout, Teacher login/dashboard/notifications/logout, and Student login/dashboard/notifications/logout. Automated and deployment evidence is recorded in `SESSION_HANDOFF.md`; it was reused, not rerun for this update.
- **Production:** NOT READY. Do not treat owner acceptance as closure of the release backlog: protected-backup restore verification, MySQL Transfer concurrency, Login golden mismatch, Vite font warnings, authenticated Hybrid TTS playback, external AI activation, historical Flutter evaluation persistence, comprehensive accessibility/visual runtime QA, migration writer isolation, and full regression/deployment remain open.
- **Batch 7:** READY for read-only design and implementation planning; implementation has not started. Its next feature is limited offline learning and synchronization under BRD BR-18. Proposed scope: Android material download management and app-private offline reading; local pending changes for explicitly approved progress/bookmark actions; synchronization status and retry; revision/conflict handling; connectivity state; and client parity where supported.
- **Required decisions before implementation:** approve supported material/attachment formats, eligible offline actions, privacy and retention/deletion policy, download/file limits, and deterministic conflict semantics. Offline data must remain scoped by account, school, class, material authorization, and revision. Revalidate authorization, publication, revision, and emergency restrictions after reconnect; disconnected devices cannot receive immediate revocation. Use idempotent sync operation identifiers and surface conflicts rather than silently overwriting server state. Do not include offline evaluation submission or promise remote revocation unless separately designed and authorized.
- **Preparation evidence:** existing authenticated material/detail and private attachment APIs, progress/bookmark routes, and Flutter material UI are reusable. A durable download manager/cache index and retryable sync queue were not found in the inspected source. No API/schema changes or implementation are authorized by this roadmap note.
