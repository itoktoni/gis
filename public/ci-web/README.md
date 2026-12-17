# Check-In via Web (fallback iOS)

Akses: **`/checkin-web`** (alias: `/checkin`, `/checkin-ios`). Halaman ini installable di iPhone lewat
**Share → Add to Home Screen** (meta `apple-mobile-web-app-capable` + manifest).

## Pembatasan perangkat

`/checkin-web` dicek di server lewat User-Agent: **hanya iPhone/iPad yang boleh**.
Android, desktop, dan perangkat lain mendapat `checkin-ios-blocked.blade.php`
(berisi link unduh APK). iPadOS mode-desktop dikenali lewat client hint
`Sec-CH-UA-Mobile: ?1` + `Sec-CH-UA-Platform: "macOS"`.

Link APK bisa diisi URL eksternal (mis. MediaFire) lewat `.env`:
```
APK_DOWNLOAD_URL=https://www.mediafire.com/file/xxxx/apn-monitoring.apk
```
atau lewat form `/apk-update` → kolom **Link Download APK (MediaFire)**. Nilainya
dipakai di tiga tempat: halaman blocked, form admin, dan `GET /api/app/version`
(auto-update di Android). Kosongkan untuk pakai file lokal `public/apk/`.

## Kenapa ada

- Android memakai aplikasi native `android-app/` (CameraX + Fused GPS + HMAC).
- iOS tidak bisa di-build tanpa Mac, jadi memakai web app ini sebagai pengganti.
- Web app memanggil **API yang sama persis** dengan aplikasi Android, jadi data masuk
  ke tabel `checkin` / `absen` dan alur validasi/validasi foto identik.

## Alur teknis

1. Sesi: kalau user **sudah login di domain yang sama**, halaman otomatis memakai
   sesi web lewat `POST /checkin-web/session` (CSRF token dari `<meta name="csrf-token">`)
   untuk mendapat `access_token` + `checkin_secret` — **tanpa isi password lagi**.
   Kalau belum ada sesi (mis. PWA dibuka langsung dari home screen), form login
   `POST /api/login` dipakai sebagai fallback.
2. Ambil secret: `GET /api/absensi/secret` → `checkin_secret` (sama seperti Android saat login).
   Logika pembuatan secret + RSA key ada di `CheckinService::ensureSecretFor()`, dipakai
   bersama oleh endpoint API dan jembatan sesi web.
3. Ambil titik kunjungan: `GET /api/absensi/kunjungan`.
4. GPS: `navigator.geolocation.getCurrentPosition` (`enableHighAccuracy`, `maximumAge: 0`).
5. Kamera: `<input type="file" accept="image/*" capture="environment">`.
   Foto di-downscale ke maks. 1600 px dan dikonversi ke JPEG via canvas, lalu diberi
   banner tanggal + koordinat + keterangan (sama seperti `framePhoto()` di Android).
6. Hitung `image_hash` = SHA-256 **bytes JPEG final yang di-upload** (Web Crypto).
7. Bangun payload JSON, tanda tangani dengan
   `HMAC-SHA256(payload, hex2bin(checkin_secret))` (Web Crypto).
8. Kirim `FormData` ke `POST /api/absensi/checkin` dengan Bearer token.

## Syarat penting

- **Harus HTTPS** — `crypto.subtle` dan `navigator.geolocation` hanya jalan di secure context.
  (`https://apnkalteng2.web.id` sudah memenuhi.)
- Izin **Kamera** dan **Lokasi** harus diberikan di Safari saat diminta.
- Jam perangkat harus akurat (server toleransi 5 menit untuk check-in online).
- File: `app.js`, `app.css`, `manifest.webmanifest`, `icon-*.png` — semua di folder ini
  (`public/ci-web/`). Blade: `resources/views/checkin-ios.blade.php`, route di `routes/web.php`.
- **Jangan samakan URL dengan nama folder aset.** Folder aset sengaja bernama `ci-web`,
  URL-nya `/checkin-web`. Kalau keduanya `checkin-ios`, nginx mengira URL itu direktori
  dan membalas 301 → 403 sebelum request sampai ke Laravel.

## Validasi foto

Foto web ditandatangani server dengan format **`DIGITALSIGV1`** yang sama dengan
aplikasi Android, jadi bisa divalidasi lewat halaman `/validate` yang sudah ada —
tanpa logika/endpoint duplikat:

- `GET /validate/{signature_id}` — tombol **Lihat bukti** di hasil check-in
- `https://apnkalteng2.web.id/validate` — form upload (tombol **Upload & validasi**)

Keduanya memanggil `ValidationService` yang sama. Rute `/validate` sengaja dipindah
keluar dari middleware `auth` (sesuai docblock "Form validasi publik"), karena web app
iOS login via token API — bukan sesi web — sehingga user PWA tidak perlu login ulang.
Shell aplikasi (header/sidebar/bottom nav) otomatis disembunyikan untuk pengunjung
publik lewat `hasChrome` di `layouts/script.blade.php`.

Cara test: unduh foto di hasil check-in → unggah di `/validate` → harus muncul `VALID`.

## Template foto

Sama persis dengan `framePhoto()` di Android: logo APN kiri-atas (lebar ~28%),
banner bawah berisi **jam kuning**, **keterangan kuning** (maks 2 baris),
**alamat putih** (maks 2 baris) dan **koordinat putih**. Foto di-downscale ke
maks. 1600 px dan dikompres JPEG 85 (Android 90).

## Catatan keamanan

Web tidak bisa mendeteksi mock location / root / Xposed seperti aplikasi native, jadi
field `mock`, `dev_mode`, `rooted`, `xposed` dikirim `false`. Untuk check-in dengan
titik kunjungan, server tetap menjalankan pemeriksaan radius/polygon, HMAC, hash foto,
dan anti-replay. Check-in biasa (tanpa titik) memang sengaja dibiarkan VALID apa adanya
— perilaku ini sudah ditetapkan di `AbsensiController::store()`.

`make-icons.ps1` hanya generator ikon PNG (one-off), tidak dipakai runtime.
