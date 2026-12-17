<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b6b4a">
    <link rel="icon" type="image/svg+xml" href="{{ asset('ci-web/icon.svg') }}">
    <link rel="stylesheet" href="{{ asset('ci-web/app.css?v=3') }}">
    <title>Check-In Khusus iOS</title>
</head>
<body>
<div class="wrap">
    <div class="head">
        <div class="brand">
            <div class="logo">CI</div>
            <div>
                <h1>Check-In Lapangan</h1>
                <p>Absensi kehadiran via web</p>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Halaman ini khusus iOS</h2>
        <p class="hint" style="margin-top:8px">
            Check-in via web sengaja disediakan hanya untuk perangkat <b>iPhone / iPad</b>,
            karena aplikasi native tidak bisa di-build tanpa Mac.
        </p>
        <p class="hint">
            Anda membuka halaman ini dari <b>Android</b>. Silakan gunakan
            <b>aplikasi APN Monitoring</b> yang sudah tersedia untuk check-in,
            agar foto &amp; lokasi diverifikasi dengan deteksi anti-palsu yang lengkap.
        </p>

        <a href="{{ url('apk/apn-monitoring.apk') }}" class="btn btn-primary" style="display:block;text-decoration:none;text-align:center">
            Unduh Aplikasi Android (.apk)
        </a>

        <a href="{{ url('dashboard') }}" class="btn btn-soft" style="display:block;text-decoration:none;text-align:center">
            Kembali ke Dashboard
        </a>
    </div>

    <p class="footnote">Butuh bantuan? Hubungi admin aplikasi.</p>
</div>
</body>
</html>
