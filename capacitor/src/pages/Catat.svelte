<script>
  import { Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { Camera, CameraResultType, CameraSource } from "@capacitor/camera";
  import { apiConfig, apiFetch, apiUrl } from "../js/api.js";
  import KebunSearch from "../components/KebunSearch.svelte";
  import apnLogo from "../assets/icon.jpg";

  let kebun = [], kebunQ = "", kebunOpen = false, comboEl, inputEl;
  let form = {
    masalah_id_kebun: "", kebun_nama: "", masalah_tanggal: new Date().toISOString().slice(0, 10),
    masalah_status: "open", masalah_permasalahan: "", masalah_kondisi: "",
    masalah_dampak: "", masalah_penyebab: "", masalah_rtl: "", foto_ket: "", masalah_link: "",
  };
  let foto = null, fotoPrev = "", dokumens = [], msg = "", busy = false, ok = false, composing = false, showMore = false;
  let token = "", fileFoto, fileDok;
  apiConfig.subscribe((v) => (token = v.token || ""));
  const statusOpts = [["open", "Terbuka"], ["proses", "Diproses"], ["selesai", "Selesai"]];

  onMount(async () => {
    document.addEventListener("click", klikLuar);
    try {
      const d = await apiFetch("/masalah/kebun-options");
      kebun = d?.data ?? [];
    } catch { msg = "Gagal memuat daftar kebun — cek koneksi."; }
    return () => document.removeEventListener("click", klikLuar);
  });

  $: kebunShown = kebun.filter((k) => !kebunQ || labelK(k).toLowerCase().includes(kebunQ.toLowerCase())).slice(0, 30);
  function labelK(k) { const nm = k.nama || k.name || "—"; return k.distrik ? nm + " - " + k.distrik : nm; }
  function pilihKebun(k) {
    form.masalah_id_kebun = k.id; form.kebun_nama = k.nama || k.name; kebunQ = labelK(k); kebunOpen = false;
    inputEl?.blur();
  }
  function klikLuar(e) { if (comboEl && !comboEl.contains(e.target)) kebunOpen = false; }

  function loadImg(src) {
    return new Promise((res, rej) => { const i = new Image(); i.onload = () => res(i); i.onerror = rej; i.src = src; });
  }
  function stampNow() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, "0");
    return `${p(d.getDate())}/${p(d.getMonth() + 1)}/${d.getFullYear()} ${p(d.getHours())}:${p(d.getMinutes())}:${p(d.getSeconds())}`;
  }
  // Kecilkan gambar agar sisi terpanjang <= maxDim (server menolak >2000px)
  function downscale(img, maxDim) {
    const s = Math.min(1, maxDim / Math.max(img.naturalWidth, img.naturalHeight));
    const w = Math.round(img.naturalWidth * s), h = Math.round(img.naturalHeight * s);
    const c = document.createElement("canvas");
    c.width = w; c.height = h;
    c.getContext("2d").drawImage(img, 0, 0, w, h);
    return { canvas: c, w, h };
  }
  // Template stempel: foto + banner logo PalmTrack (emblem saja) + waktu + keterangan (ala TimeMark)
  async function timemark(dataUrl, ket) {
    const [photo, logo] = await Promise.all([loadImg(dataUrl), loadImg(apnLogo)]);
    // foto dibatasi max 1600px agar lolos validasi server 2000x2000
    const fit = downscale(photo, 1600);
    const W = fit.w;
    const bandH = 190;
    const totalH = fit.h + bandH > 1900 ? 1900 : fit.h + bandH;
    const ph = totalH - bandH; // tinggi area foto (dipangkas bila kepanjangan)
    const c = document.createElement("canvas");
    c.width = W; c.height = totalH;
    const x = c.getContext("2d");
    x.drawImage(fit.canvas, 0, 0, W, ph);
    x.fillStyle = "#0c180f"; x.fillRect(0, ph, W, bandH);
    x.fillStyle = "#cb3443"; x.fillRect(0, ph, W, 8);
    // emblem logo saja (potong teks PalmTrack di bawah agar tidak kepotong)
    const lw = logo.naturalWidth, lh = logo.naturalHeight;
    const sx = lw * 0.05, sy = lh * 0.08, sw = lw * 0.9;
    const LS = 132;
    x.fillStyle = "#ffffff";
    x.fillRect(24, ph + (bandH - LS) / 2, LS, LS);
    x.drawImage(logo, sx, sy, sw, sw, 24, ph + (bandH - LS) / 2, LS, LS);
    // teks
    x.fillStyle = "#ffffff"; x.font = "700 44px 'Space Grotesk', sans-serif";
    x.fillText(stampNow(), 180, ph + 78);
    x.fillStyle = "#badec4"; x.font = "400 34px Geist, sans-serif";
    const words = (ket || "-").split(" ");
    let lines = [""], li = 0;
    for (const w of words) {
      if ((lines[li] + " " + w).trim().length > 40) { lines.push(w); li++; if (li > 1) break; }
      else lines[li] = (lines[li] + " " + w).trim();
    }
    lines.slice(0, 2).forEach((ln, i) => x.fillText(ln.slice(0, 40), 180, ph + 122 + i * 40));
    const blob = await new Promise((r) => c.toBlob(r, "image/jpeg", 0.82));
    return { blob, url: URL.createObjectURL(blob) };
  }

  async function fotoLangsung(source) {
    composing = true; msg = "";
    try {
      const p = await Camera.getPhoto({ quality: 90, resultType: CameraResultType.DataUrl, source, correctOrientation: true });
      await pakaiFoto(p.dataUrl);
    } catch {
      // fallback: input file biasa (browser / izin ditolak)
      (source === CameraSource.Photos ? fileDokGaleri : fileFoto).click();
      composing = false;
    }
  }
  let fileDokGaleri;
  async function pakaiFoto(dataUrl) {
    composing = true;
    try {
      const ket = form.foto_ket.trim() || form.masalah_permasalahan.trim() || form.kebun_nama || "Kondisi lapangan";
      const { blob, url } = await timemark(dataUrl, ket);
      foto = new File([blob], "timemark-" + Date.now() + ".jpg", { type: "image/jpeg" });
      if (fotoPrev.startsWith("blob:")) URL.revokeObjectURL(fotoPrev);
      fotoPrev = url;
      msg = "✓ Foto distempel logo + waktu + keterangan.";
    } catch { msg = "Gagal memproses foto."; }
    composing = false;
  }
  function fotoDariFile(e) {
    const f = e.target.files?.[0];
    if (!f) return;
    const r = new FileReader();
    r.onload = () => pakaiFoto(r.result);
    r.readAsDataURL(f);
  }
  function pickDok(e) {
    const files = Array.from(e.target.files || []);
    // gabung dengan yang sudah dipilih, hindari duplikat nama+ukuran
    for (const f of files) {
      if (!dokumens.some((d) => d.name === f.name && d.size === f.size)) dokumens.push(f);
    }
    dokumens = dokumens;
    // kompres gambar pendukung >1920px agar lolos validasi server
    dokumens.forEach((f, i) => {
      if (/^image\/(jpeg|png|webp)$/.test(f.type || "")) {
        const r = new FileReader();
        r.onload = async () => {
          try {
            const img = await loadImg(r.result);
            if (Math.max(img.naturalWidth, img.naturalHeight) > 1920) {
              const d = downscale(img, 1920);
              const b = await new Promise((res) => d.canvas.toBlob(res, "image/jpeg", 0.82));
              dokumens[i] = new File([b], f.name.replace(/\.\w+$/, "") + ".jpg", { type: "image/jpeg" });
              dokumens = dokumens;
            }
          } catch {}
        };
        r.readAsDataURL(f);
      }
    });
  }
  function hapusDok(i) { dokumens.splice(i, 1); dokumens = dokumens; }

  async function submit() {
    if (!form.masalah_id_kebun) { msg = "Pilih lokasi kebun dulu."; return; }
    if (!form.masalah_permasalahan.trim()) { msg = "Isi permasalahan dulu."; return; }
    busy = true; msg = ""; ok = false;
    try {
      const fd = new FormData();
      ["masalah_id_kebun", "masalah_tanggal", "masalah_status", "masalah_permasalahan", "masalah_kondisi", "masalah_dampak", "masalah_penyebab", "masalah_rtl", "masalah_link"].forEach((k) => fd.append(k, form[k]));
      if (foto) fd.append("masalah_file", foto);
      dokumens.forEach((d) => fd.append("masalah_dokumen[]", d));
      const res = await fetch(apiUrl("/masalah"), {
        method: "POST",
        headers: { Accept: "application/json", Authorization: "Bearer " + token },
        body: fd,
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw { status: res.status, data };
      ok = true;
      msg = "✓ Laporan #" + (data?.data?.id ?? "?") + " tersimpan.";
      form = { ...form, masalah_permasalahan: "", masalah_kondisi: "", masalah_dampak: "", masalah_penyebab: "", masalah_rtl: "", foto_ket: "", masalah_link: "" };
      foto = null; fotoPrev = ""; dokumens = [];
    } catch (e) {
      const errs = e.data?.errors ? Object.values(e.data.errors).flat().join(" ") : "";
      msg = "Gagal menyimpan: " + (errs || e.data?.message || "koneksi bermasalah.");
    }
    busy = false;
  }
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
    <KebunSearch />
  </div>
  <div class="pt-wrap">
    <section>
      <h2 class="pt-h2">Wajib Diisi</h2>
      <div class="pt-card" style="margin-top:12px">
        <div class="combo" bind:this={comboEl}>
          <label class="f-label" for="ct-kebun">Lokasi Kebun *</label>
          <div class="combo-box">
            <span class="material-symbols-outlined">search</span>
            <input id="ct-kebun" class="f-input" placeholder="Ketik untuk mencari kebun…" bind:value={kebunQ} bind:this={inputEl} on:focus={() => (kebunOpen = true)} on:input={() => { kebunOpen = true; form.masalah_id_kebun = ""; form.kebun_nama = ""; }} autocomplete="off" />
          </div>
          {#if kebunOpen}
            <div class="combo-list">
              {#each kebunShown as k}
                <button type="button" class:sel={String(k.id) === String(form.masalah_id_kebun)} on:mousedown|preventDefault={() => pilihKebun(k)}>{labelK(k)}</button>
              {:else}
                <div class="combo-empty">Tidak ditemukan. Coba kata kunci lain.</div>
              {/each}
            </div>
          {/if}
          {#if form.kebun_nama}<p class="f-hint">✓ {form.kebun_nama}</p>{/if}
        </div>
        <div style="margin-top:12px">
          <label class="f-label" for="ct-masalah">Permasalahan *</label>
          <textarea id="ct-masalah" class="f-input" rows="3" bind:value={form.masalah_permasalahan} placeholder="cth: Pertemuan dengan Manager KSK dalam rangka tindak lanjut hasil kunjungan Bpk RHO"></textarea>
        </div>
      </div>
    </section>

    <section>
      <h2 class="pt-h2">Foto Lapangan</h2>
      <div class="pt-card" style="margin-top:12px">
        {#if fotoPrev}
          <img src={fotoPrev} alt="foto stempel" class="f-preview" />
          <p class="f-hint">Sudah distempel: logo + waktu + keterangan.</p>
        {:else}
          <div class="foto-empty"><span class="material-symbols-outlined">photo_camera</span><p>Belum ada foto. Ambil langsung via kamera.</p></div>
        {/if}
        <div class="f-row">
          <button class="btn-cam" on:click={() => fotoLangsung("CAMERA")} disabled={composing}><span class="material-symbols-outlined">photo_camera</span>{composing ? "…" : "Kamera"}</button>
          <button class="btn-gal" on:click={() => fotoLangsung("PHOTOS")} disabled={composing}><span class="material-symbols-outlined">photo_library</span>Galeri</button>
        </div>
        <input bind:this={fileFoto} type="file" accept="image/*" capture="environment" hidden on:change={fotoDariFile} />
        <input bind:this={fileDokGaleri} type="file" accept="image/*" hidden on:change={fotoDariFile} />
      </div>
    </section>

    <button class="btn-more" on:click={() => (showMore = !showMore)}>{showMore ? "Sembunyikan detail tambahan ▲" : "＋ Detail Tambahan (opsional) ▼"}</button>

    {#if showMore}
    <section>
      <h2 class="pt-h2">Detail Tambahan</h2>
      <div class="pt-card" style="margin-top:12px">
        <div class="f-row">
          <div>
            <label class="f-label" for="ct-tgl">Tanggal</label>
            <input id="ct-tgl" class="f-input" type="date" bind:value={form.masalah_tanggal} />
          </div>
          <div>
            <label class="f-label" for="ct-st">Status</label>
            <select id="ct-st" class="f-input" bind:value={form.masalah_status}>
              {#each statusOpts as [v, l]}<option value={v}>{l}</option>{/each}
            </select>
          </div>
        </div>
        <div style="margin-top:10px">
          <label class="f-label" for="ct-ket">Keterangan Foto (tertulis di stempel)</label>
          <input id="ct-ket" class="f-input" bind:value={form.foto_ket} placeholder="cth: Jalan putus Blok A-12" />
        </div>
        <div style="margin-top:10px">
          <label class="f-label" for="ct-dok">Dokumen Pendukung (bisa banyak)</label>
          <input id="ct-dok" class="f-input" type="file" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" on:change={pickDok} />
          {#if dokumens.length}
            <div class="dok-list">
              {#each dokumens as d, i}
                <div class="dok-item">
                  <span class="material-symbols-outlined">description</span>
                  <span class="dok-name">{d.name}</span>
                  <button type="button" class="dok-del" on:click={() => hapusDok(i)} aria-label="Hapus {d.name}">✕</button>
                </div>
              {/each}
            </div>
          {/if}
          <p class="f-hint">BA/notulen PDF, Word, Excel, gambar — pilih sekaligus banyak (maks 10MB per file)</p>
        </div>
      </div>
    </section>

    <section>
      <h2 class="pt-h2">Isi Laporan (opsional)</h2>
      <div class="pt-card" style="margin-top:12px">
        <div>
          <label class="f-label" for="ct-link">Tautan Dokumen (Google Drive)</label>
          <textarea id="ct-link" class="f-input" rows="2" bind:value={form.masalah_link} placeholder="Tempel link softcopy, satu baris satu link"></textarea>
          <p class="f-hint">Untuk dokumen yang hanya ada sebagai link (Google Drive, dsb.)</p>
        </div>
        <div>
          <label class="f-label" for="ct-kondisi">Kondisi Saat Ini</label>
          <textarea id="ct-kondisi" class="f-input" rows="2" bind:value={form.masalah_kondisi}></textarea>
        </div>
        <div>
          <label class="f-label" for="ct-dampak">Dampak</label>
          <textarea id="ct-dampak" class="f-input" rows="2" bind:value={form.masalah_dampak}></textarea>
        </div>
        <div>
          <label class="f-label" for="ct-sebab">Penyebab</label>
          <textarea id="ct-sebab" class="f-input" rows="2" bind:value={form.masalah_penyebab}></textarea>
        </div>
        <div>
          <label class="f-label" for="ct-rtl">Action</label>
          <textarea id="ct-rtl" class="f-input" rows="2" bind:value={form.masalah_rtl} placeholder="cth: pihak KSK akan mengusulkan kenaikan harga panen Rp 250/kg dari 160"></textarea>
        </div>
      </div>
    </section>
    {/if}

    {#if msg}<div class={ok ? "notice ok-box" : "notice"}>{msg}</div>{/if}
    <button class="btn-submit" on:click={submit} disabled={busy}>{busy ? "Menyimpan…" : "Simpan Laporan"}</button>
  </div>
</Page>

<style>
  .f-label { display: block; font-size: 13px; font-weight: 700; color: #21452b; margin-bottom: 6px; }
  .f-input { width: 100%; box-sizing: border-box; min-height: 52px; border: 1px solid #d3c5ce; border-radius: 12px; padding: 12px 14px; font-size: 15px; font-family: "Geist", sans-serif; background: #fff; color: #140f13; }
  textarea.f-input { min-height: 0; resize: vertical; }
  .f-input:focus { outline: 2px solid #326740; border-color: #326740; }
  .f-row { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; }
  .f-hint { margin: 6px 0 0; font-size: 12px; color: #74586a; }
  .f-preview { width: 100%; max-height: 320px; object-fit: cover; border-radius: 12px; }
  .foto-empty { border: 2px dashed #d3c5ce; border-radius: 14px; padding: 22px; text-align: center; color: #74586a; }
  .foto-empty .material-symbols-outlined { font-size: 40px; }
  .foto-empty p { margin: 8px 0 0; font-size: 13px; }
  .combo { position: relative; }
  .combo-box { position: relative; }
  .combo-box .material-symbols-outlined { position: absolute; left: 13px; top: 14px; color: #74586a; }
  .combo-box .f-input { padding-left: 44px; }
  .combo-list { max-height: 220px; overflow-y: auto; border: 1px solid #d3c5ce; border-radius: 12px; margin-top: 6px; background: #fff; }
  .combo-list button { display: block; width: 100%; text-align: left; background: none; border: none; border-bottom: 1px solid #f4f0f3; padding: 13px 14px; font-size: 14px; cursor: pointer; color: #140f13; }
  .combo-list button.sel { background: #eef7f0; font-weight: 700; color: #21452b; }
  .combo-empty { padding: 14px; font-size: 13px; color: #74586a; }
  .btn-cam, .btn-gal { min-height: 52px; border-radius: 12px; font-weight: 700; font-size: 15px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
  .btn-cam { background: #428a55; color: #fff; border: none; }
  .btn-gal { background: #fff; color: #21452b; border: 1px solid #d3c5ce; }
  .btn-submit { width: 100%; min-height: 54px; border: none; border-radius: 14px; background: #428a55; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; box-shadow: 0 8px 18px rgba(66,138,85,.35); }
  .btn-submit:disabled { opacity: .6; }
  .ok-box { background: #eef7f0 !important; color: #21452b !important; border-color: #badec4 !important; }
  .dok-list { display: flex; flex-direction: column; gap: 6px; margin-top: 8px; }
  .dok-item { display: flex; align-items: center; gap: 8px; background: #f4f0f3; border: 1px solid #e9e2e7; border-radius: 10px; padding: 8px 10px; font-size: 13px; }
  .dok-item .material-symbols-outlined { color: #428a55; font-size: 20px; }
  .dok-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #140f13; }
  .btn-more { width: 100%; min-height: 50px; border-radius: 14px; border: 1px dashed #428a55; background: #eef7f0; color: #21452b; font-weight: 700; font-size: 14px; cursor: pointer; }
  .dok-del { width: 28px; height: 28px; border-radius: 50%; border: 1px solid #eaaeb4; background: #faebec; color: #a22a36; cursor: pointer; font-size: 13px; }
</style>
