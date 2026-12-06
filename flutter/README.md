# PalmTrack BOD — Flutter

Port Flutter dari aplikasi Capacitor (`../capacitor`). Fitur 1:1:

- **Beranda** — ringkasan laporan + angka penting
- **Kebun** — daftar + filter (status/kabupaten/cari), detail info master (hero areal,
  bar komposisi, data nol collapsible), dashboard per kebun, Summary AI (render Markdown),
  log laporan terkait
- **Catat** — form laporan + foto kamera/galeri + dokumen pendukung (multipart)
- **Laporan** — daftar + filter, detail kartu, ubah, status, tambah info, hapus
  (blok Kelola 1 baris: hapus | ubah | info)
- **Peta** — flutter_map + OpenStreetMap, titik kunjungan dari `/absensi/kunjungan`
- **Setting** — profil, ganti password, URL API, keluar

## Syarat

- Flutter SDK 3.50+ (`C:\src\flutter` bila ikut skrip unduhan otomatis)
- Android Studio / Android SDK + JDK 17 (untuk build APK)
- Server Laravel jalan (default `https://kalteng2.test/api`, bisa diganti di Setting)

## Jalan pintas

```bat
set PATH=C:\src\flutter\bin;%PATH%
cd D:\kalteng2\flutter
flutter pub get
flutter run
```

Build APK:

```bat
flutter build apk --release
```

## Catatan port

- `core/api.dart` = `capacitor/src/js/api.js` (baseUrl + `/api` otomatis, body form-encoded,
  token Sanctum di SharedPreferences sebagai `kalteng2_api_config`).
- `widgets/md.dart` = fungsi `md()` di `Kebun.svelte` (sembunyikan statistik/lampiran/
  pola-berulang, tabel → kartu list).
- Foto timemark (stempel logo + waktu ala TimeMark) versi Capacitor belum diport —
  Flutter mengirim foto apa adanya (server tetap validasi maks 2000px, kompresi via
  `imageQuality`/`maxWidth` image_picker).
- Aset logo (`icon.jpg`, `k3.png`) belum disalin — taruh di `assets/` dan daftarkan
  bila perlu.
