/*
 * Check-In Lapangan — versi web (fallback iOS / tanpa aplikasi native).
 *
 * Kontrak sama dengan android-app: foto + HMAC(payload) dikirim ke
 * POST /api/absensi/checkin. Bedanya: kamera & GPS memakai API browser,
 * tanda tangan HMAC & SHA-256 memakai Web Crypto API (butuh HTTPS).
 */
(() => {
    'use strict';

    const API = '/api';
    const KEY = {
        token: 'ci_token',
        user: 'ci_user',
        secret: 'ci_secret',
    };

    const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    let token = localStorage.getItem(KEY.token) || '';
    let user = null;
    try {
        user = JSON.parse(localStorage.getItem(KEY.user) || 'null');
    } catch (_) {
        user = null;
    }
    let secret = localStorage.getItem(KEY.secret) || '';

    let rawImage = null;      // ImageBitmap / HTMLImageElement dari kamera/galeri
    let photoBlob = null;     // JPEG final (sudah ada banner) — yang di-hash & di-upload
    let loc = null;           // { lat, lng, accuracy }
    let locAt = 0;
    let busy = false;

    const $ = (id) => document.getElementById(id);

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.content : '';
    }

    /** XSRF-TOKEN cookie (tidak HttpOnly) — cadangan bila meta HTML basi. */
    function csrfCookie() {
        const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]*)/);
        if (!match) return '';
        try {
            return decodeURIComponent(match[1]);
        } catch (_) {
            return match[1];
        }
    }

    /* ------------------------------------------------------------------ */
    /* Util                                                                */
    /* ------------------------------------------------------------------ */

    function setStatus(text, kind) {
        const el = $('status');
        el.textContent = text || '';
        el.className = 'status' + (kind ? ' ' + kind : '');
    }

    function setBusy(state, label) {
        busy = state;
        const btn = $('btnSubmit');
        if (btn) {
            btn.disabled = state;
            btn.textContent = state ? (label || 'Memproses...') : 'Kirim Check-In';
        }
        const overlay = $('busy');
        if (overlay) {
            overlay.classList.toggle('hidden', !state);
            const t = $('busyLabel');
            if (t) t.textContent = label || 'Memproses...';
        }
    }

    function pad(n) {
        return String(n).padStart(2, '0');
    }

    /** Waktu lokal WIB: "dd MMM yyyy HH:mm:ss" (sama seperti banner app Android). */
    function wibDate(date) {
        const d = new Date((date || new Date()).getTime() + 7 * 3600 * 1000);
        return pad(d.getUTCDate()) + ' ' + MONTHS[d.getUTCMonth()] + ' ' + d.getUTCFullYear() + ' ' +
            pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()) + ':' + pad(d.getUTCSeconds());
    }

    /** ISO 8601 + offset WIB: "2026-12-17T10:30:45+07:00" (format yang dikirim Android). */
    function isoWithOffset(date) {
        const d = date || new Date();
        const local = new Date(d.getTime() + 7 * 3600 * 1000);
        return local.getUTCFullYear() + '-' + pad(local.getUTCMonth() + 1) + '-' + pad(local.getUTCDate()) + 'T' +
            pad(local.getUTCHours()) + ':' + pad(local.getUTCMinutes()) + ':' + pad(local.getUTCSeconds()) + '+07:00';
    }

    function hexToBytes(hex) {
        const clean = (hex || '').replace(/[^0-9a-f]/gi, '');
        if (clean.length % 2 !== 0) throw new Error('Secret aplikasi tidak valid.');
        const out = new Uint8Array(clean.length / 2);
        for (let i = 0; i < out.length; i++) out[i] = parseInt(clean.slice(i * 2, i * 2 + 2), 16);
        return out;
    }

    function bytesToHex(buf) {
        return Array.from(new Uint8Array(buf)).map((b) => b.toString(16).padStart(2, '0')).join('');
    }

    async function sha256Hex(blob) {
        if (!window.crypto || !crypto.subtle) throw new Error('Browser tidak mendukung Web Crypto. Buka via HTTPS.');
        return bytesToHex(await crypto.subtle.digest('SHA-256', await blob.arrayBuffer()));
    }

    async function hmacHex(secretHex, text) {
        if (!window.crypto || !crypto.subtle) throw new Error('Browser tidak mendukung Web Crypto. Buka via HTTPS.');
        const key = await crypto.subtle.importKey(
            'raw', hexToBytes(secretHex), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign']
        );
        return bytesToHex(await crypto.subtle.sign('HMAC', key, new TextEncoder().encode(text)));
    }

    /* ------------------------------------------------------------------ */
    /* API                                                                 */
    /* ------------------------------------------------------------------ */

    async function api(path, options) {
        const opts = options || {};
        const method = opts.method || 'GET';
        const headers = {};
        if (token) headers.Authorization = 'Bearer ' + token;

        let body;
        if (opts.form) {
            body = opts.body;
        } else if (opts.body !== undefined) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(opts.body);
        }

        let res;
        try {
            res = await fetch(API + path, { method: method, headers: headers, body: body });
        } catch (_) {
            throw new Error('Tidak bisa terhubung ke server. Periksa koneksi internet.');
        }

        let data = {};
        try {
            data = await res.json();
        } catch (_) {
            /* response bukan JSON */
        }

        if (!res.ok) {
            if (res.status === 401 && path !== '/login') logout(true);
            const errors = data.errors ? Object.values(data.errors).flat().join(', ') : '';
            throw new Error(data.message || errors || 'Request gagal (' + res.status + ')');
        }
        return data;
    }

    /* ------------------------------------------------------------------ */
    /* Auth                                                                */
    /* ------------------------------------------------------------------ */

    function saveSession() {
        localStorage.setItem(KEY.token, token);
        localStorage.setItem(KEY.user, JSON.stringify(user));
        localStorage.setItem(KEY.secret, secret);
    }

    function logout(silent) {
        token = '';
        user = null;
        secret = '';
        localStorage.removeItem(KEY.token);
        localStorage.removeItem(KEY.user);
        localStorage.removeItem(KEY.secret);
        rawImage = null;
        photoBlob = null;
        loc = null;
        $('appScreen').classList.add('hidden');
        $('resultScreen').classList.add('hidden');
        $('loginScreen').classList.remove('hidden');
        $('password').value = '';
        if (!silent) setStatus('Sudah keluar dari akun.', 'ok');
    }

    async function doLogin(e) {
        e.preventDefault();
        const email = $('email').value.trim();
        const password = $('password').value;
        if (!email || !password) {
            showError('Email dan password wajib diisi.');
            return;
        }
        setBusy(true, 'Masuk...');
        try {
            const d = await api('/login', { method: 'POST', body: { email: email, password: password } });
            token = d.access_token;
            user = d.user;
            saveSession();
            const s = await api('/absensi/secret');
            secret = s.checkin_secret;
            saveSession();
            await enterApp();
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    }

    /**
     * Pakai sesi web yang sudah ada (user login lewat halaman utama domain yang
     * sama) untuk mendapat token API + checkin_secret — tanpa isi password lagi.
     * Gagal (401/404) → form login biasa yang dipakai.
     */
    async function tryWebSession() {
        const res = await fetch('/checkin-web/session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-XSRF-TOKEN': csrfCookie(),
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });
        if (!res.ok) {
            if (res.status === 419) {
                setStatus('Token sesi tidak cocok. Muat ulang halaman lalu coba lagi.', 'err');
            } else if (res.status === 401) {
                setStatus('Browser ini belum punya sesi web. Login dulu di halaman utama, lalu klik menu Check-In.', 'err');
            } else {
                setStatus('Gagal membuka sesi web (HTTP ' + res.status + ').', 'err');
            }
            return false;
        }

        let data;
        try {
            data = await res.json();
        } catch (_) {
            return false;
        }
        if (!data.access_token || !data.checkin_secret || !data.user) return false;

        token = data.access_token;
        user = data.user;
        secret = data.checkin_secret;
        saveSession();
        await enterApp();

        return true;
    }

    async function enterApp() {
        $('loginScreen').classList.add('hidden');
        $('resultScreen').classList.add('hidden');
        $('appScreen').classList.remove('hidden');
        $('userName').textContent = user.name || '-';
        $('userMeta').textContent = [user.role, user.kebun || user.distrik].filter(Boolean).join(' • ');
        setStatus('');
        try {
            const d = await api('/absensi/kunjungan');
            renderKunjungan(d.data || []);
        } catch (err) {
            showError('Gagal memuat titik kunjungan: ' + err.message);
        }
    }

    function renderKunjungan(rows) {
        const sel = $('kunjungan');
        sel.innerHTML = '';
        const first = document.createElement('option');
        first.value = '';
        first.textContent = 'Check-in biasa (tanpa titik kunjungan)';
        sel.appendChild(first);
        rows.forEach((r) => {
            const o = document.createElement('option');
            o.value = r.id;
            const extra = [r.kebun, r.objek].filter(Boolean).join(' • ');
            o.textContent = r.name + (extra ? ' — ' + extra : '');
            sel.appendChild(o);
        });
    }

    /* ------------------------------------------------------------------ */
    /* GPS                                                                 */
    /* ------------------------------------------------------------------ */

    function getLocation() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Browser tidak mendukung GPS.'));
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => resolve({
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                    time: pos.timestamp,
                }),
                (err) => {
                    const messages = {
                        1: 'Izin lokasi ditolak. Aktifkan di Settings → Safari → Location.',
                        2: 'Lokasi belum tersedia. Pindah ke area terbuka lalu coba lagi.',
                        3: 'Waktu pencarian GPS habis. Coba lagi.',
                    };
                    reject(new Error(messages[err.code] || 'Gagal membaca lokasi.'));
                },
                { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 }
            );
        });
    }

    function updateLocText() {
        const el = $('locText');
        if (!loc) {
            el.textContent = 'Lokasi belum diambil';
            el.className = '';
            return;
        }
        el.textContent = loc.lat.toFixed(6) + ', ' + loc.lng.toFixed(6) + '  (±' + Math.round(loc.accuracy) + ' m)';
        el.className = 'ok';
    }

    async function ensureLocation(force) {
        if (!force && loc && Date.now() - locAt < 120000) return loc;
        loc = await getLocation();
        locAt = Date.now();
        updateLocText();
        return loc;
    }

    /* ------------------------------------------------------------------ */
    /* Foto & banner                                                       */
    /* ------------------------------------------------------------------ */

    async function loadImage(file) {
        if (window.createImageBitmap) {
            try {
                return await createImageBitmap(file);
            } catch (_) {
                /* fallback di bawah */
            }
        }
        return await new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => resolve(img);
            img.onerror = () => reject(new Error('File gambar tidak bisa dibaca.'));
            img.src = URL.createObjectURL(file);
        });
    }

    function imageSize(img) {
        if (typeof img.width === 'number' && img.width > 0) return [img.width, img.height];
        return [img.naturalWidth, img.naturalHeight];
    }

    // Logo APN — sama dengan R.drawable.apn_logo di android-app.
    const LOGO_URL = '/ci-web/apn_logo.png';
    let logoImage = null;
    let logoTried = false;

    function loadLogo() {
        if (logoTried) return Promise.resolve(logoImage);
        logoTried = true;
        return new Promise((resolve) => {
            const img = new Image();
            img.onload = () => { logoImage = img; resolve(img); };
            img.onerror = () => { logoImage = null; resolve(null); };
            img.src = LOGO_URL;
        });
    }

    function wrapText(ctx, text, maxWidth, maxLines) {
        const words = String(text || '-').trim().split(/\s+/);
        const lines = [];
        let current = '';
        for (const word of words) {
            const trial = current ? current + ' ' + word : word;
            if (ctx.measureText(trial).width > maxWidth && current) {
                lines.push(current);
                current = word;
                if (lines.length >= maxLines) break;
            } else {
                current = trial;
            }
        }
        if (current && lines.length < maxLines) lines.push(current);
        return lines.length ? lines : ['-'];
    }

    /**
     * Template identik dengan framePhoto() di Android:
     * logo APN kiri-atas + banner bawah (jam kuning, keterangan kuning,
     * alamat putih 2 baris, koordinat putih).
     */
    async function renderCanvas(img, banner) {
        const size = imageSize(img);
        if (!size[0] || !size[1]) throw new Error('Ukuran gambar tidak valid.');
        const max = 1600;
        const scale = Math.min(1, max / Math.max(size[0], size[1]));
        const w = Math.max(1, Math.round(size[0] * scale));
        const h = Math.max(1, Math.round(size[1] * scale));

        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(img, 0, 0, w, h);

        if (!banner) return canvas; // pratinjau = foto mentah

        // --- Logo APN kiri-atas (lebar ~28% foto) ---
        const logo = await loadLogo();
        if (logo && logo.width > 0) {
            const targetW = Math.round(w * 0.28);
            const targetH = Math.round(logo.height * (targetW / logo.width));
            const margin = Math.round(w * 0.03);
            ctx.drawImage(logo, margin, margin, targetW, targetH);
        }

        // --- Banner bawah ---
        const datePx = Math.max(w / 26, 20);
        const smallPx = Math.max(datePx * 0.6, 13);
        const pad = datePx * 0.8;
        const maxW = w - pad * 2;

        ctx.font = smallPx + 'px sans-serif';
        const addrLines = wrapText(ctx, banner.addr || '-', maxW, 2);
        ctx.font = 'bold ' + smallPx + 'px sans-serif';
        const ketLines = banner.ket ? wrapText(ctx, banner.ket, maxW, 2) : [];

        const lineH = smallPx * 1.25;
        const barH = Math.ceil(pad * 2 + datePx * 1.2 + lineH * (addrLines.length + ketLines.length + 1));

        ctx.fillStyle = '#000000';
        ctx.fillRect(0, h - barH, w, barH);

        ctx.textBaseline = 'alphabetic';
        let y = h - barH + pad + datePx;
        ctx.fillStyle = '#ffd54f';
        ctx.font = 'bold ' + datePx + 'px sans-serif';
        ctx.fillText(banner.date, pad, y, maxW);

        y += datePx * 0.6;
        ctx.font = 'bold ' + smallPx + 'px sans-serif';
        ketLines.forEach((line) => {
            y += lineH;
            ctx.fillText(line, pad, y, maxW);
        });

        ctx.font = smallPx + 'px sans-serif';
        ctx.fillStyle = '#ffffff';
        addrLines.forEach((line) => {
            y += lineH;
            ctx.fillText(line, pad, y, maxW);
        });
        y += lineH;
        ctx.fillText(banner.coord, pad, y, maxW);

        return canvas;
    }

    function canvasToBlob(canvas) {
        return new Promise((resolve, reject) => {
            canvas.toBlob((blob) => {
                if (blob) resolve(blob);
                else reject(new Error('Gagal mengubah foto ke JPEG.'));
            }, 'image/jpeg', 0.85);
        });
    }

    async function onPhoto(e) {
        const file = e.target.files && e.target.files[0];
        if (!file) return;
        setBusy(true, 'Menyiapkan foto...');
        try {
            if (rawImage && typeof rawImage.close === 'function') rawImage.close();
            rawImage = await loadImage(file);
            const preview = await canvasToBlob(await renderCanvas(rawImage, null));
            $('preview').src = URL.createObjectURL(preview);
            $('previewWrap').classList.remove('hidden');
            $('photoName').textContent = file.name;
            photoBlob = null;
            setStatus('Foto siap. Tekan "Kirim Check-In".', 'ok');
        } catch (err) {
            showError('Gagal memproses foto: ' + err.message);
        } finally {
            setBusy(false);
        }
    }

    async function reverseGeocode(lat, lng) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 4000);
        try {
            const url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=16&lat=' +
                encodeURIComponent(lat) + '&lon=' + encodeURIComponent(lng);
            const r = await fetch(url, { signal: controller.signal });
            if (!r.ok) return '';
            const d = await r.json();
            return String(d.display_name || '').slice(0, 500);
        } catch (_) {
            return '';
        } finally {
            clearTimeout(timer);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Submit                                                              */
    /* ------------------------------------------------------------------ */

    function showError(msg) {
        setStatus(msg, 'err');
    }

    function showResult(res) {
        const badge = $('resultStatus');
        badge.textContent = res.status;
        badge.className = 'badge ' + (res.status === 'VALID' ? 'valid' : res.status === 'PALSU' ? 'fake' : 'invalid');
        $('resultId').textContent = res.checkin_id;
        $('resultImg').src = res.photo_url;
        $('validateLink').href = res.validate_url;
        $('downloadLink').href = res.photo_url;

        const list = $('resultFailures');
        list.innerHTML = '';
        (res.failures || []).forEach((msg) => {
            const li = document.createElement('li');
            li.textContent = msg;
            list.appendChild(li);
        });
        $('resultFailuresWrap').classList.toggle('hidden', !(res.failures || []).length);

        $('appScreen').classList.add('hidden');
        $('resultScreen').classList.remove('hidden');
        setStatus('');
    }

    async function doSubmit(e) {
        e.preventDefault();
        if (busy) return;
        if (!rawImage) {
            showError('Ambil foto terlebih dahulu.');
            return;
        }
        if (!secret) {
            showError('Secret aplikasi belum tersedia. Keluar lalu masuk kembali.');
            return;
        }

        setBusy(true, 'Mengirim check-in...');
        try {
            const curLoc = await ensureLocation(false);
            const keterangan = $('keterangan').value.trim();
            const kunjunganId = $('kunjungan').value || '';

            const alamat = await reverseGeocode(curLoc.lat, curLoc.lng);
            const banner = {
                date: wibDate(),
                coord: curLoc.lat.toFixed(6) + ', ' + curLoc.lng.toFixed(6),
                ket: keterangan,
                addr: alamat,
            };

            // Foto final dibangun SETELAH lokasi final → tulisan koordinat di
            // banner selalu sama dengan koordinat yang dikirim & di-hash.
            photoBlob = await canvasToBlob(await renderCanvas(rawImage, banner));
            const imageHash = await sha256Hex(photoBlob);
            const ts = isoWithOffset();

            const payloadObj = {
                user_id: Number(user.id),
                timestamp: ts,
                lat: curLoc.lat,
                lng: curLoc.lng,
                accuracy: curLoc.accuracy,
                image_hash: imageHash,
                framed: true,
                banner_date: banner.date,
                banner_ket: keterangan,
                banner_addr: banner.addr || null,
                banner_coord: banner.coord,
                mock: false,
                dev_mode: false,
                front: false,
                rooted: false,
                xposed: false,
                source: 'web-ios',
                offline: false,
            };
            const payloadJson = JSON.stringify(payloadObj);
            const hmac = await hmacHex(secret, payloadJson);

            const fd = new FormData();
            fd.append('photo', photoBlob, 'checkin.jpg');
            fd.append('latitude', String(curLoc.lat));
            fd.append('longitude', String(curLoc.lng));
            fd.append('accuracy', String(curLoc.accuracy));
            fd.append('client_timestamp', ts);
            fd.append('payload', payloadJson);
            fd.append('hmac', hmac);
            if (keterangan) fd.append('checkin_keterangan', keterangan);
            if (banner.addr) fd.append('address', banner.addr);
            if (kunjunganId) fd.append('kunjungan_id', kunjunganId);
            if (user.distrik_id) fd.append('distrik_id', String(user.distrik_id));
            if (user.kebun_id) fd.append('kebun_id', String(user.kebun_id));

            const res = await api('/absensi/checkin', { method: 'POST', body: fd, form: true });
            showResult(res);
        } catch (err) {
            showError(err.message);
        } finally {
            setBusy(false);
        }
    }

    function checkInAgain() {
        rawImage = null;
        photoBlob = null;
        $('photoInput').value = '';
        $('previewWrap').classList.add('hidden');
        $('photoName').textContent = '';
        $('keterangan').value = '';
        $('resultScreen').classList.add('hidden');
        $('appScreen').classList.remove('hidden');
        setStatus('');
    }

    /* ------------------------------------------------------------------ */
    /* Init                                                                */
    /* ------------------------------------------------------------------ */

    document.addEventListener('DOMContentLoaded', async () => {
        $('loginForm').addEventListener('submit', doLogin);
        $('formCheckin').addEventListener('submit', doSubmit);
        $('photoInput').addEventListener('change', onPhoto);
        $('btnLogout').addEventListener('click', () => logout(false));
        $('btnAgain').addEventListener('click', checkInAgain);
        $('btnLoc').addEventListener('click', async () => {
            setBusy(true, 'Mencari lokasi GPS...');
            try {
                await ensureLocation(true);
                setStatus('Lokasi diperbarui.', 'ok');
            } catch (err) {
                showError(err.message);
            } finally {
                setBusy(false);
            }
        });
        updateLocText();

        setBusy(true, 'Menyiapkan sesi...');
        try {
            let ready = false;

            // 1. Sesi tersimpan di HP (PWA / sudah pernah login di aplikasi ini).
            if (token && user && secret) {
                try {
                    await api('/me');
                    await enterApp();
                    ready = true;
                } catch (_) {
                    logout(true);
                }
            }

            // 2. Belum punya token — coba pakai sesi web domain yang sama.
            if (! ready) {
                try {
                    ready = await tryWebSession();
                } catch (_) {
                    // tidak ada sesi web → pakai form login
                }
            }

            if (! ready) {
                $('loginScreen').classList.remove('hidden');
            }
        } finally {
            setBusy(false);
        }
    });
})();
