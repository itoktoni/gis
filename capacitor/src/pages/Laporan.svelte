<script>
  import { Page } from "framework7-svelte";
  import { onMount, onDestroy } from "svelte";
  import { Camera, CameraResultType, CameraSource } from "@capacitor/camera";
  import { apiFetch, hostFix, laporanFilter, laporanOpen, currentUserId, currentTab } from "../js/api.js";
  import KebunSearch from "../components/KebunSearch.svelte";
  let rows = [], q = "", f = "all", offline = false, openId = null, msg = "";
  let sharingId = null;
  function teksLaporan(c) {
    const L = [];
    L.push("*Laporan Kebun* #" + c.id);
    if (c.kebun) L.push("Kebun: " + c.kebun);
    if (c.tanggal) L.push("Tanggal: " + c.tanggal);
    L.push("");
    L.push(c.permasalahan || "-");
    if (c.kondisi) L.push("Kondisi: " + c.kondisi);
    if (c.dampak) L.push("Dampak: " + c.dampak);
    if (c.penyebab) L.push("Penyebab: " + c.penyebab);
    if (c.rtl) L.push("Tindak lanjut: " + c.rtl);
    return L.join("\n");
  }
  function sumberFoto(c) {
    // Kumpulkan semua kandidat URL foto, coba satu per satu.
    const out = [];
    const push = (u) => { if (u && !out.includes(u)) out.push(u); };
    push(c.file_url); push(c.file_src);
    (c.dokumen_urls || []).forEach(push);
    (c.dokumen_srcs || []).forEach(push);
    // Samakan host dengan API (lihat hostFix) — URL dari APP_URL belum tentu dikenal HP.
    return out.map((u) => https(hostFix(u)));
  }
  async function bagikan(c) {
    sharingId = c.id; msg = "";
    const text = teksLaporan(c);
    try {
      // Coba share file + teks (gambar ikut terkirim). Fallback: teks via wa.me.
      let files = [], fotoOk = false, fotoErr = "";
      for (const src of sumberFoto(c)) {
        try {
          const r = await fetch(src);
          if (!r.ok) { fotoErr = "HTTP " + r.status; continue; }
          const b = await r.blob();
          if (b && b.size > 0) {
            const ext = (b.type || "").includes("png") ? "png" : "jpg";
            files = [new File([b], "laporan-" + c.id + "." + ext, { type: b.type || "image/jpeg" })];
            fotoOk = true;
            break;
          } else { fotoErr = "file kosong"; }
        } catch (e) { fotoErr = "jaringan/sertifikat"; }
      }
      if (files.length && navigator.canShare && navigator.canShare({ files })) {
        await navigator.share({ title: "Laporan #" + c.id, text, files });
      } else if (navigator.share && !files.length && !sumberFoto(c).length) {
        await navigator.share({ title: "Laporan #" + c.id, text });
      } else if (!files.length) {
        window.open("https://wa.me/?text=" + encodeURIComponent(text), "_blank");
        msg = sumberFoto(c).length
          ? "Foto gagal diunduh (" + fotoErr + ") — hanya teks yang dibuka di WhatsApp."
          : "Laporan ini tidak punya foto — hanya teks yang dibuka di WhatsApp.";
      } else {
        window.open("https://wa.me/?text=" + encodeURIComponent(text), "_blank");
        msg = "Perangkat tidak mendukung kirim gambar — hanya teks yang dibuka di WhatsApp.";
      }
      if (fotoOk && !msg) msg = "✓ Teks + foto dibagikan.";
    } catch (e) {
      if (e && e.name !== "AbortError") msg = "Gagal membagikan.";
    }
    sharingId = null;
  }
  let myId = null, editId = null, edit = {}, tambahId = null;
  let tIsi = "", tLink = "", tFoto = null, tFotoPrev = "", tFotoInput = null;
  let imgFail = {};
  // file_url (storage langsung) lebih dulu — file_src butuh deploy force-https di server
  function imgSrc(c) { return https(c.file_url || c.file_src || ""); }
  function foto(c) { return imgFail[c.id] ? "" : (imgFail[c.id + "_s"] && c.file_src ? https(c.file_src) : imgSrc(c)); }
  function https(u) { return u && u.indexOf("http://") === 0 ? u.replace("http://", "https://") : u; }
  function imgErr(c) {
    // coba URL satunya dulu, kalau dua-duanya gagal tandai rusak
    if (c.file_src && !imgFail[c.id + "_s"]) { imgFail[c.id + "_s"] = true; }
    else imgFail[c.id] = true;
  }
  function go(t) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: t })); }
  async function load() {
    try {
      const d = await apiFetch("/masalah");
      const l = d?.data ?? [];
      rows = Array.isArray(l) ? l : [];
      if (!rows.length) throw 0;
    } catch {
      offline = true;
      rows = [
        { id: 1, tanggal: "2026-12-04", kebun: "TEST Kebun Sawit A", permasalahan: "Pertemuan dengan Manager KSK tindak lanjut kunjungan Bpk RHO", kondisi: "Jalan utama terputus", dampak: "Truk antre 14 jam", penyebab: "Banjir", rtl: "Kenaikan harga panen Rp 250/kg", status: "open", status_label: "Terbuka", file_url: null, dokumen_urls: [], komentar: [] },
      ];
    }
  }
  onMount(async () => {
    myId = currentUserId();
    onDestroy(() => { if (window.__ptBack === backHandler) window.__ptBack = null; });
    const unsub = laporanFilter.subscribe((v) => { if (v) f = v; });
    unsub();
    laporanFilter.set("all");
    const unsub2 = laporanOpen.subscribe((v) => { if (v) openId = v; });
    unsub2();
    laporanOpen.set(null);
    await load();
    const h = async () => {
      let t; currentTab.subscribe((v) => (t = v))();
      if (t === "laporan") { try { await load(); } finally { window.dispatchEvent(new CustomEvent("pt:refreshed")); } }
    };
    window.addEventListener("pt:refresh", h);
    onDestroy(() => window.removeEventListener("pt:refresh", h));
  });
  $: shown = rows.filter((c) => (f === "all" || (f === "urgent" ? c.status !== "selesai" : c.status === "selesai")) && (!q || (c.permasalahan + " " + (c.kebun || "") + " #" + c.id).toLowerCase().includes(q.toLowerCase())));
  $: isOwner = (c) => !c.created_by || String(c.created_by) === String(myId);
  function badge(c) { return c.status === "selesai" ? ["b-ok", "check_circle", c.status_label || "Selesai"] : c.status === "proses" ? ["b-warn", "autorenew", c.status_label || "Diproses"] : ["b-red", "error", c.status_label || "Terbuka"]; }
  function backHandler() {
    if (editId) { editId = null; return true; }
    if (tambahId) { tambahId = null; return true; }
    if (openId) { openId = null; return true; }
    return false;
  }
  $: if (typeof window !== "undefined") window.__ptBack = backHandler;
  const statusBtn = [["open", "Terbuka"], ["proses", "Diproses"], ["selesai", "Selesai"]];
  async function gantiStatus(c, s) {
    if (c.status === s) return;
    try {
      const r = await apiFetch("/masalah/" + c.id + "/status", { method: "POST", body: { status: s } });
      c.status = r?.data?.status || s;
      c.status_label = r?.data?.status_label || s;
      rows = rows;
      msg = "✓ Status laporan #" + c.id + " → " + c.status_label;
    } catch (e) { msg = "Gagal: " + (e.data?.message || "hanya pencatat yang boleh mengubah."); }
  }
  function mulaiUbah(c) {
    editId = c.id; tambahId = null;
    edit = { permasalahan: c.permasalahan || "", tanggal: c.tanggal || "", kondisi: c.kondisi || "", dampak: c.dampak || "", penyebab: c.penyebab || "", rtl: c.rtl || "", link: (c.links || []).join("\n") };
  }
  async function simpanUbah(c) {
    if (!edit.permasalahan.trim()) { msg = "Permasalahan wajib diisi."; return; }
    try {
      await apiFetch("/masalah/" + c.id, { method: "PUT", body: {
        permasalahan: edit.permasalahan, tanggal: edit.tanggal || c.tanggal,
        kondisi: edit.kondisi, dampak: edit.dampak, penyebab: edit.penyebab,
        rtl: edit.rtl, link: edit.link,
      } });
      Object.assign(c, { permasalahan: edit.permasalahan, tanggal: edit.tanggal, kondisi: edit.kondisi, dampak: edit.dampak, penyebab: edit.penyebab, rtl: edit.rtl, links: edit.link.split(/[\r\n,]+/).map((s) => s.trim()).filter(Boolean) });
      rows = rows; editId = null;
      msg = "✓ Laporan #" + c.id + " diperbarui.";
    } catch (e) { msg = "Gagal: " + (e.data?.message || JSON.stringify(e.data?.errors || e.data || "")); }
  }
  async function kirimTambahan(c) {
    if (!tIsi.trim()) { msg = "Tulis info tambahannya dulu."; return; }
    try {
      const fd = new FormData();
      fd.append("isi", tIsi);
      if (tLink.trim()) fd.append("link", tLink.trim());
      if (tFoto) fd.append("file", tFoto);
      const cfg = JSON.parse(localStorage.getItem("kalteng2_api_config") || "{}");
      const token = cfg.token || "";
      const base = (cfg.baseUrl || "").replace(/\/$/, "");
      const res = await fetch(base + "/masalah/" + c.id + "/komentar", { method: "POST", headers: { Accept: "application/json", Authorization: "Bearer " + token }, body: fd });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw { data };
      await refreshKomentar(c);
      tIsi = ""; tLink = ""; tFoto = null; tFotoPrev = ""; tambahId = null;
      msg = "✓ Info tambahan tersimpan di laporan #" + c.id + ".";
    } catch { msg = "Gagal menyimpan tambahan."; }
  }
  function fileKeFoto(file) {
    return new Promise((resolve) => {
      if (!file) return resolve(null);
      if (!/^image\//.test(file.type || "")) return resolve(file);
      const r = new FileReader();
      r.onload = () => {
        const img = new Image();
        img.onload = () => {
          const s = Math.min(1, 1920 / Math.max(img.naturalWidth, img.naturalHeight));
          if (s >= 1) return resolve(file);
          const cv = document.createElement("canvas");
          cv.width = Math.round(img.naturalWidth * s); cv.height = Math.round(img.naturalHeight * s);
          cv.getContext("2d").drawImage(img, 0, 0, cv.width, cv.height);
          cv.toBlob((b) => resolve(new File([b], file.name.replace(/\.\w+$/, "") + ".jpg", { type: "image/jpeg" })), "image/jpeg", 0.82);
        };
        img.onerror = () => resolve(file);
        img.src = r.result;
      };
      r.onerror = () => resolve(file);
      r.readAsDataURL(file);
    });
  }
  async function tambahFoto(source) {
    try {
      const p = await Camera.getPhoto({ quality: 85, resultType: CameraResultType.DataUrl, source, correctOrientation: true });
      const res = await fetch(p.dataUrl);
      const blob = await res.blob();
      tFoto = await fileKeFoto(new File([blob], "tambah-" + Date.now() + ".jpg", { type: blob.type || "image/jpeg" }));
      tFotoPrev = URL.createObjectURL(tFoto);
    } catch { tFotoInput?.click(); }
  }
  async function tambahDariFile(f) {
    tFoto = await fileKeFoto(f || null);
    if (tFotoPrev.startsWith("blob:")) URL.revokeObjectURL(tFotoPrev);
    tFotoPrev = tFoto ? URL.createObjectURL(tFoto) : "";
  }
  async function refreshKomentar(c) {
    try {
      const d = await apiFetch("/masalah/" + c.id + "/komentar");
      c.komentar = d?.data ?? [];
      rows = rows;
    } catch {}
  }
  async function hapusLaporan(c) {
    if (!confirm("Hapus laporan #" + c.id + "?\n" + (c.permasalahan || ""))) return;
    try {
      await apiFetch("/masalah/" + c.id, { method: "DELETE" });
      rows = rows.filter((x) => x.id !== c.id);
      openId = editId = tambahId = null;
      msg = "✓ Laporan #" + c.id + " dihapus.";
    } catch (e) { msg = "Gagal: " + (e.data?.message || "hanya pencatat yang boleh menghapus."); }
  }
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
    <KebunSearch />
  </div>
  <div class="pt-wrap">
    <section class="pt-greet">
      <h1>Daftar Laporan</h1>
      <p>Semua permasalahan yang pernah dicatat · {rows.length} laporan</p>
    </section>

    <section>
      <h2 class="pt-h2"><label for="lap-q">Cari Laporan</label></h2>
      <div class="pt-search" style="margin-top:12px">
        <span class="material-symbols-outlined">search</span>
        <input id="lap-q" type="search" placeholder="Ketik masalah, kebun, atau nomor..." bind:value={q} />
      </div>
      <div class="pt-filters" style="margin-top:12px">
        <button class:on={f === "all"} on:click={() => (f = "all")}>Semua</button>
        <button class:on={f === "urgent"} on:click={() => (f = "urgent")}>Aktif</button>
        <button class:on={f === "normal"} on:click={() => (f = "normal")}>Selesai</button>
      </div>
    </section>

    {#if offline}<div class="notice">Offline — contoh ditampilkan. Atur API di Setting.</div>{/if}
    {#if msg}<div class="notice ok-box">{msg}</div>{/if}

    <section>
      <div class="pt-top"><h2 class="pt-h2">Laporan Tercatat</h2><span class="pt-count">Menampilkan {shown.length} laporan</span></div>
      <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
        {#each shown as c}
          {@const [bc, ic, lb] = badge(c)}
          <div class="pt-card" on:click={() => { openId = openId === c.id ? null : c.id; msg = ""; }} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (openId = openId === c.id ? null : c.id)}>
            <div class="pt-top">
              <span class="pt-badge {bc}"><span class="material-symbols-outlined" style="font-size:18px">{ic}</span>{lb}</span>
              <span class="pt-region">#{c.id} • {c.tanggal || ""}</span>
            </div>
            {#if editId === c.id}
              <div class="sheet" on:click|stopPropagation={() => {}}>
                <div class="sheet-head">
                  <div><h3>Ubah Laporan</h3><p>#{c.id} · {c.kebun || ""}</p></div>
                  <button type="button" class="sheet-x" on:click={() => (editId = null)} aria-label="Tutup">✕</button>
                </div>
                <div class="sheet-group">
                  <div class="sheet-title"><span class="material-symbols-outlined">report</span>Permasalahan *</div>
                  <textarea class="f-input" rows="3" bind:value={edit.permasalahan} placeholder="Uraian masalah..."></textarea>
                </div>
                <div class="sheet-group">
                  <div class="sheet-title"><span class="material-symbols-outlined">event</span>Tanggal & Kondisi</div>
                  <input class="f-input" type="date" bind:value={edit.tanggal} />
                  <textarea class="f-input" rows="2" bind:value={edit.kondisi} placeholder="Kondisi saat ini..."></textarea>
                </div>
                <div class="sheet-group">
                  <div class="sheet-title"><span class="material-symbols-outlined">trending_up</span>Dampak & Penyebab</div>
                  <textarea class="f-input" rows="2" bind:value={edit.dampak} placeholder="Dampak..."></textarea>
                  <textarea class="f-input" rows="2" bind:value={edit.penyebab} placeholder="Penyebab..."></textarea>
                </div>
                <div class="sheet-group">
                  <div class="sheet-title"><span class="material-symbols-outlined">task_alt</span>Action / Solusi</div>
                  <textarea class="f-input" rows="2" bind:value={edit.rtl} placeholder="Corrective action..."></textarea>
                </div>
                <div class="sheet-group">
                  <div class="sheet-title"><span class="material-symbols-outlined">link</span>Tautan</div>
                  <textarea class="f-input" rows="2" bind:value={edit.link} placeholder="Satu baris satu link"></textarea>
                </div>
                <div class="sheet-bar">
                  <button class="btn-bat" on:click={() => (editId = null)}>Batal</button>
                  <button class="btn-sim" on:click={() => simpanUbah(c)}>Simpan Perubahan</button>
                </div>
              </div>
            {:else}
              <div><h3 style="font-size:17px">{c.permasalahan}</h3><p>{c.kebun || ""}{c.pencatat ? " · " + c.pencatat : ""}</p></div>
            {/if}
            {#if openId === c.id && editId !== c.id}
              <div class="detail lap-detail" on:click|stopPropagation={() => {}}>
                <div class="lap-meta">
                  <span class="lap-meta-item"><span class="material-symbols-outlined">forest</span>{c.kebun || "—"}</span>
                  <span class="lap-meta-item"><span class="material-symbols-outlined">event</span>{c.tanggal || "—"}</span>
                </div>
                {#if c.kondisi}
                  <div class="lap-row"><span class="material-symbols-outlined">info</span><div><span class="lap-cap">Kondisi lapangan</span><p>{c.kondisi}</p></div></div>
                {/if}
                {#if c.dampak}
                  <div class="lap-row"><span class="material-symbols-outlined warn">warning</span><div><span class="lap-cap">Dampak</span><p>{c.dampak}</p></div></div>
                {/if}
                {#if c.penyebab}
                  <div class="lap-row"><span class="material-symbols-outlined">help</span><div><span class="lap-cap">Penyebab</span><p>{c.penyebab}</p></div></div>
                {/if}
                {#if c.rtl}
                  <div class="lap-rtl"><span class="material-symbols-outlined">task_alt</span><div><span class="lap-cap">Tindak lanjut</span><p>{c.rtl}</p></div></div>
                {/if}
                {#if foto(c)}
                  <p><b>Foto:</b></p>
                  <a href={https(c.file_url) || foto(c)} target="_blank" rel="noreferrer"><img src={foto(c)} alt="foto laporan" class="detail-img" loading="lazy" on:error={() => { imgErr(c); rows = rows; }} /></a>
                  {#if imgFail[c.id]}<p class="f-warn">⚠ Foto gagal dimuat dari server. <a href={https(c.file_url) || foto(c)} target="_blank" rel="noreferrer">Coba buka langsung</a></p>{/if}
                {/if}
                {#if c.dokumen_urls?.length}<p><b>Dokumen ({c.dokumen_urls.length}):</b></p>{#each c.dokumen_urls as u, i}<p><a href={https(u)} target="_blank" rel="noreferrer">📄 Dokumen {i + 1}</a></p>{/each}
                {:else if c.dokumen_srcs?.length}<p><b>Dokumen ({c.dokumen_srcs.length}):</b></p>{#each c.dokumen_srcs as u, i}<p><a href={https(u)} target="_blank" rel="noreferrer">📄 Dokumen {i + 1}</a></p>{/each}{/if}
                {#if c.links?.length}<p><b>Tautan ({c.links.length}):</b></p>{#each c.links as u}<p><a href={u} target="_blank" rel="noreferrer">🔗 {u.length > 48 ? u.slice(0, 48) + "…" : u}</a></p>{/each}{/if}
                {#if isOwner(c)}
                  <div class="st-alone">
                    <label class="f-label" for="st-{c.id}">Status Laporan</label>
                    <select id="st-{c.id}" class="f-input" value={c.status} on:change={(e) => gantiStatus(c, e.target.value)}>
                      {#each statusBtn as [v, l]}<option value={v}>{l}</option>{/each}
                    </select>
                  </div>
                {/if}
                {#if c.komentar?.length}
                  <p><b>Info tambahan ({c.komentar.length}):</b></p>
                  {#each c.komentar as k}
                    <div class="kom">
                      <p>{k.isi}</p>
                      {#if k.file_url || k.file_src}<p><a href={https(k.file_url || k.file_src)} target="_blank" rel="noreferrer"><img src={https(k.file_url || k.file_src)} alt="foto tambahan" class="detail-img" loading="lazy" /></a></p>{/if}
                      {#each k.links || [] as u}<p><a href={u} target="_blank" rel="noreferrer">🔗 {u.length > 48 ? u.slice(0, 48) + "…" : u}</a></p>{/each}
                      <p class="kom-by">{k.user || "Pengguna"} · {k.created_at || ""}</p>
                    </div>
                  {/each}
                {/if}
                {#if tambahId === c.id}
                  <div class="sheet tambah-sheet" on:click|stopPropagation={() => {}}>
                    <div class="sheet-head">
                      <div><h3>Tambah Info Baru</h3><p>Ke laporan #{c.id} · bisa diisi siapa saja</p></div>
                      <button type="button" class="sheet-x" on:click={() => (tambahId = null)} aria-label="Tutup">✕</button>
                    </div>
                    <div class="sheet-group">
                      <div class="sheet-title"><span class="material-symbols-outlined">add_comment</span>Informasi Tambahan *</div>
                      <textarea class="f-input" rows="3" bind:value={tIsi} placeholder="Tulis perkembangan, temuan, atau tindak lanjut..."></textarea>
                    </div>
                    <div class="sheet-group">
                      <div class="sheet-title"><span class="material-symbols-outlined">photo_camera</span>Foto Pendukung <span class="opt">(opsional)</span></div>
                      {#if tFotoPrev}<img src={tFotoPrev} alt="lampiran" class="detail-img" />{/if}
                      <div class="f-row">
                        <button class="btn-cam-sm" on:click={() => tambahFoto("CAMERA")}><span class="material-symbols-outlined">photo_camera</span>Ambil Foto</button>
                        <button class="btn-gal-sm" on:click={() => tambahFoto("PHOTOS")}><span class="material-symbols-outlined">photo_library</span>Dari Galeri</button>
                      </div>
                      <input bind:this={tFotoInput} type="file" accept="image/*" hidden on:change={(e) => tambahDariFile(e.target.files?.[0])} />
                    </div>
                    <div class="sheet-group">
                      <div class="sheet-title"><span class="material-symbols-outlined">link</span>Tautan <span class="opt">(opsional)</span></div>
                      <input class="f-input" bind:value={tLink} placeholder="Link Google Drive, dst." />
                    </div>
                    <div class="sheet-bar">
                      <button class="btn-bat" on:click={() => { tambahId = null; tFoto = null; tFotoPrev = ""; }}>Batal</button>
                      <button class="btn-sim" on:click={() => kirimTambahan(c)}>Kirim Info</button>
                    </div>
                  </div>
                {/if}
                <div class="kelola" on:click|stopPropagation={() => {}}>
                  <p class="kelola-title">Kelola Laporan</p>
                  <div class="kelola-row">
                    {#if isOwner(c)}
                      <button type="button" class="btn-kelola k-hapus" on:click|stopPropagation={() => hapusLaporan(c)} aria-label="Hapus laporan ini"><span class="material-symbols-outlined">delete</span></button>
                      <button type="button" class="btn-kelola k-ubah" on:click={() => { editId = c.id; tambahId = null; }}><span class="material-symbols-outlined">edit</span>Ubah</button>
                    {/if}
                    <button type="button" class="btn-kelola k-tambah" on:click={() => { tambahId = tambahId === c.id ? null : c.id; editId = null; tIsi = ""; tLink = ""; tFoto = null; tFotoPrev = ""; }}><span class="material-symbols-outlined">add_comment</span>Info</button>
                  </div>
                  <button type="button" class="btn-wa" on:click|stopPropagation={() => bagikan(c)} disabled={sharingId === c.id}><span class="material-symbols-outlined">share</span>{sharingId === c.id ? "Menyiapkan…" : "Bagikan ke WhatsApp"}</button>
                </div>
                {#if !isOwner(c)}<p class="f-hint">Laporan milik {c.pencatat || "pencatat lain"} — Anda hanya bisa tambah info.</p>{/if}
              </div>
            {/if}
            <div class="foot"><span>{openId === c.id ? "Tutup Detail" : "Buka Detail"}</span><span class="material-symbols-outlined">{openId === c.id ? "expand_less" : "expand_more"}</span></div>
          </div>
        {:else}
          <div class="pt-card"><p>Tidak ada laporan yang cocok.</p></div>
        {/each}
      </div>
    </section>
  </div>
</Page>

<style>
  .detail { background: #f4f0f3; border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; gap: 6px; }
  .detail p { margin: 0 !important; font-size: 13.5px !important; }
  .detail a { color: #326740; font-weight: 700; }
  /* detail laporan ala kartu — tanpa label bertitik dua */
  .lap-meta { display: flex; flex-wrap: wrap; gap: 6px; }
  .lap-meta-item { display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 700; color: #21452b; background: #fff; border: 1px solid #e9e2e7; border-radius: 99px; padding: 5px 11px; }
  .lap-meta-item .material-symbols-outlined { font-size: 16px; color: #326740; }
  .lap-row { display: flex; gap: 10px; align-items: flex-start; background: #fff; border: 1px solid #e9e2e7; border-radius: 12px; padding: 10px 12px; }
  .lap-row .material-symbols-outlined { font-size: 20px; color: #326740; flex: none; margin-top: 1px; }
  .lap-row .material-symbols-outlined.warn { color: #e0a100; }
  .lap-cap { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; font-weight: 800; color: #74586a; margin-bottom: 2px; }
  .lap-row p, .lap-rtl p { margin: 0 !important; font-size: 13.5px !important; color: #140f13; }
  .lap-rtl { display: flex; gap: 10px; align-items: flex-start; background: #eef7f0; border: 1px solid #badec4; border-radius: 12px; padding: 10px 12px; }
  .lap-rtl .material-symbols-outlined { font-size: 20px; color: #21452b; flex: none; margin-top: 1px; }
  .detail-img { width: 100%; border-radius: 10px; max-height: 260px; object-fit: cover; }
  .st-alone { background: #eef7f0; border-radius: 10px; padding: 8px 10px; }
  .st-alone .f-label { margin: 0 0 4px; }
  .st-alone .f-input { min-height: 46px; }
  .act-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 4px; }
  .btn-act { min-height: 46px; border-radius: 12px; border: 1px solid #d3c5ce; background: #fff; font-weight: 700; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; color: #140f13; }
  .btn-act .material-symbols-outlined { font-size: 19px; }
  .btn-act.primary { background: #428a55; border-color: #428a55; color: #fff; }
  /* blok kelola laporan — terpisah dengan warna per aksi */
  .kelola { margin-top: 10px; background: #fff; border: 1px solid #e9e2e7; border-radius: 14px; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
  .kelola-title { margin: 0 !important; font-size: 11px !important; text-transform: uppercase; letter-spacing: .05em; color: #74586a !important; font-weight: 800; }
  .kelola-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
  .kelola-row { display: flex; gap: 8px; }
  .kelola-row .k-tambah { flex: 1; }
  .kelola-row .k-ubah { flex: 1; }
  .kelola-row .k-hapus { flex: none; width: 52px; min-height: 48px; padding: 0; }
  .btn-kelola { min-height: 48px; border-radius: 12px; font-weight: 700; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; border: none; font-family: inherit; }
  .btn-kelola .material-symbols-outlined { font-size: 19px; }
  .btn-kelola.k-ubah { background: #fdf3e3; color: #9a6200; border: 1px solid #f0d9a8; }
  .btn-kelola.k-ubah:active { background: #fbeed3; }
  .btn-kelola.k-tambah { background: #21452b; color: #fff; }
  .btn-kelola.k-tambah:active { background: #183420; }
  .btn-kelola.k-hapus { background: #faebec; color: #a22a36; border: 1px dashed #e5a3ab; min-height: 44px; font-size: 13.5px; }
  .btn-kelola.k-hapus:active { background: #f6dde0; }
  .btn-wa { width: 100%; margin-top: 8px; min-height: 48px; border: none; border-radius: 12px; background: #25D366; color: #fff; font-weight: 700; font-size: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; font-family: inherit; }
  .btn-wa:active { background: #1eb856; }
  .btn-wa:disabled { opacity: .6; }
  .btn-wa .material-symbols-outlined { font-size: 19px; }
  .btn-cam-sm, .btn-gal-sm { min-height: 46px; border-radius: 10px; font-weight: 700; font-size: 13.5px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; }
  .btn-cam-sm .material-symbols-outlined, .btn-gal-sm .material-symbols-outlined { font-size: 19px; }
  .btn-cam-sm { background: #428a55; color: #fff; border: none; }
  .btn-gal-sm { background: #fff; color: #21452b; border: 1px solid #d3c5ce; }
  .kom { background: #fff; border: 1px solid #e9e2e7; border-radius: 10px; padding: 8px 10px; }
  .kom-by { color: #74586a !important; font-size: 11.5px !important; }
  .tambah { display: flex; flex-direction: column; gap: 2px; }
  /* sheet form ubah */
  .sheet { background: #fff; border: 1px solid #e9e2e7; border-radius: 16px; overflow: hidden; }
  .sheet-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; background: linear-gradient(135deg, #21452b, #326740); color: #fff; padding: 14px 16px; }
  .sheet-head h3 { margin: 0 !important; font-size: 16px !important; color: #fff !important; }
  .sheet-head p { margin: 2px 0 0 !important; font-size: 12px !important; color: #badec4 !important; }
  .sheet-x { width: 34px; height: 34px; border-radius: 50%; border: none; background: rgba(255,255,255,.18); color: #fff; font-size: 15px; cursor: pointer; flex: none; }
  .sheet-group { padding: 12px 14px 4px; display: flex; flex-direction: column; gap: 8px; }
  .sheet-group + .sheet-group { border-top: 1px solid #f4f0f3; padding-top: 12px; }
  .sheet-title { display: flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 800; color: #21452b; }
  .sheet-title .material-symbols-outlined { font-size: 18px; }
  .sheet-bar { position: sticky; bottom: 0; display: grid; grid-template-columns: 1fr 2fr; gap: 8px; padding: 12px 14px; background: #fff; border-top: 1px solid #e9e2e7; }
  .sheet-bar .btn-sim, .sheet-bar .btn-bat { min-height: 50px; border-radius: 12px; font-size: 15px; }
  .sheet.tambah-sheet .sheet-head { background: linear-gradient(135deg, #326740, #428a55); }
  .opt { font-weight: 400; color: #74586a; font-size: 11.5px; }
  .btn-del { width: 100%; margin-top: 8px; min-height: 42px; border: none; background: none; color: #a22a36; font-weight: 700; font-size: 13.5px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; }
  .btn-del .material-symbols-outlined { font-size: 18px; }
  .f-label { display: block; font-size: 13px; font-weight: 700; color: #21452b; margin: 6px 0 4px; }
  .f-input { width: 100%; box-sizing: border-box; min-height: 46px; border: 1px solid #d3c5ce; border-radius: 10px; padding: 10px 12px; font-size: 14px; font-family: "Geist", sans-serif; background: #fff; color: #140f13; }
  textarea.f-input { resize: vertical; }
  .f-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 8px; }
  .btn-sim { min-height: 44px; border: none; border-radius: 10px; background: #428a55; color: #fff; font-weight: 700; cursor: pointer; }
  .btn-bat { min-height: 44px; border-radius: 10px; border: 1px solid #d3c5ce; background: #fff; font-weight: 700; cursor: pointer; }
  .ok-box { background: #eef7f0 !important; color: #21452b !important; border-color: #badec4 !important; }
  .f-hint { font-size: 12px; color: #74586a; }
  .f-warn { font-size: 12.5px !important; color: #a22a36 !important; background: #faebec; border-radius: 8px; padding: 8px 10px; }
</style>
