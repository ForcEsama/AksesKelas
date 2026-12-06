# AksesKelas — UI/UX Design Specification

> Dokumen arahan desain dan implementasi untuk Codex / AI coding agent.  
> Versi: 1.0 · Status: Draft implementasi berbasis BRD dan referensi Figma.

## 1. Tujuan dokumen

Dokumen ini menerjemahkan kebutuhan bisnis AksesKelas menjadi arahan UI/UX yang dapat diimplementasikan pada website Laravel dan dijadikan acuan konsistensi untuk aplikasi Android Flutter. Gunakan BRD AksesKelas sebagai sumber kebutuhan fungsional dan aturan bisnis. Gunakan file Figma **E-Learning Site — Community — Copy** sebagai referensi visual terutama untuk landing page, identitas merek, pola ilustrasi, dan komposisi konten.

**Penting:** file Figma yang diperiksa memiliki frame utama `AksesKelas • Beranda` dan banyak frame contoh/halaman pembelajaran. Ini belum membuktikan bahwa seluruh dashboard siswa, guru, dan administrator telah dirancang lengkap. Jangan menganggap frame contoh sebagai spesifikasi final untuk semua modul. Jika sebuah state atau layar belum ada di Figma, ikuti aturan desain di dokumen ini dan tandai sebagai implementasi turunan.

## 2. Produk dan prinsip desain

AksesKelas adalah platform pembelajaran digital inklusif bagi siswa SMP/SMA di sekolah inklusif. Terdapat tiga peran: siswa, guru, dan administrator. Website dan Android menggunakan backend serta database terpusat; UI harus mengikuti role-based access control, bukan membedakan hak akses berdasarkan platform.

Prinsip utama:
- **Inclusive by default:** aksesibilitas merupakan bagian inti UI, bukan fitur tambahan tersembunyi.
- **Student-friendly:** bahasa jelas, tidak kekanak-kanakan, tetap pantas untuk remaja SMP/SMA.
- **Teacher-efficient:** alur membuat materi, memeriksa aksesibilitas, meninjau hasil AI, dan menilai evaluasi harus efisien.
- **Admin-operational:** dashboard administrator berorientasi monitoring, pengelolaan, keamanan, dan audit.
- **Calm and focused:** hindari dekorasi berlebihan, gradient acak, glassmorphism, dan card yang semuanya terlihat sama.
- **Data honest:** jangan membuat angka, aktivitas, rekomendasi, atau status contoh seolah-olah data nyata.

## 3. Identitas visual

Arah visual yang disarankan: biru sebagai warna utama, putih dan slate sebagai permukaan, dengan aksen warna semantik secukupnya.

### 3.1 Design tokens

| Token | Nilai | Penggunaan |
|---|---|---|
| Primary 700 | `#173DA8` | Tombol utama, link aktif, fokus utama |
| Primary 600 | `#1D4ED8` | Warna brand/interaksi |
| Primary 100 | `#EAF1FF` | Latar aksen lembut |
| Navy 900 | `#172554` | Heading penting, teks kuat |
| Background | `#EBF5FE` | Latar aplikasi |
| Surface | `#FFFFFF` | Panel dan kartu |
| Border | `#D6E4F2` | Garis pemisah |
| Text | `#27364B` | Teks utama |
| Muted | `#526176` | Deskripsi dan metadata |
| Teal support | `#49BBBD` / `#126E70` | Penanda pendukung dan teks aksen yang memenuhi kontras |
| Success | `#15803D` | Status berhasil/aktif |
| Warning | `#B45309` | Peringatan/perlu perhatian |
| Danger | `#B91C1C` | Tindakan berisiko/kegagalan |
| Info | `#0369A1` | Informasi netral |

Jangan memberi warna berbeda pada setiap kartu statistik hanya untuk dekorasi. Gunakan warna semantik jika status memang berbeda.

### 3.2 Tipografi dan bentuk

- Gunakan Poppins jika sudah menjadi font proyek; jika tidak tersedia secara konsisten, gunakan Inter/system sans-serif.
- Heading jelas dengan bobot 600–700; body 400–500.
- Body default minimal 16px pada layar siswa; teks metadata jangan terlalu kecil.
- Radius komponen 10–14px; hindari semua elemen berbentuk pill.
- Border tipis dan shadow sangat halus. Gunakan elevasi hanya untuk hierarki interaksi.
- Ikon satu keluarga (Lucide atau library yang telah dipakai proyek), konsisten ukuran dan stroke.

