<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Check-In">
    <meta name="theme-color" content="#0b6b4a">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="apple-touch-icon" href="{{ asset('ci-web/icon-180.png') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('ci-web/icon.svg') }}">
    <link rel="manifest" href="{{ asset('ci-web/manifest.webmanifest') }}">
    <link rel="stylesheet" href="{{ asset('ci-web/app.css?v=3') }}">
    <title>Check-In Lapangan</title>
</head>
<body>
<div class="wrap">

    <div class="head">
        <div class="brand">
            <div class="logo">CI</div>
            <div>
                <h1>Check-In Lapangan</h1>
                <p>Absensi kehadiran via web (iOS / tanpa aplikasi)</p>
            </div>
        </div>
    </div>

    {{-- ===================== LOGIN ===================== --}}
    <section id="loginScreen">
        <form id="loginForm" class="card">
            <h2>Masuk ke akun Anda</h2>
            <p class="hint">Gunakan email &amp; password yang sama seperti aplikasi Android.</p>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" autocomplete="username" placeholder="nama@perusahaan.co.id" required>

            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Password" required>

            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>
    </section>

    {{-- ===================== CHECK-IN ===================== --}}
    <section id="appScreen" class="hidden">
        <div class="card">
            <div class="userbox">
                <div>
                    <div class="name" id="userName">-</div>
                    <div class="meta" id="userMeta">-</div>
                </div>
                <button type="button" id="btnLogout" class="btn btn-soft btn-small">Keluar</button>
            </div>

            <form id="formCheckin">
                <h2>Titik kunjungan</h2>
                <p class="hint">Pilih titik bila sedang mengunjungi kebun/objek. Kosongkan untuk check-in biasa.</p>
                <select id="kunjungan">
                    <option value="">Check-in biasa (tanpa titik kunjungan)</option>
                </select>

                <label for="keterangan">Keterangan (opsional)</label>
                <textarea id="keterangan" maxlength="1000" placeholder="Contoh: Inspeksi blok A, kondisi tanaman baik"></textarea>

                <label>Lokasi GPS</label>
                <div class="locbox">
                    <span id="locText">Lokasi belum diambil</span>
                    <button type="button" id="btnLoc" class="btn btn-soft btn-small">Perbarui</button>
                </div>

                <label for="photoInput">Foto check-in</label>
                <input type="file" id="photoInput" accept="image/*" capture="environment">
                <p class="hint" style="margin:6px 0 0">Kamera depan/belakang otomatis dipilih di iPhone. Bisa juga pilih dari galeri.</p>

                <div id="previewWrap" class="preview-wrap hidden">
                    <img id="preview" alt="Pratinjau foto check-in">
                    <div class="photo-name" id="photoName"></div>
                </div>

                <button type="submit" id="btnSubmit" class="btn btn-primary">Kirim Check-In</button>
            </form>
        </div>
    </section>

    {{-- ===================== HASIL ===================== --}}
    <section id="resultScreen" class="hidden">
        <div class="card">
            <h2>Hasil Check-In</h2>
            <p class="hint">Foto &amp; lokasi tersimpan di server.</p>

            <div style="margin-bottom:8px"><span id="resultStatus" class="badge">-</span></div>

            <div class="result-row">
                <span>ID Check-In</span>
                <span id="resultId">-</span>
            </div>
            <div class="result-row">
                <span>Validasi foto</span>
                <span>
                    <a id="validateLink" class="link" href="#" target="_blank" rel="noopener">Lihat bukti</a><br>
                    <a href="/validate" class="link" target="_blank" rel="noopener">Upload &amp; validasi</a><br>
                    <a id="downloadLink" class="link" href="#" download>Unduh foto</a>
                </span>
            </div>
            <p class="hint" style="margin-top:8px">Unduh foto, lalu unggah di <b>/validate</b> untuk memeriksa tanda tangan digitalnya.</p>

            <div id="resultFailuresWrap" class="hidden">
                <label>Catatan sistem</label>
                <ul class="failures" id="resultFailures"></ul>
            </div>

            <img id="resultImg" alt="Foto check-in" style="width:100%;max-height:300px;object-fit:cover;border-radius:12px;margin-top:14px;border:1px solid var(--line)">

            <button type="button" id="btnAgain" class="btn btn-primary">Check-In Lagi</button>
        </div>
    </section>

    <div id="status" class="status"></div>

    <p class="footnote">
        Check-in diproses langsung di server yang sama dengan aplikasi Android.<br>
        Pastikan izin Kamera &amp; Lokasi diberikan saat diminta.
    </p>

</div>

<div id="busy" class="busy hidden">
    <div style="text-align:center">
        <div class="spinner"></div>
        <div class="label" id="busyLabel">Memproses...</div>
    </div>
</div>

<script src="{{ asset('ci-web/app.js?v=3') }}"></script>
</body>
</html>
