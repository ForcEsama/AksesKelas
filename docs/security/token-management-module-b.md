# Modul B — Token Management

## Perilaku

- Login Android menerbitkan Sanctum personal access token dengan expiry per token pada waktu penerbitan ditambah 30 hari.
- Website tetap menggunakan Laravel session/cookie. `config/sanctum.php` tidak diberi expiry global, sehingga integrasi lain tidak ikut berubah.
- Endpoint API logout hanya mencabut `PersonalAccessToken` yang sedang digunakan. Request stateful tanpa Bearer token menerima HTTP 400 dan tidak mengakhiri Laravel session; logout website tetap melalui route session.
- Android menyimpan token melalui Flutter Secure Storage. Pemulihan sesi memeriksa `/api/user`: 401/403 menghapus token lokal, sedangkan timeout, offline, dan server 5xx mempertahankannya agar pemeriksaan dapat dicoba kembali.
- Logout Android selalu menghapus token lokal. Jika server tidak mengonfirmasi revocation, aplikasi menyampaikan bahwa pencabutan sisi server belum terkonfirmasi.

## Token yang telah terbit

Migration `2026_11_30_090000_backfill_personal_access_token_expirations` mengisi hanya `expires_at` yang masih null dengan `created_at + 30 hari`. Migration berhenti sebelum menulis jika ada token lama tanpa `created_at` atau dengan tanggal pembuatan di masa depan. Row token tidak dihapus. `down()` sengaja tidak menghapus expiry karena itu akan mengaktifkan kembali token tanpa batas waktu.

Migration telah diterapkan dan diverifikasi pada `akseskelas_migration_test` menggunakan MySQL 8.4.3. Migration **belum** diterapkan ke `akseskelas_db`. Deployment ke database utama memerlukan persetujuan terpisah, backup yang terverifikasi, dan pemeriksaan target koneksi sebelum perintah migration.

## Pemeriksaan

- `tests/Feature/TokenManagementTest.php` mencakup expiry baru dan expired, Bearer logout/revocation, perilaku stateful cookie, logout website, backfill, dan guard data legacy.
- `mobile/test/auth_session_test.dart` mencakup pemulihan sesi, role, 401/403, offline/timeout/5xx, logout, Flutter Secure Storage, dan forwarding sesi invalid dari Kelas Saya.
- Migration diuji pada MySQL 8.4.3 terisolasi; seluruh lima row PAT tetap tersedia dan expiry cocok dengan `created_at + 30 hari`.