## 4. Layout dan navigasi per role

### 4.1 Website siswa

Gunakan **top navigation** pada desktop karena jumlah menu utama masih dapat dikelompokkan dan pengalaman harus terasa seperti platform belajar, bukan panel administrasi.

Menu utama:
- Beranda
- Kelas Saya
- Materi Pembelajaran
- Progres Belajar
- Tugas & Evaluasi

Menu sekunder di sisi kanan atau menu akun:
- Bookmark
- Notifikasi
- Profil Saya
- Pengaturan Aksesibilitas
- Keluar

Pada tablet/mobile, ubah menjadi header ringkas dengan menu drawer atau navigasi bawah yang mempertahankan akses cepat ke fungsi paling sering dipakai. Jangan menampilkan seluruh menu desktop secara paksa.

### 4.2 Website guru

Gunakan **sidebar** pada desktop karena guru memiliki alur kerja dan modul yang lebih padat. Sidebar dapat diciutkan. Header konten memuat breadcrumb, judul halaman, pencarian kontekstual bila relevan, notifikasi, dan profil.

Kelompok menu:
- Ringkasan
- Kelas Saya
- Mata Pelajaran
- Materi Pembelajaran
  - Semua Materi
  - Buat Materi / Inclusive Content Studio
  - Draf
  - Materi Terbit
- AI & Aksesibilitas
  - Penyederhanaan Materi
  - Accessibility Checker
- Evaluasi & Penilaian
- Perkembangan Siswa
- Notifikasi
- Profil

Tampilkan hanya kelas/mata pelajaran yang ditugaskan kepada guru. Jangan tampilkan menu administrasi global.

### 4.3 Website administrator

Gunakan **sidebar** pada desktop. Admin mengelola entitas dan keamanan; pola sidebar lebih tepat daripada top navbar yang padat.

Kelompok menu:
- Ringkasan
- Pengguna
  - Siswa
  - Guru
- Akademik
  - Kelas
  - Mata Pelajaran
  - Tahun Ajaran
- Monitoring
  - Pantau Siswa
  - Pantau Guru
- Kontrol Sistem
  - Konfigurasi
  - User Access Control
  - Emergency Content Control
  - Emergency Notification
  - Emergency Activity Log
- Keamanan
  - Sesi Pengguna
  - Audit Log
  - Pengalihan Administrator
- Profil dan Keluar

Admin tunggal: jangan sediakan pendaftaran admin publik atau alur membuat admin kedua. Aksi sensitif harus memerlukan konfirmasi, alasan tindakan bila relevan, dan verifikasi ulang/MFA sesuai kebijakan sistem.

## 7. Arah editorial pendidikan (implementasi turunan)

Arah visual untuk halaman publik dan halaman baru yang belum memiliki frame Figma khusus adalah **Modern Editorial Education**. Referensi editorial dipakai untuk ritme tipografi, penomoran bagian, ruang kosong, dan pemisah tipis; isi dan interaksi tetap mengikuti AksesKelas. Ini bukan spesifikasi pengganti untuk halaman role yang sudah disetujui.

**Design read:** ENERGY 2 / RHYTHM 3 / MOTION 1. Identitas pendidikan inklusif dijaga lewat ilustrasi siswa dan warna AksesKelas; variasi ritme datang dari komposisi teks, ilustrasi pilihan, serta daftar berpenomoran, bukan dari animasi atau dekorasi latar.

