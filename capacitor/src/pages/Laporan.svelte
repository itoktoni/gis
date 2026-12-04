<script>
  import { Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { apiFetch, laporanFilter } from "../js/api.js";
  let rows = [], q = "", f = "all", offline = false, openId = null;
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
        { id: 1, tanggal: "2026-12-04", kebun: "TEST Kebun Sawit A", permasalahan: "Pertemuan dengan Manager KSK tindak lanjut kunjungan Bpk RHO", kondisi: "Jalan utama terputus", dampak: "Truk antre 14 jam", penyebab: "Banjir", rtl: "Kenaikan harga panen Rp 250/kg", status: "open", status_label: "Terbuka", file_url: null, dokumen_urls: [] },
      ];
    }
  }
  onMount(async () => {
    const unsub = laporanFilter.subscribe((v) => { if (v) f = v; });
    unsub();
    laporanFilter.set("all");
    await load();
  });
  $: shown = rows.filter((c) => (f === "all" || (f === "urgent" ? c.status !== "selesai" : c.status === "selesai")) && (!q || (c.permasalahan + " " + (c.kebun || "") + " #" + c.id).toLowerCase().includes(q.toLowerCase())));
  function badge(c) { return c.status === "selesai" ? ["b-ok", "check_circle", c.status_label || "Selesai"] : c.status === "proses" ? ["b-warn", "autorenew", c.status_label || "Diproses"] : ["b-red", "error", c.status_label || "Terbuka"]; }
  const statusBtn = [["open", "Terbuka"], ["proses", "Diproses"], ["selesai", "Selesai"]];
  async function gantiStatus(c, s) {
    if (c.status === s) return;
    try {
      const r = await apiFetch("/masalah/" + c.id + "/status", { method: "POST", body: { status: s } });
      c.status = r?.data?.status || s;
      c.status_label = r?.data?.status_label || s;
      rows = rows;
      msg = "✓ Status laporan #" + c.id + " → " + c.status_label;
    } catch { msg = "Gagal mengubah status."; }
  }
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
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
        <input id="lap-q" type="search" placeholder="Ketik masalah atau kebun..." bind:value={q} />
      </div>
      <div class="pt-filters" style="margin-top:12px">
        <button class:on={f === "all"} on:click={() => (f = "all")}>Semua</button>
        <button class:on={f === "urgent"} on:click={() => (f = "urgent")}>Aktif</button>
        <button class:on={f === "normal"} on:click={() => (f = "normal")}>Selesai</button>
      </div>
    </section>

    {#if offline}<div class="notice">Offline — contoh ditampilkan. Atur API di Setting.</div>{/if}

    <section>
      <div class="pt-top"><h2 class="pt-h2">Laporan Tercatat</h2><span class="pt-count">Menampilkan {shown.length} laporan</span></div>
      <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
        {#each shown as c}
          {@const [bc, ic, lb] = badge(c)}
          <div class="pt-card" on:click={() => (openId = openId === c.id ? null : c.id)} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (openId = openId === c.id ? null : c.id)}>
            <div class="pt-top">
              <span class="pt-badge {bc}"><span class="material-symbols-outlined" style="font-size:18px">{ic}</span>{lb}</span>
              <span class="pt-region">#{c.id} • {c.tanggal || ""}</span>
            </div>
            <div><h3 style="font-size:17px">{c.permasalahan}</h3><p>{c.kebun || ""}</p></div>
            {#if openId === c.id}
              <div class="detail">
                {#if c.kondisi}<p><b>Kondisi:</b> {c.kondisi}</p>{/if}
                {#if c.dampak}<p><b>Dampak:</b> {c.dampak}</p>{/if}
                {#if c.penyebab}<p><b>Penyebab:</b> {c.penyebab}</p>{/if}
                {#if c.rtl}<p><b>RTL:</b> {c.rtl}</p>{/if}
                {#if c.file_url}<p><a href={c.file_url} target="_blank" rel="noreferrer">📷 Lihat foto</a></p>{/if}
                {#if c.dokumen_urls?.length}<p><b>Dokumen ({c.dokumen_urls.length}):</b></p>{#each c.dokumen_urls as u, i}<p><a href={u} target="_blank" rel="noreferrer">📄 Dokumen {i + 1}</a></p>{/each}{/if}
                {#if c.links?.length}<p><b>Tautan ({c.links.length}):</b></p>{#each c.links as u}<p><a href={u} target="_blank" rel="noreferrer">🔗 {u.length > 48 ? u.slice(0, 48) + "…" : u}</a></p>{/each}{/if}
                <p><b>Ubah status:</b></p>
                <div class="st-row">
                  {#each statusBtn as [v, l]}
                    <button type="button" class:active={c.status === v} on:click|stopPropagation={() => gantiStatus(c, v)}>{l}</button>
                  {/each}
                </div>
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
  .st-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px; margin-top: 4px; }
  .st-row button { min-height: 40px; border-radius: 10px; border: 1px solid #d3c5ce; background: #fff; font-size: 12.5px; font-weight: 700; color: #140f13; cursor: pointer; }
  .st-row button.active { background: #21452b; border-color: #21452b; color: #fff; }
</style>
