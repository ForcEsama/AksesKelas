# Learning Materials API

API ini menyimpan materi yang dikelola Guru dan dibaca Siswa. Semua route mengikuti prefix `/api`, envelope `message` dan `data` dari kontrak API utama, serta middleware autentikasi Sanctum dan pemeriksaan akun aktif.

## Relasi dan sumber kewenangan

```text
School -> Users (Guru/Siswa)
School -> AcademicYears -> Classes
Users -> ClassMembers -> Classes
Subjects -> ClassSubjects <- Classes
ClassSubjects -> LearningMaterials -> LearningMaterialAttachments
Users (created_by) -> LearningMaterials
```

`class_members` aktif pada sekolah, kelas, dan tahun ajaran berjalan menjadi bukti penugasan Guru. `class_subjects` aktif menghubungkan materi ke satu mata pelajaran dan kelas pada sekolah yang sama. Siswa memperoleh kelasnya dari `StudentMyClassData`; `class_id` dari request tidak digunakan untuk menentukan kelas.

Guru dapat membaca daftar/detail materi dalam kelas aktif yang ditugaskan. Perubahan hanya diizinkan untuk materi yang dibuat Guru tersebut, selama penugasan kelas masih aktif. Siswa hanya dapat melihat materi berstatus `published` yang berada pada kelas aktifnya dan mata pelajaran aktif yang dipetakan ke kelas itu.

## Database

Migration `2026_12_01_090000_create_learning_materials_tables` membuat:

- `learning_materials`: sekolah, pemetaan kelas-mata-pelajaran, pembuat, judul, deskripsi, tipe konten, teks, URL eksternal, status, waktu publikasi, timestamps, dan soft delete.
- `learning_material_attachments`: disk privat, path acak, nama asli sebagai metadata, MIME hasil deteksi server, ukuran file, timestamps, dan soft delete.

Composite foreign key memastikan `class_subject_id` dan `created_by` berasal dari sekolah yang sama. Migration menambahkan unique key `(id, school_id)` pada `class_subjects` untuk mendukung constraint tersebut. Foreign key menggunakan `RESTRICT`; materi dan lampiran tidak dihapus otomatis oleh penghapusan relasi. Penghapusan lampiran API hanya melakukan soft delete; file privat fisik dipertahankan dan belum memiliki proses purge/retensi otomatis.

## Format dan validasi

| `content_type` | Isi wajib untuk publikasi | File |
| --- | --- | --- |
| `pdf` | Minimal satu lampiran PDF | Signature PDF dan MIME server, ekstensi `.pdf` |
| `image` | Minimal satu lampiran | JPEG, PNG, WebP; MIME dan konten gambar diperiksa, SVG ditolak |
| `video` | Minimal satu lampiran | MP4 dengan `ftyp`, atau WebM dengan signature EBML dan MIME yang sesuai |
| `link` | `external_url` dengan URL HTTP/HTTPS | Tidak di-fetch oleh server |
| `text` | `body` tidak kosong | Disimpan dan dikembalikan sebagai teks biasa |

Batas file aplikasi berada pada `config/learning_materials.php`: 51.200 KB (50 MiB), lebih rendah daripada batas PHP lokal yang diperiksa saat implementasi. Ubah konfigurasi tersebut jika batas deployment atau web server lebih rendah. Disk yang dipakai adalah `local` pada private root existing; tidak ada public URL atau symbolic link materi.

## Teacher API

Semua route berikut memerlukan `auth:sanctum`, akun aktif, dan role `teacher`.

