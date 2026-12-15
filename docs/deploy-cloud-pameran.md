# Panduan Deploy Cloud Gratis AksesKelas (Pamflet QR Pameran)

Panduan ini menyiapkan **Opsi 1**: Website + REST API Laravel di **Render (Gratis, Region Singapore)**, Database MySQL di **TiDB Cloud Serverless (Gratis, 5 GB, Region Singapore)**, serta distribusi **APK Android** melalui **GitHub Releases** sehingga **QR Code pada pamflet cetak bersifat permanen dan aktif 24/7**.

---

## 1. Siapkan Database MySQL Gratis (TiDB Cloud Serverless)

1. Buka [tidbcloud.com](https://tidbcloud.com/) dan daftar/login gratis (bisa pakai akun GitHub).
2. Klik **Create Cluster** → pilih **Serverless (Free)** → pilih region **Singapore (`ap-southeast-1`)**.
3. Setelah cluster aktif, klik **Connect** → pilih **General / MySQL CLI**:
   - Catat `Host` (`gateway01.ap-southeast-1.prod.aws.tidbcloud.com`), `Port` (`4000`), `Username`, dan klik **Generate Password** lalu simpan password tersebut.
4. Buat database bernama `akseskelas_db` melalui **SQL Editor** di dashboard TiDB Cloud:
   ```sql
   CREATE DATABASE IF NOT EXISTS akseskelas_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
5. *(Opsional — paling cepat agar data demo langsung sama persis dengan lokal)*:
   Import dump database lokal `akseskelas_db.sql` ke TiDB Cloud dari PowerShell (tanpa tanda `< >` di sekitar host/user, dan gunakan `cmd /c` karena PowerShell tidak mendukung operator `<`):
   ```powershell
   cmd /c "mysql --host=TIDB_HOST --port=4000 --user=TIDB_USERNAME --password --ssl-mode=REQUIRED akseskelas_db < akseskelas_db.sql"
   ```
   *(Atau jalankan migration + seeder setelah Render aktif.)*

---

## 2. Deploy Website & API ke Render (1-Klik via `render.yaml`)

1. Pastikan seluruh perubahan terbaru sudah di-commit dan di-push ke branch `main` repository GitHub `ForcEsama/AksesKelas`.
2. Buka [dashboard.render.com](https://dashboard.render.com/) dan login menggunakan akun GitHub.
3. Klik **New +** → **Blueprint** → pilih repository `ForcEsama/AksesKelas`.
   Render akan otomatis membaca file [`render.yaml`](../render.yaml) dan [`Dockerfile`](../Dockerfile) (Docker PHP 8.3 + Apache + Vite build, Region Singapore, healthcheck `/up`).
4. Isi Environment Variables bertanda *required* (`sync: false`):
   - `APP_KEY`: hasil dari perintah lokal `php artisan key:generate --show`
   - `APP_URL`: `https://<nama-service-kamu>.onrender.com` (isi setelah URL Render muncul, lalu klik **Save Changes**)
   - `DB_HOST`: host TiDB Cloud
   - `DB_DATABASE`: `akseskelas_db`
   - `DB_USERNAME`: username TiDB Cloud
   - `DB_PASSWORD`: password TiDB Cloud
   - `DEMO_STUDENT_EMAIL`: email akun siswa demo (opsional, untuk tampil di halaman `/demo` tanpa mengekspos password)
   - `DEMO_APK_DOWNLOAD_URL`: tautan unduh langsung APK dari GitHub Releases (isi pada langkah 4)
5. Tunggu build selesai (sekitar 3–5 menit pertama kali). Verifikasi dengan membuka:
   - `https://<nama-service-kamu>.onrender.com/up` → harus hijau (`200 OK`)
   - `https://<nama-service-kamu>.onrender.com/demo` → halaman QR pameran
   - `https://<nama-service-kamu>.onrender.com/login` → halaman masuk

---

## 3. Anti-Sleep Saat Hari H Pameran (0 Cold Start)

Paket Render Free menidurkan container jika tidak ada trafik selama 15 menit. Agar pameran tetap instan tanpa *cold start*:

1. Daftar gratis di [uptimerobot.com](https://uptimerobot.com/) atau [cron-job.org](https://cron-job.org/).
2. Tambahkan monitor HTTP `GET` ke:
   ```text
   https://<nama-service-kamu>.onrender.com/up
   ```
3. Atur interval setiap **10 menit** selama hari pameran.

---

## 4. Build & Hosting APK Android Gratis (GitHub Releases)

Setelah URL Render permanen sudah aktif:

1. Build APK release yang mengarah langsung ke API cloud:
   ```powershell
   cd mobile
   flutter build apk --release --dart-define=API_BASE_URL=https://<nama-service-kamu>.onrender.com/api
   ```
2. File APK siap distribusi berada di:
   ```text
   mobile/build/app/outputs/flutter-apk/app-release.apk
   ```
3. Buka repository GitHub → **Releases** → **Create a new release** (misal tag `v1.0.0-pameran`) → unggah `app-release.apk` (bisa rename menjadi `AksesKelas-Demo.apk`).
4. Salin tautan download langsung asset APK tersebut, lalu masukkan ke Environment Variable `DEMO_APK_DOWNLOAD_URL` di dashboard Render. Tombol **Unduh APK Android** di halaman `/demo` otomatis aktif.

---

## 5. Buat QR Code untuk Pamflet Cetak

Arahkan QR Code pamflet ke URL permanen:

```text
https://<nama-service-kamu>.onrender.com/demo
```

Pengunjung yang memindai QR langsung melihat:
- Tombol **Masuk Demo Website** (langsung uji di browser HP tanpa instalasi)
- Tombol **Unduh APK Android** (untuk mencoba aplikasi Flutter)
- Panduan uji cepat 2 menit (tanpa menampilkan password di source code)
