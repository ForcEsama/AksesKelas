# Inclusive Content Studio

Studio Guru menggunakan role, penugasan kelas/mata-pelajaran aktif, kepemilikan materi, dan siklus publikasi yang sudah ada. Website menyediakan pintu masuk Studio dari sidebar Guru, ekstraksi dokumen saat membuat draft, serta perbandingan dan tinjauan pada halaman edit. Android menggunakan API Guru yang sama untuk daftar, draft teks, ekstraksi PDF/DOCX melalui pemilih dokumen sistem, tinjauan hasil, pemeriksaan aksesibilitas, persetujuan, dan publikasi.

## Keamanan isi dan persetujuan

- Materi asli disimpan pada `learning_materials.body`; simplifikasi disimpan pada tabel tambahan `learning_material_revisions`.
- Provider AI default nonaktif. Konfigurasi provider hanya berada di server. Setiap permintaan mengirim hanya isi materi teks yang dipilih setelah persetujuan satu-permintaan oleh Guru yang berwenang.
- Hasil AI tidak dipublikasikan otomatis. Guru perlu meninjau, menyimpan dan menyetujui versi. Publikasi materi tetap melalui aksi lifecycle existing.
- Hash isi sumber mengikat revisi ke materi yang dibuat. Bila sumber berubah, revisi lama tidak diberikan ke Siswa dan tidak dapat disetujui.
- Student API hanya menyertakan `simplified_body` untuk materi published dengan revisi approved yang hash sumbernya masih cocok.
- Edge TTS memiliki konfigurasi dan persetujuan terpisah. Persetujuan AI tidak memberi hak Edge TTS.

## Ekstraksi dokumen

PDF menggunakan `pdftotext` lokal. DOCX menggunakan pembacaan XML konten tanpa mengeksekusi macro atau file tersemat. Dokumen tidak disimpan sebagai file materi oleh endpoint ekstraksi. Dokumen scan memerlukan OCR yang belum diaktifkan; hasil kosong ditolak agar teks tidak dikarang. Guru harus meninjau hasil ekstraksi sebelum menyimpan.

## Accessibility checker

Hasil otomatis terbatas pada pemeriksaan heuristik isi kosong, paragraf dan kalimat panjang, label tautan umum, serta pengingat alt text/caption berdasarkan MIME lampiran. Pemeriksaan ini memberi temuan dan saran, bukan skor atau klaim kepatuhan WCAG. Kontras, akurasi alternatif media, dan konteks pembelajaran memerlukan review manusia.

## Konfigurasi

Provider menggunakan endpoint OpenAI-compatible chat completions. Atur kunci berikut hanya pada environment server:

- `INCLUSIVE_STUDIO_AI_ENABLED=true`
- `INCLUSIVE_STUDIO_AI_ENDPOINT`
- `INCLUSIVE_STUDIO_AI_API_KEY`
- `INCLUSIVE_STUDIO_AI_MODEL`
- `INCLUSIVE_STUDIO_AI_TIMEOUT` (default 45 detik)
- `INCLUSIVE_STUDIO_AI_MAX_CHARACTERS` (default 20.000)
- `INCLUSIVE_STUDIO_AI_RPM` (default 5 permintaan per pengguna per menit)
- `INCLUSIVE_STUDIO_AI_APPROVED_REVISION_HASHES` (hash SHA-256 revisi sumber yang secara khusus disetujui untuk pemrosesan eksternal Siswa; kosong secara default dan tidak menggantikan persetujuan per permintaan Guru)

Jangan menaruh API key di Website atau aplikasi Android. Tanpa konfigurasi lengkap, generasi menampilkan kegagalan layanan secara eksplisit dan draft asli tetap aman. Tinjauan dan pemeriksaan heuristik tetap dapat digunakan tanpa provider.

Teacher simplification and Student explanations share the server-side `AiProviderClient` transport and provider keys. Feature-specific authorization and consent remain separate. Edge TTS authorization does not permit AI processing, and a Student explanation additionally requires an explicit per-request consent plus an exact approved source-revision hash. Details: `docs/student-ai-learning.md`.

Ekstraksi PDF memakai `PDFTOTEXT_BINARY` (default `pdftotext`) dan batas ukuran `INCLUSIVE_STUDIO_DOCUMENT_MAX_KB` (default 10.240 KB). PDF hasil scan belum mendukung OCR. Endpoint tidak menyimpan unggahan ekstraksi; hasil perlu diperiksa sebelum disalin ke draft.

## Acceptance dan batasan

- Source inspection mengonfirmasi alur Studio, ekstraksi, checker, perbandingan/pratinjau, review, persetujuan, publikasi, dan payload simplifikasi Siswa tersedia pada Website serta Android. Automated tests mencakup kontrak API Website dan pemuatan/session-expiry widget Android; browser dan perangkat langsung belum diuji.
- Accessibility Checker hanya heuristik dan saran koreksi, bukan sertifikasi WCAG. Manusia tetap perlu memeriksa kontras, alt text, caption, akurasi, dan konteks.
- Konfigurasi AI saat checkpoint terakhir belum tersedia/aktif. Generasi AI aktual berstatus **BLOCKED**; tidak ada teks materi yang dikirim ke provider.
- Flutter regresi terarah lulus kecuali golden Login historis yang tetap gagal dan tidak diperbarui. Rincian bukti dan status backup ada pada `SESSION_HANDOFF.md`.