| Keputusan | Aturan implementasi | Alasan |
|---|---|---|
| Warna | Gunakan token aktif dari `resources/css/app.css`: biru brand `#1D4ED8`, biru gelap `#173DA8`, navy `#172554`, dasar `#EBF5FE`, putih, dan teal dukungan. Orange/cokelat hanya aksen kecil. | Menjaga halaman tetap satu keluarga dengan aplikasi dan mempertahankan kontras teks. |
| Tipografi | Poppins adalah font proyek. Gunakan ukuran judul yang bertingkat, tracking rapat untuk heading, dan body yang nyaman dibaca. | Memberi hirarki editorial tanpa menambahkan font atau dependency. |
| Spacing | Gunakan utility Tailwind pada skala yang sudah tampak di aplikasi (`4`, `6`, `8`, `10`, `12`, `16`), dengan ruang bagian lebih lebar daripada jarak dalam daftar. | Membuat urutan baca jelas di desktop dan tetap padat wajar di mobile. |
| Bentuk | Input dan kontrol tetap mudah dikenali; panel konten umumnya datar dengan garis pemisah. Radius sedang (`rounded-lg`/`rounded-xl`), bukan kapsul menyeluruh. | Membedakan bidang interaktif dari struktur editorial. |
| Elevation | Kartu dan daftar tidak diberi shadow secara default. Elevasi hanya dipakai untuk dialog atau kontrol yang memang berada di atas konten. | Menjaga halaman tetap berpijak dan hierarki tidak kabur. |
| Ikon | Gunakan sprite Lucide yang sudah ada hanya untuk aksi/fungsi. Penomoran dan teks menjadi penanda struktur editorial. | Menghindari ikon dekoratif dan tidak menambah library. |
| Motion | Tidak ada marquee otomatis. Transisi kecil hanya untuk hover/focus; hormati `prefers-reduced-motion`. | Konten pendidikan dibaca dan dinavigasi, bukan ticker yang terus bergerak. |
| Responsive | Split hero menyatu menjadi satu kolom pada layar sempit; ilustrasi memakai rasio aslinya dan daftar berubah menjadi satu kolom. | Menjaga teks dan tokoh tetap terbaca tanpa overflow atau crop penting. |

### 7.1 Aset ilustrasi

Tiga sheet sumber `public/images/asset1.webp`, `public/images/asset2.webp`, dan `public/images/asset3.png` adalah aset asli. Jangan mengedit, mengganti nama, mengoptimalkan ulang, atau menghapus sumbernya. Sheet berisi beberapa motif serupa; crop yang bersih diambil dari `asset3.png` yang memiliki transparansi agar tiap ilustrasi dapat ditata secara mandiri. Crop hanya memisahkan komposisi; warna, karakter, dan gaya sumber dipertahankan.

| Aset turunan | Pemakaian yang sesuai | Teks alternatif |
|---|---|---|
| `images/illustrations/hero-student-learning.webp` | Ilustrasi utama hero beranda Website, diekstrak lossless dari adegan siswa menulis pada `asset2.webp`; ditampilkan langsung di atas latar biru muda tanpa kartu terpisah. | `Siswa sedang menulis di meja belajar dengan buku dan laptop.` |
| `images/illustrations/learning-books.png` | Bagian pengenalan format materi dan empty state materi bila diperlukan. | Deskripsikan buku jika memberi konteks baru; gunakan `alt=""` jika teks di samping sudah menyampaikan pesan yang sama. |
| `images/illustrations/student-study.png` | Empty state Kelas Saya atau konteks belajar individual. | Kosong untuk dekorasi yang berulang dengan pesan di sebelahnya. |
| `images/illustrations/digital-learning.png` | Bagian fitur belajar digital atau empty state materi. | Deskripsikan kegiatan perangkat belajar hanya bila bermakna bagi alur. |
| `images/illustrations/student-collaboration.png` | Bagian publik tentang belajar bersama dan konteks kelas. | Sebut siswa belajar bersama; jangan menggandakan caption yang sama. |
| `images/illustrations/teacher-classroom.png` | Empty state daftar evaluasi atau konteks kerja guru. | Kosong bila teks status sudah menjelaskan keadaan. |
| `images/illustrations/achievement-trophy.png` | Disimpan untuk halaman pencapaian ketika halaman dan data pencapaian nyata tersedia. | Jelaskan penghargaan hanya saat terhubung ke konteks yang nyata. |

Hero beranda Website memakai `images/illustrations/hero-student-learning.webp`, hasil crop lossless dari adegan siswa menulis di bagian atas-tengah `asset2.webp`. Gambar tampil langsung tanpa frame, border, atau shadow; pada desktop berada di kolom kanan dan pada mobile berada setelah teks utama serta tombol. Pertahankan rasio dan transparansinya. Halaman Login tetap memakai `images/login/login-illustration-desktop.png` tanpa perubahan. Jangan menambahkan tulisan ke ilustrasi atau memakai elemen UI yang tertanam pada sheet sebagai kontrol. Dashboard siswa tetap memakai banner dashboard yang telah disetujui; jangan menumpuk ilustrasi dekoratif baru di atas data kelas.

### 7.2 Catatan sumber referensi

