<script>
  import { Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { apiFetch } from "../js/api.js";
  function go(t) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: t })); }
  let list = [], q = "", f = "all", offline = false;
  let sel = null, logs = [], loadingLogs = false, openId = null;
  let aiSummary = null, aiLoading = false, aiMsg = "";

  async function load() {
    try {
      const d = await apiFetch("/kebun/summary");
      list = d?.data ?? [];
      if (!list.length) throw 0;
    } catch {
      offline = true;
      list = [
        { id: 1, name: "Kebun Bukit Kapur — Riau", total: 3, open: 2, proses: 1, selesai: 0, terakhir: "2026-12-04" },
        { id: 2, name: "Kebun Muara Wahau — Kaltim", total: 2, open: 1, proses: 0, selesai: 1, terakhir: "2026-12-03" },
        { id: 3, name: "Kebun Tanjung Morawa — Sumut", total: 1, open: 0, proses: 0, selesai: 1, terakhir: "2026-12-01" },
      ];
    }
  }
  onMount(load);

  $: shown = list.filter((e) => (f === "all" || (f === "urgent" ? e.open + e.proses > 0 : e.open + e.proses === 0)) && (!q || e.name.toLowerCase().includes(q.toLowerCase())));
  $: nAktif = list.filter((e) => e.open + e.proses > 0).length;

  async function buka(k) {
    sel = k; logs = []; openId = null; loadingLogs = true;
    aiSummary = null; aiMsg = "";
    document.getElementById("kebun-detail")?.scrollIntoView({ behavior: "smooth" });
    try {
      const d = await apiFetch("/masalah?kebun_id=" + k.id);
      logs = d?.data ?? [];
    } catch { logs = []; }
    loadingLogs = false;
    try {
      const s = await apiFetch("/kebun/" + k.id + "/summary");
      aiSummary = s?.data ?? null;
    } catch { aiSummary = null; }
  }
  async function buatSummary() {
    aiLoading = true; aiMsg = "";
    try {
      const s = await apiFetch("/kebun/" + sel.id + "/summary", { method: "POST", body: {} });
      aiSummary = s?.data ?? null;
      aiMsg = "✓ " + (s?.message || "Summary tersimpan.");
    } catch { aiMsg = "Gagal membuat summary."; }
    aiLoading = false;
  }
  function tutup() { sel = null; logs = []; }
  function badge(s) { return s === "selesai" ? ["b-ok", "check_circle", "Selesai"] : s === "proses" ? ["b-warn", "autorenew", "Diproses"] : ["b-red", "error", "Terbuka"]; }
  const statusBtn = [["open", "Terbuka"], ["proses", "Diproses"], ["selesai", "Selesai"]];
  async function gantiStatus(c, s) {
    if (c.status === s) return;
    try {
      const r = await apiFetch("/masalah/" + c.id + "/status", { method: "POST", body: { status: s } });
      c.status = r?.data?.status || s;
      logs = logs;
      // segarkan angka summary tanpa menutup detail
      try {
        const d = await apiFetch("/kebun/summary");
        const nl = d?.data ?? [];
        list = nl.length ? nl : list;
        const nk = list.find((x) => String(x.id) === String(sel.id));
        if (nk) sel = nk;
      } catch {}
    } catch { alert("Gagal mengubah status."); }
  }
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
  </div>
  <div class="pt-wrap">
    {#if !sel}
      <section class="pt-greet">
        <h1>Ringkasan Kebun</h1>
        <p>{list.length} kebun · {nAktif} perlu perhatian</p>
      </section>

      <section>
        <h2 class="pt-h2">Angka Kebun</h2>
        <div class="pt-metrics" style="margin-top:12px">
          <div class="pt-metric">
            <div class="lbl ok"><span class="material-symbols-outlined">forest</span>Total Kebun</div>
            <div><div class="big">{list.length}</div><div class="sub ok">Terdaftar</div></div>
          </div>
          <div class="pt-metric">
            <div class="lbl bad"><span class="material-symbols-outlined">warning</span>Perlu Perhatian</div>
            <div><div class="big bad">{nAktif}</div><div class="sub">Ada laporan aktif</div></div>
          </div>
        </div>
      </section>

      <section>
        <h2 class="pt-h2"><label for="kebun-q">Cari Kebun</label></h2>
        <div class="pt-search" style="margin-top:12px">
          <span class="material-symbols-outlined">search</span>
          <input id="kebun-q" type="search" placeholder="Ketik nama kebun..." bind:value={q} />
        </div>
        <div class="pt-filters" style="margin-top:12px">
          <button class:on={f === "all"} on:click={() => (f = "all")}>Semua</button>
          <button class:on={f === "urgent"} on:click={() => (f = "urgent")}>Bermasalah</button>
          <button class:on={f === "normal"} on:click={() => (f = "normal")}>Aman</button>
        </div>
      </section>

      {#if offline}<div class="notice">Offline — contoh ditampilkan. Atur API di Setting.</div>{/if}

      <section>
        <div class="pt-top"><h2 class="pt-h2">Daftar Kebun</h2><span class="pt-count">Menampilkan {shown.length} kebun</span></div>
        <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
          {#each shown as e}
            {@const bermasalah = e.open + e.proses > 0}
            <div class="pt-card" on:click={() => buka(e)} role="button" tabindex="0" on:keypress={(ev) => ev.key === "Enter" && buka(e)}>
              <div class="pt-top">
                {#if bermasalah}
                  <span class="pt-badge b-red"><span class="material-symbols-outlined" style="font-size:18px">error</span>{e.open + e.proses} Aktif</span>
                {:else}
                  <span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">check_circle</span>Aman</span>
                {/if}
                <span class="pt-region">{e.terakhir || "—"}</span>
              </div>
              <div><h3 style="font-size:17px">{e.name}</h3><p>{e.total} laporan · {e.open} terbuka · {e.proses} diproses · {e.selesai} selesai</p></div>
              <div class="foot"><span>Buka Summary</span><span class="material-symbols-outlined">arrow_forward</span></div>
            </div>
          {:else}
            <div class="pt-card"><p>Tidak ada kebun yang cocok.</p></div>
          {/each}
        </div>
      </section>

      <div class="pt-card">
        <div class="pt-top"><span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">map</span>Peta</span></div>
        <div><h3 style="font-size:17px">Lihat sebaran di peta</h3><p>Titik kunjungan & blok kebun.</p></div>
        <div class="foot" on:click={() => go("peta")} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && go("peta")}><span>Buka Peta</span><span class="material-symbols-outlined">arrow_forward</span></div>
      </div>
    {:else}
      <section class="pt-greet" id="kebun-detail">
        <button class="back-link" on:click={tutup}><span class="material-symbols-outlined">arrow_back</span>Semua Kebun</button>
        <h1 style="margin-top:8px">{sel.name}</h1>
        <p>{sel.total} laporan terkait · terakhir {sel.terakhir || "—"}</p>
      </section>

      <section>
        <h2 class="pt-h2">Summary</h2>
        <div class="pt-metrics" style="margin-top:12px">
          <div class="pt-metric">
            <div class="lbl bad"><span class="material-symbols-outlined">error</span>Terbuka</div>
            <div><div class="big bad">{sel.open}</div></div>
          </div>
          <div class="pt-metric">
            <div class="lbl"><span class="material-symbols-outlined" style="color:#74586a">autorenew</span><span>Diproses</span></div>
            <div><div class="big">{sel.proses}</div></div>
          </div>
          <div class="pt-metric">
            <div class="lbl ok"><span class="material-symbols-outlined">check_circle</span>Selesai</div>
            <div><div class="big">{sel.selesai}</div></div>
          </div>
          <div class="pt-metric">
            <div class="lbl ok"><span class="material-symbols-outlined">description</span>Total</div>
            <div><div class="big">{sel.total}</div></div>
          </div>
        </div>
      </section>

      <section>
        <div class="pt-top"><h2 class="pt-h2">Summary AI</h2>{#if aiSummary?.created_at}<span class="pt-count">{aiSummary.created_at}</span>{/if}</div>
        <div class="pt-card" style="margin-top:12px">
          <div class="pt-top"><span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">auto_awesome</span>Ringkasan Kebun</span></div>
          {#if aiSummary?.summary}
            <div><p style="white-space:pre-line">{aiSummary.summary}</p></div>
          {:else}
            <div><p>Belum ada summary tersimpan untuk kebun ini.</p></div>
          {/if}
          {#if aiMsg}<div class="notice">{aiMsg}</div>{/if}
          <button class="btn-ai" on:click={buatSummary} disabled={aiLoading}>{aiLoading ? "Menyusun…" : "✨ Buat Summary AI"}</button>
        </div>
      </section>

      <section>
        <div class="pt-top"><h2 class="pt-h2">Log Laporan Terkait</h2><span class="pt-count">{logs.length} laporan</span></div>
        {#if loadingLogs}<div class="pt-card"><p>Memuat…</p></div>{/if}
        <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
          {#each logs as c}
            {@const [bc, ic, lb] = badge(c.status)}
            <div class="pt-card" on:click={() => (openId = openId === c.id ? null : c.id)} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (openId = openId === c.id ? null : c.id)}>
              <div class="pt-top">
                <span class="pt-badge {bc}"><span class="material-symbols-outlined" style="font-size:18px">{ic}</span>{lb}</span>
                <span class="pt-region">#{c.id} • {c.tanggal || ""}</span>
              </div>
              <div><h3 style="font-size:16px">{c.permasalahan}</h3></div>
              {#if openId === c.id}
                <div class="detail">
                  {#if c.kondisi}<p><b>Kondisi:</b> {c.kondisi}</p>{/if}
                  {#if c.dampak}<p><b>Dampak:</b> {c.dampak}</p>{/if}
                  {#if c.penyebab}<p><b>Penyebab:</b> {c.penyebab}</p>{/if}
                  {#if c.rtl}<p><b>RTL:</b> {c.rtl}</p>{/if}
                  {#if c.file_url}<p><a href={c.file_url} target="_blank" rel="noreferrer">📷 Lihat foto</a></p>{/if}
                  {#if c.dokumen_urls?.length}{#each c.dokumen_urls as u, i}<p><a href={u} target="_blank" rel="noreferrer">📄 Dokumen {i + 1}</a></p>{/each}{/if}
                  {#if c.links?.length}{#each c.links as u}<p><a href={u} target="_blank" rel="noreferrer">🔗 Tautan dokumen</a></p>{/each}{/if}
                  <p><b>Ubah status:</b></p>
                  <div class="st-row">
                    {#each statusBtn as [v, l]}
                      <button type="button" class:active={c.status === v} on:click|stopPropagation={() => gantiStatus(c, v)}>{l}</button>
                    {/each}
                  </div>
                </div>
              {/if}
              <div class="foot"><span>{openId === c.id ? "Tutup" : "Detail"}</span><span class="material-symbols-outlined">{openId === c.id ? "expand_less" : "expand_more"}</span></div>
            </div>
          {:else}
            {#if !loadingLogs}<div class="pt-card"><p>Belum ada laporan untuk kebun ini.</p></div>{/if}
          {/each}
        </div>
      </section>
    {/if}
  </div>
</Page>

<style>
  .back-link { display: inline-flex; align-items: center; gap: 6px; background: none; border: none; color: #326740; font-weight: 700; font-size: 14px; cursor: pointer; padding: 0; }
  .btn-ai { width: 100%; min-height: 52px; border: none; border-radius: 12px; background: #21452b; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; }
  .btn-ai:disabled { opacity: .6; }
  .detail { background: #f4f0f3; border-radius: 12px; padding: 12px 14px; display: flex; flex-direction: column; gap: 6px; }
  .detail p { margin: 0 !important; font-size: 13.5px !important; }
  .detail a { color: #326740; font-weight: 700; }
  .st-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 6px; margin-top: 4px; }
  .st-row button { min-height: 40px; border-radius: 10px; border: 1px solid #d3c5ce; background: #fff; font-size: 12.5px; font-weight: 700; color: #140f13; cursor: pointer; }
  .st-row button.active { background: #21452b; border-color: #21452b; color: #fff; }
</style>
