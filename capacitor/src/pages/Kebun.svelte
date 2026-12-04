<script>
  import { Page } from "framework7-svelte";
  import { onMount, onDestroy } from "svelte";
  import { apiFetch } from "../js/api.js";
  function go(t) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: t })); }
  let list = [], q = "", f = "all", offline = false;
  let sel = null, logs = [], loadingLogs = false, openId = null, logLimit = 5;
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
  onMount(() => { onDestroy(() => { if (typeof window !== "undefined" && window.__ptBack) window.__ptBack = null; }); });
  $: if (typeof window !== "undefined") {
    window.__ptBack = sel ? () => { tutup(); return true; } : null;
  }
  function badge(s) { return s === "selesai" ? ["b-ok", "check_circle", "Selesai"] : s === "proses" ? ["b-warn", "autorenew", "Diproses"] : ["b-red", "error", "Terbuka"]; }
  function goLap(id) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: { tab: "laporan", openId: id } })); }
  function https(u) { return u && u.indexOf("http://") === 0 ? u.replace("http://", "https://") : u; }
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
        <div class="timeline" style="margin-top:12px">
          {#each logs.slice(0, logLimit) as c, i}
            {@const [bc, ic, lb] = badge(c.status)}
            {@const komen = c.komentar || []}
            <div class="tl-item" on:click={() => (openId = openId === c.id ? null : c.id)} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (openId = openId === c.id ? null : c.id)}>
              <div class="tl-ava">{(c.pencatat || "L").trim().charAt(0).toUpperCase()}</div>
              <div class="tl-body">
                <div class="tl-head">
                  <span class="tl-name">{c.pencatat || "Pelapor"}</span>
                  <span class="tl-time">#{c.id} · {c.tanggal || ""}</span>
                </div>
                <p class="tl-text">{c.permasalahan}</p>
                <div class="tl-meta">
                  <span class="pt-badge {bc}" style="font-size:11px"><span class="material-symbols-outlined" style="font-size:15px">{ic}</span>{lb}</span>
                  {#if komen.length}<span class="tl-chip"><span class="material-symbols-outlined">forum</span>{komen.length} tanggapan</span>{/if}
                  {#if (c.dokumen_urls?.length || 0) + (c.links?.length || 0) > 0}<span class="tl-chip"><span class="material-symbols-outlined">attach_file</span>{(c.dokumen_urls?.length || 0) + (c.links?.length || 0)}</span>{/if}
                </div>
                {#if openId === c.id}
                  <div class="tl-open">
                    {#if c.kondisi}<p><b>Kondisi:</b> {c.kondisi}</p>{/if}
                    {#if c.dampak}<p><b>Dampak:</b> {c.dampak}</p>{/if}
                    {#if c.rtl}<p><b>RTL:</b> {c.rtl}</p>{/if}
                    {#if c.file_url || c.file_src}<a href={https(c.file_url || c.file_src)} target="_blank" rel="noreferrer"><img src={https(c.file_url || c.file_src)} alt="foto" class="tl-img" loading="lazy" /></a>{/if}
                    {#each komen.slice(-3) as k}
                      <div class="chat">
                        <div class="chat-ava">{(k.user || "?").trim().charAt(0).toUpperCase()}</div>
                        <div class="chat-bubble">
                          <span class="chat-name">{k.user || "Pengguna"} <span>· {k.created_at || ""}</span></span>
                          <p>{k.isi}</p>
                          {#if k.file_url}<p><a href={k.file_url} target="_blank" rel="noreferrer">📷 Foto</a></p>{/if}
                          {#each k.links || [] as u}<p><a href={u} target="_blank" rel="noreferrer">🔗 Tautan</a></p>{/each}
                        </div>
                      </div>
                    {/each}
                    {#if komen.length > 3}<p class="tl-more">+ {komen.length - 3} tanggapan lain — buka di Laporan</p>{/if}
                    <button type="button" class="btn-open" on:click|stopPropagation={() => goLap(c.id)}>Ubah / Tambah Info di Laporan</button>
                  </div>
                {:else}
                  {#if komen.length}
                    <div class="tl-last"><span class="material-symbols-outlined">reply</span><span><b>{komen[komen.length - 1].user || "Pengguna"}:</b> {komen[komen.length - 1].isi.slice(0, 90)}{komen[komen.length - 1].isi.length > 90 ? "…" : ""}</span></div>
                  {/if}
                {/if}
              </div>
            </div>
          {:else}
            {#if !loadingLogs}<div class="pt-card"><p>Belum ada laporan untuk kebun ini.</p></div>{/if}
          {/each}
        </div>
        {#if logs.length > logLimit}
          <button class="btn-more" on:click={() => (logLimit = logs.length)}>Tampilkan semua {logs.length} laporan</button>
        {:else if logs.length > 5}
          <button class="btn-more" on:click={() => (logLimit = 5)}>Tampilkan lebih sedikit</button>
        {/if}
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
  .btn-open { width: 100%; min-height: 44px; border: none; border-radius: 10px; background: #428a55; color: #fff; font-weight: 700; cursor: pointer; }
  /* timeline log */
  .timeline { display: flex; flex-direction: column; }
  .tl-item { display: flex; gap: 10px; background: #fff; border: 1px solid #e9e2e7; border-radius: 16px; padding: 12px; margin-bottom: 10px; cursor: pointer; }
  .tl-ava { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #21452b, #428a55); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 17px; flex: none; }
  .tl-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 6px; }
  .tl-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
  .tl-name { font-weight: 700; font-size: 13.5px; color: #140f13; }
  .tl-time { font-size: 11px; color: #74586a; white-space: nowrap; }
  .tl-text { margin: 0 !important; font-size: 14.5px !important; color: #140f13; }
  .tl-meta { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
  .tl-chip { display: inline-flex; align-items: center; gap: 3px; font-size: 11px; font-weight: 600; color: #74586a; background: #f4f0f3; padding: 4px 9px; border-radius: 99px; }
  .tl-chip .material-symbols-outlined { font-size: 14px; }
  .tl-last { display: flex; gap: 6px; align-items: flex-start; font-size: 12px; color: #74586a; background: #f4f0f3; border-radius: 10px; padding: 7px 10px; }
  .tl-last .material-symbols-outlined { font-size: 15px; }
  .tl-last span { margin: 0; }
  .tl-open { display: flex; flex-direction: column; gap: 6px; border-top: 1px dashed #e9e2e7; padding-top: 8px; }
  .tl-open p { margin: 0 !important; font-size: 13px !important; color: #140f13; }
  .tl-open a { color: #326740; font-weight: 700; }
  .tl-img { width: 100%; max-height: 220px; object-fit: cover; border-radius: 10px; }
  .tl-more { font-size: 12px !important; color: #74586a !important; }
  .chat { display: flex; gap: 8px; align-items: flex-start; }
  .chat-ava { width: 30px; height: 30px; border-radius: 50%; background: #eef7f0; color: #21452b; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; flex: none; }
  .chat-bubble { flex: 1; background: #eef7f0; border-radius: 4px 14px 14px 14px; padding: 8px 11px; }
  .chat-bubble p { margin: 2px 0 0 !important; font-size: 13px !important; color: #140f13; }
  .chat-bubble a { color: #326740; font-weight: 700; }
  .chat-name { font-size: 11.5px; font-weight: 700; color: #21452b; }
  .chat-name span { font-weight: 400; color: #74586a; }
  .btn-more { width: 100%; min-height: 48px; border-radius: 14px; border: 1px solid #d3c5ce; background: #fff; font-weight: 700; font-size: 14px; color: #21452b; cursor: pointer; margin-top: 2px; }
</style>