`DESIGN_AKSESKELAS.md` tetap berstatus draft. Figma diperlakukan sebagai sumber utama saat frame yang relevan tersedia, tetapi frame tidak dapat diverifikasi dalam sesi ini; karena itu perubahan yang dibuat adalah implementasi turunan dari dokumen desain, aset lokal, dan arahan pemilik. Situs [Kiryuu](https://kiryuu.io/) dipakai terbatas sebagai rujukan ritme editorial dan variasi hierarki, bukan sebagai pola isi atau identitas visual.

## 5. Halaman dan spesifikasi fitur siswa

### 5.1 Dashboard siswa

Urutan konten:
1. Header sapaan dan identitas kelas aktif.
2. Ringkasan pembelajaran yang benar-benar tersedia: materi, tugas aktif, evaluasi, progres.
3. Progres belajar dengan ringkasan yang dapat dipahami; jangan tampilkan chart kosong atau persentase palsu.
4. Tugas/evaluasi terdekat dengan tanggal dan status.
5. Rekomendasi belajar dari AI, selalu sertakan alasan dan label bahwa rekomendasi bersifat opsional.
6. Aktivitas terbaru.

Jika data belum ada, gunakan empty state yang menjelaskan apa yang akan muncul dan tindakan berikutnya. Hindari deretan kotak kosong.

### 5.2 Kelas, mata pelajaran, dan materi

- Siswa hanya melihat kelas/mata pelajaran dan materi yang menjadi haknya.
- Sediakan pencarian/filter sederhana jika jumlah materi cukup banyak.
- Kartu/list materi menampilkan judul, mata pelajaran, kelas, guru, format yang tersedia, dan status progres jika datanya ada.
- Detail materi menyediakan pilihan format: Text, Audio, Visual, Simplified.
- Format yang belum didukung atau tidak tersedia harus dinonaktifkan dengan penjelasan, bukan tombol palsu.

### 5.3 Pembaca materi dan Smart Reading Assistant

- Kontrol audio: play/pause, ulangi bagian, kecepatan suara, dan pembacaan bagian terpilih.
- Berikan state loading, playing, paused, failed, dan unavailable.
- Sediakan kontrol keyboard dan label yang dapat dibaca screen reader.
- Jangan autoplay audio.
- Jika penjelasan istilah menggunakan AI, bedakan jawaban AI dari isi materi sumber.

### 5.4 Pengaturan aksesibilitas

Sediakan kontrol untuk:
- Ukuran teks.
- Jenis huruf yang tersedia.
- Kontras warna.
- Jarak antarbaris dan paragraf.
- Kecepatan audio.
- Preferensi format materi.

Tampilkan preview perubahan dan tombol simpan/reset. Preferensi harus diterapkan secara konsisten pada halaman belajar dan disimpan sesuai mekanisme backend.

### 5.5 Evaluasi, hasil, bookmark, notifikasi, offline

- Evaluasi mendukung pilihan ganda, benar/salah, jawaban singkat, dan pertanyaan berbasis gambar sesuai data.
- Tampilkan instruksi, progres pengerjaan, konfirmasi sebelum mengirim, dan status penilaian.
- Jawaban objektif dapat dinilai otomatis; jawaban subjektif menunggu guru.
- Siswa hanya melihat hasil dan perkembangan miliknya sendiri.
- Bookmark menyediakan daftar materi tersimpan.
- Notifikasi memiliki kategori, waktu, status dibaca, dan tautan ke konteks.
- Materi offline menampilkan status unduhan dan sinkronisasi. Jelaskan bahwa offline hanya berlaku untuk materi/aktivitas yang didukung.

## 6. Halaman dan spesifikasi fitur guru

### 6.1 Dashboard guru

Tampilkan ringkasan kelas yang ditugaskan, materi draf/terbit, evaluasi yang perlu ditinjau, aktivitas siswa, dan tugas penilaian. Hindari angka agregat yang mencakup kelas di luar penugasan guru.

### 6.2 Inclusive Content Studio

Alur utama:
1. Pilih kelas dan mata pelajaran yang ditugaskan.
2. Buat materi baru atau unggah dokumen yang didukung.
3. Isi judul, deskripsi, konten, dan file pendukung.
4. Simpan sebagai draf.
5. Jalankan AI Material Simplification jika dibutuhkan.
6. Tinjau dan edit hasil AI berdampingan dengan materi asli.
7. Jalankan Accessibility Checker.
8. Lihat preview format yang akan diterima siswa.
9. Publikasikan setelah guru menyetujui.

Hasil AI tidak boleh dipublikasikan otomatis. Pertahankan fakta, rumus, istilah, dan makna inti materi.

### 6.3 Accessibility Checker

Tampilkan temuan berdasarkan kategori: struktur heading, teks alternatif gambar, kontras jika dapat dianalisis, caption/transkrip, dan saran. Bedakan tingkat keparahan dan berikan tindakan perbaikan. Sertakan catatan bahwa pemeriksaan otomatis tidak menjamin seluruh aspek aksesibilitas.

### 6.4 Evaluasi dan penilaian

- Form builder dengan tipe pertanyaan yang didukung.
- Pengaturan kelas tujuan, mata pelajaran, jadwal, dan aturan pengerjaan.
- Daftar submission dengan filter status.
- Penilaian otomatis untuk jawaban objektif dan antarmuka penilaian manual untuk jawaban subjektif.
- Umpan balik guru dan status publikasi nilai.

### 6.5 Monitoring perkembangan siswa

Tampilkan aktivitas, materi diakses, hasil evaluasi, riwayat belajar, dan perkembangan untuk siswa pada kelas yang ditugaskan saja. Gunakan tabel atau grafik hanya bila membantu membaca tren; sediakan ringkasan teks agar informasi tidak bergantung pada visual.

## 7. Halaman dan spesifikasi administrator

### 7.1 Dashboard administrator

Prioritaskan informasi operasional:
- Jumlah akun siswa dan guru aktif.
- Jumlah kelas dan mata pelajaran aktif.
- Ringkasan aktivitas sistem terbaru.
- Tahun ajaran aktif.
- Item yang membutuhkan perhatian (misalnya akun nonaktif, aktivitas keamanan, atau anomali) hanya jika data tersedia.
- Akses cepat ke pengelolaan pengguna, kelas, mata pelajaran, dan monitoring.

Jangan membuat dashboard hanya berupa lima angka besar dan tabel. Gunakan satu area ringkasan, satu area aktivitas, dan shortcut yang terkurasi. Semua angka harus berasal dari backend.

### 7.2 Pengelolaan akun siswa/guru

- Tabel dengan pencarian, filter, pagination, dan status.
- Detail akun menampilkan informasi yang relevan dengan kewenangan admin.
- Aksi tambah/edit/nonaktifkan harus memiliki validasi dan konfirmasi.
- Jangan menampilkan informasi pribadi yang tidak dibutuhkan.

### 7.3 Pengelolaan kelas, mata pelajaran, tahun ajaran

- CRUD dengan validasi relasi dan status.
- Tampilkan relasi kelas, siswa, guru, mata pelajaran, dan tahun ajaran secara jelas.
- Cegah penghapusan data yang masih direferensikan tanpa prosedur aman.

### 7.4 Emergency Admin Control

- Area terpisah dari operasi harian dan diberi penanda tindakan sensitif.
- Setiap tindakan menjelaskan dampak, memerlukan alasan, dan konfirmasi eksplisit.
- Jalankan verifikasi ulang/MFA sesuai kebijakan.
- Catat pelaku, waktu, tindakan, objek, alasan, dan hasil ke audit log.
- Jangan membuat tombol darurat dekoratif atau tindakan yang tidak didukung backend.

### 7.5 Audit log dan keamanan

- Filter berdasarkan aktor, rentang waktu, jenis tindakan, objek, dan hasil.
- Detail log menampilkan alasan bila tersedia.
- Pengelolaan sesi memungkinkan admin mencabut sesi sesuai kewenangan.
- Pengalihan administrator harus melalui prosedur resmi, mencegah dua admin aktif, dan tercatat.

## 8. Pola komponen bersama

Bangun komponen reusable sesuai stack proyek:
- AppShell per role.
- TopNav siswa.
- Sidebar guru/admin.
- PageHeader dan Breadcrumbs.
- Button (primary, secondary, outline, danger, ghost).
- FormField, Select, Checkbox, Radio, Switch, Textarea.
- DataTable dengan loading/empty/error state.
- MetricSummary (gunakan secara hemat).
- StatusBadge dengan warna semantik.
- EmptyState, ErrorState, Skeleton.
- ConfirmDialog dan DestructiveActionDialog.
- Toast/InlineAlert.
- Pagination dan FilterBar.
- AccessibleAudioPlayer.
- MaterialFormatSwitcher.
- AIReviewComparison.
- AccessibilityFindingList.

Jangan membuat komponen baru jika proyek telah memiliki komponen setara. Periksa implementasi dan dependency yang ada sebelum menambahkan library.

## 9. Responsive behavior

- Desktop: konten utama memiliki lebar terkontrol; jangan meregangkan paragraf hingga terlalu panjang.
- Tablet: sidebar dapat diciutkan; tabel dapat bergeser horizontal atau berubah menjadi list detail.
- Mobile web: navigasi menjadi drawer/menu ringkas; form satu kolom; tombol utama mudah dijangkau; tabel berubah menjadi kartu/list bila lebih nyaman.
- Android: ikuti pola native Flutter, tetapi gunakan token warna, tipografi, ikon, status, dan terminologi yang sama.
- Hindari horizontal overflow, target sentuh terlalu kecil, dan interaksi yang hanya bergantung pada hover.

## 10. Aksesibilitas UI (wajib)

- Targetkan WCAG 2.2 AA sejauh relevan.
- Kontras teks normal minimal 4.5:1 dan teks besar minimal 3:1.
- Semua kontrol memiliki label yang jelas dan dapat diakses keyboard.
- Fokus keyboard terlihat dan tidak tertutup elemen sticky.
- Jangan menggunakan warna sebagai satu-satunya pembeda status.
- Gambar informatif memiliki alt text; dekoratif diabaikan screen reader.
- Form menampilkan label, instruksi, dan pesan error yang spesifik.
- Hormati preferensi reduced motion bila ada animasi.
- Ukuran teks dan jarak harus tetap terbaca saat diperbesar.
- Audio/video yang disediakan perlu kontrol dan alternatif yang sesuai.

## 11. State UI yang wajib dirancang

Setiap halaman/data-driven component harus memiliki:
- Loading: skeleton yang mencerminkan bentuk konten.
- Empty: alasan data kosong dan tindakan yang relevan.
- Error: pesan yang dapat dimengerti dan opsi mencoba lagi.
- Success: konfirmasi tindakan.
- Disabled: alasan mengapa tindakan tidak tersedia.
- Permission denied: penjelasan singkat tanpa membocorkan data.
- Offline/sync pending: status koneksi dan sinkronisasi bila relevan.

Gunakan optimistic UI hanya untuk tindakan aman yang dapat dipulihkan; untuk publikasi materi, penilaian, perubahan hak akses, dan tindakan darurat, tunggu konfirmasi server.

## 12. Aturan konten dan microcopy

- Gunakan Bahasa Indonesia yang jelas, ramah, dan tidak menggurui.
- Hindari istilah teknis pada antarmuka siswa kecuali dijelaskan.
- Gunakan label konsisten: “Materi”, “Tugas & Evaluasi”, “Progres Belajar”, “Pengaturan Aksesibilitas”.
- Jelaskan rekomendasi AI sebagai saran, bukan instruksi wajib.
- Jangan membuat testimoni, statistik, nama siswa, atau aktivitas fiktif yang tampak nyata.
- Data contoh hanya boleh digunakan di environment demo dan harus diberi label “Contoh”.

## 13. Batasan teknis dan integrasi

- Website: Laravel 13 + Blade/Tailwind sesuai struktur proyek yang sudah ada.
- Android: Flutter.
- Backend: Laravel REST API dan MySQL terpusat.
- Autentikasi API menggunakan Laravel Sanctum sesuai implementasi proyek.
- UI tidak boleh mengakses database secara langsung; seluruh data melalui backend/API.
- Ikuti route, middleware, policy, model, service, dan komponen yang telah ada. Jangan mengubah arsitektur atau membuat endpoint baru sebelum memeriksa implementasi backend.
- Jangan menaruh business logic atau aturan otorisasi hanya di frontend.
- Jangan menampilkan menu/aksi yang tidak didukung backend sebagai fitur aktif.
- Jangan mengubah skema database atau kontrak API hanya demi menyesuaikan tampilan tanpa persetujuan eksplisit.

## 14. Prioritas implementasi

### P0 — Fondasi dan alur inti
- Design tokens, AppShell per role, navigasi responsif.
- Login, logout, role-based redirect.
- Dashboard siswa, guru, admin dengan data nyata dan empty/loading/error state.
- Profil dan pengaturan aksesibilitas.
- Daftar kelas, mata pelajaran, materi.

### P1 — Pembelajaran dan pengelolaan
- Detail materi dan format materi.
- Smart Reading Assistant/TTS.
- Inclusive Content Studio.
- Evaluasi, submission, penilaian.
- Monitoring progres.
- Pengelolaan akun/kelas/mata pelajaran.

### P2 — Fitur AI dan kontrol lanjutan
- AI Learning Adaptation Assistant.
- AI Material Simplification dan review guru.
- Accessibility Checker.
- Offline terbatas dan sinkronisasi.
- Emergency Admin Control, audit, sesi, dan pengalihan administrator.

Urutan ini adalah prioritas desain/implementasi, bukan perubahan ruang lingkup BRD.

## 15. Checklist penerimaan UI

- [ ] Tiga role memiliki shell dan navigasi yang sesuai.
- [ ] Siswa hanya melihat data dan materi miliknya/kelasnya.
- [ ] Guru hanya mengelola kelas dan mata pelajaran yang ditugaskan.
- [ ] Administrator tunggal tidak dapat diduplikasi melalui UI.
- [ ] Semua angka dan status dashboard berasal dari data backend.
- [ ] Hasil AI tidak dipublikasikan tanpa persetujuan guru.
- [ ] Rekomendasi AI menyertakan alasan dan dapat diabaikan.
- [ ] Pengaturan aksesibilitas benar-benar memengaruhi tampilan.
- [ ] TTS memiliki kontrol dan state yang jelas.
- [ ] Evaluasi membedakan penilaian otomatis dan manual.
- [ ] Emergency action memerlukan konfirmasi dan audit.
- [ ] Loading, empty, error, success, disabled, dan permission states tersedia.
- [ ] Layout diuji pada desktop, tablet, dan mobile.
- [ ] Keyboard navigation, focus, label, alt text, dan kontras diperiksa.
- [ ] Tidak ada tombol mati, link placeholder, data fiktif, atau overflow.

## 16. Instruksi kerja untuk Codex / AI coding agent

Sebelum mengubah kode:
1. Baca dokumen ini dan BRD AksesKelas.
2. Periksa struktur repository, route, controller, middleware/policy, model, komponen Blade, Tailwind config, dan dependency yang sudah terpasang.
3. Periksa halaman Figma yang relevan dan gunakan screenshot/design context sebagai referensi visual. File Figma: `https://www.figma.com/design/jo3O3nUq3ZkR1yWDHHYpCk/E-Learning-Site--Community---Copy-`.
4. Buat daftar halaman yang sudah ada, halaman yang belum ada, dan endpoint yang benar-benar tersedia.
5. Implementasikan satu role/halaman dalam lingkup kecil; jangan melakukan redesign seluruh aplikasi sekaligus tanpa verifikasi.
6. Pertahankan business logic, kontrak API, otorisasi, dan data existing.
7. Setelah implementasi, jalankan test/lint yang relevan dan uji responsive serta accessibility.

**Larangan:** jangan mengganti stack, jangan membuat mock data permanen, jangan menghapus fitur BRD, jangan mengubah kontrak backend secara diam-diam, jangan menambahkan library tanpa alasan, dan jangan menyebut fitur selesai jika hanya berupa UI statis.

## 17. Referensi kebutuhan

Dokumen ini diturunkan dari BRD AksesKelas, khususnya:
- Ruang lingkup platform dan role: bagian 1, 4, dan 5.
- Inventaris antarmuka siswa/guru/admin: bagian 6.
- Alur bisnis: bagian 7.
- Kebutuhan dan aturan bisnis: bagian 8–9.
- Modul fungsional: bagian 10.
- Data dan kebutuhan non-fungsional: bagian 11–12.
- Arsitektur dan teknologi: bagian 13.
- Keamanan, privasi, audit, dan acceptance criteria: bagian 14–15.

Referensi visual Figma saat pemeriksaan: page `Page 1`, frame utama `AksesKelas • Beranda`, serta frame terkait fitur, testimoni/ilustrasi, panduan/sumber belajar, contoh guru, dan contoh halaman materi. Pastikan kembali node spesifik pada Figma sebelum implementasi pixel-accurate.