| Method | Path | Ringkasan |
| --- | --- | --- |
| GET | `/api/teacher/materials` | Daftar terpaginasikan. Filter opsional `per_page`, `class_id`, `class_subject_id`, `status`. `class_id` mempersempit hasil ke kelas yang termasuk penugasan aktif Guru; jika digabung dengan `class_subject_id`, kedua filter harus cocok. ID kelas yang tidak tersedia dalam cakupan Guru menghasilkan daftar kosong tanpa mengungkap keberadaan resource. |
| POST | `/api/teacher/materials` | Buat draft. Menerima `class_subject_id`, `title`, `description`, `content_type`, `body`, `external_url`. `school_id`, `created_by`, dan `status` dari client diabaikan. |
| GET | `/api/teacher/materials/{material}` | Detail materi dalam kelas yang ditugaskan. |
| PATCH | `/api/teacher/materials/{material}` | Ubah metadata materi sendiri. Pemetaan kelas, sekolah, pembuat, dan status tidak dapat diubah lewat endpoint ini. |
| POST | `/api/teacher/materials/{material}/publish` | Publikasikan draft lengkap. |
| POST | `/api/teacher/materials/{material}/archive` | Arsipkan materi. Materi archived tidak dapat dipublikasikan ulang. |
| POST | `/api/teacher/materials/{material}/attachments` | Upload multipart dengan field `file`; PDF/image/video saja. |
| DELETE | `/api/teacher/materials/{material}/attachments/{attachment}` | Soft-delete lampiran yang terkait dengan materi tersebut. |
| GET | `/api/teacher/material-mappings` | Kelas dan mata pelajaran aktif yang memang ditugaskan kepada Guru untuk pemilihan materi. |
| POST | `/api/teacher/materials/extract` | Ekstrak teks `document` PDF/DOCX (maksimum konfigurasi 10 MiB); file diproses sementara dan tidak disimpan. PDF scan tanpa OCR menghasilkan 422. |
| POST | `/api/teacher/materials/{material}/simplification` | Buat revisi AI. Memerlukan `external_processing_approved: true`, konfigurasi provider aktif, materi teks milik Guru, dan throttle 5/menit. Hasil tetap draft. |
| POST | `/api/teacher/materials/{material}/simplification/{revision}/save` | Simpan hasil tinjauan melalui `simplified_body`; hanya pembuat revisi dan sumber yang masih cocok. |
| POST | `/api/teacher/materials/{material}/simplification/{revision}/approve` | Persetujuan eksplisit Guru terhadap revisi tertentu; tidak memublikasikan materi secara otomatis. |
| POST | `/api/teacher/materials/{material}/accessibility-check` | Pemeriksaan deterministik, mengembalikan daftar temuan dan daftar pemeriksaan manusia. Bukan sertifikasi WCAG. |

Teacher dapat melihat metadata materi yang berada dalam kelas kewenangannya. Operasi update, publish, archive, dan attachment hanya untuk materi miliknya.

## Student API

Semua route berikut memerlukan `auth:sanctum`, akun aktif, dan role `student`.

| Method | Path | Ringkasan |
| --- | --- | --- |
| GET | `/api/student/materials` | Daftar published terpaginasikan. Filter opsional `per_page` dan `subject_id`; hasil tetap dibatasi kelas aktif. |
| GET | `/api/student/materials/{material}` | Detail materi published dalam kelas aktif Siswa. |
| GET | `/api/student/materials/{material}/attachments/{attachment}` | Akses file privat setelah otorisasi materi dan kepemilikan attachment diperiksa. |
| GET | `/api/student/recommendations` | Rekomendasi deterministik dari kelas aktif, progres, bookmark, dan revisi sederhana yang disetujui. Filter `subject_id` opsional hanya mempersempit mata pelajaran pada kelas aktif. |
| GET | `/api/student/ai-learning/availability` | Status kelengkapan konfigurasi (bukan pemeriksaan konektivitas) tanpa membocorkan nilai rahasia; rekomendasi deterministik tetap tersedia tanpa AI. |
| POST | `/api/student/materials/{material}/explain` | Penjelasan istilah/kutipan; menerima `selected_text` (1–500), `mode` (`term`/`passage`), dan `external_processing_approved: true`. Materi wajib terotorisasi, teks harus ditemukan pada revisi sumber yang sesuai, dan SHA-256 representasi teks yang dipilih (asli atau sederhana) harus ada pada allowlist AI Siswa. Throttle 5/menit. |

Tidak ada `user_id`, `class_id`, atau `school_id` yang dapat mengubah identitas atau cakupan Siswa. Daftar menggunakan envelope paginator Laravel di dalam `data`, misalnya:

```json
{
  "message": "Daftar materi pembelajaran berhasil diambil.",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 21,
        "title": "Sistem Tata Surya",
        "content_type": "text",
        "status": "published",
        "subject": { "id": 4, "code": "IPA", "name": "Ilmu Pengetahuan Alam" },
        "attachments": []
      }
    ],
    "per_page": 15,
    "total": 1
  }
}
```

Metadata attachment hanya mengirim ID, nama asli, MIME, dan ukuran. `disk` dan `file_path` tidak dikirim. Link eksternal dikembalikan sebagai URL HTTP/HTTPS yang disimpan dan tidak dipanggil oleh backend.

Respons materi Guru dapat menyertakan `inclusive_content` untuk revisi terkini. Respons Siswa hanya menambahkan `simplified_body` jika sumber belum berubah, versi telah disetujui Guru, dan materi berstatus `published`. Materi asli (`body`) selalu dipertahankan. Perubahan pada body membuat revisi lama tidak berlaku melalui pemeriksaan SHA-256 sumber.

### Inclusive Content Studio

Penyederhanaan eksternal dikonfigurasi terpisah dari Edge TTS melalui `INCLUSIVE_STUDIO_AI_ENABLED`, `INCLUSIVE_STUDIO_AI_ENDPOINT`, `INCLUSIVE_STUDIO_AI_API_KEY`, `INCLUSIVE_STUDIO_AI_MODEL`, `INCLUSIVE_STUDIO_AI_TIMEOUT`, `INCLUSIVE_STUDIO_AI_MAX_CHARACTERS`, dan `INCLUSIVE_STUDIO_AI_RPM`. `INCLUSIVE_STUDIO_AI_APPROVED_REVISION_HASHES` adalah allowlist SHA-256 yang kosong secara default untuk persetujuan pemrosesan AI Siswa per revisi; tidak menggantikan checkbox per permintaan. Default provider nonaktif; kredensial hanya dibaca server. Persetujuan Teacher tetap per request, hanya teks body satu materi yang dikirim, dan tidak mengubah allowlist TTS. Gunakan endpoint provider yang dipercaya dan sesuai kontrak chat-completions JSON. Respons yang tidak valid atau provider gagal tidak mengganti materi. Detail privasi dan ranking rekomendasi ada pada `docs/student-ai-learning.md`.

Dokumen PDF diekstrak melalui `pdftotext` lokal (`PDFTOTEXT_BINARY`); DOCX dibaca dari `word/document.xml` tanpa menjalankan konten. Keduanya melewati validasi MIME/ekstensi, ukuran dan pembatas output, lalu dihapus bersama request. PDF hasil scan tidak mendapat OCR otomatis. Pemeriksaan aksesibilitas mencakup panjang paragraf/kalimat, isi kosong, label tautan sederhana, serta pengingat alt text/caption lampiran; kontras dokumen, ketepatan konten, dan WCAG tetap memerlukan tinjauan manusia.

## Publikasi dan error

Materi baru berstatus `draft`. Publikasi memerlukan teks, URL, atau attachment sesuai tipe kontennya. Arsip adalah status akhir pada API fase ini. Kesalahan validasi memakai HTTP 422 dengan `errors`; tidak terautentikasi 401; role/akses ditolak 403; resource atau attachment tidak cocok 404; konflik status 409; sukses memakai `message` dan `data`.

## Akses file dan streaming

Endpoint attachment menggunakan autentikasi dan otorisasi saat setiap request. File disimpan dengan nama acak pada disk lokal privat, nama asli hanya metadata, dan respons menetapkan MIME tersimpan, `Content-Disposition: inline`, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`, serta sandbox CSP. Symfony `BinaryFileResponse` dipakai agar byte-range dapat ditangani oleh runtime HTTP; dukungan Range tetap perlu verifikasi pada server deployment yang sebenarnya. File soft-deleted, status archived, draft Siswa, kelas/sekolah lain, attachment dari materi lain, dan path yang keluar dari root privat ditolak.

Jika insert metadata upload gagal, file baru dihapus sebagai kompensasi. Jika penghapusan fisik gagal, storage perlu diperiksa operasional; database tidak menyimpan URL publik. Penggantian file lama tidak dilakukan otomatis. Belum ada audit event materi atau purge file lama; retensi dan audit perubahan materi berada di luar keputusan fase ini.
