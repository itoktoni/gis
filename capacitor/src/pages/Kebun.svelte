<script>
  import { Page } from "framework7-svelte";
  import { onMount, onDestroy } from "svelte";
  import { apiFetch, apiUrl, apiConfig, kebunOpen, currentTab } from "../js/api.js";
  import { Capacitor } from "@capacitor/core";
  import { Filesystem, Directory } from "@capacitor/filesystem";
  import { Share } from "@capacitor/share";
  import { FileOpener } from "@capacitor-community/file-opener";
  import KebunSearch from "../components/KebunSearch.svelte";
  function go(t) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: t })); }
  let list = [], q = "", f = "all", fKab = "", offline = false;
  let sel = null, logs = [], loadingLogs = false, openId = null, logLimit = 5;
  let aiSummary = null, aiLoading = false, aiMsg = "";
  let pdfLoading = false, pdfMsg = "", pdfUri = null;
  let info = null, loadingInfo = false, showZero = false;
  // Renderer Markdown ringan (heading, bold, list, tabel) untuk ringkasan AI
  function md(src) {
    if (!src) return "";
    // Sembunyikan bagian yang tidak penting: statistik, lampiran, pola berulang
    const skipHeading = /pola\s+berulang/i;
    const skipPara = /^\s*(statistik\s+laporan|lampiran)\b/i;
    const kept = [];
    let skipping = false;
    for (const ln of String(src).split("\n")) {
      const t = ln.trim();
      if (/^#{1,3}\s/.test(t)) {
        skipping = skipHeading.test(t.replace(/^#+\s*/, ""));
        if (skipping) continue;
        kept.push(ln);
        continue;
      }
      if (skipping) {
        if (t === "" || /^\d+[.)]\s+/.test(t) || /^[-*]\s+/.test(t)) continue;
        skipping = false;
        kept.push(ln);
        continue;
      }
      if (skipPara.test(t.replace(/[*_]/g, ""))) continue;
      kept.push(ln);
    }
    const esc = kept.join("\n").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const inline = (t) => t
      .replace(/\*\*([^*]+)\*\*/g, "<b>$1</b>")
      .replace(/(^|[^*])\*([^*\n]+)\*/g, "$1<i>$2</i>");
    const rows = esc.split("\n");
    let html = "", i = 0, listOpen = "";
    const closeList = () => { if (listOpen) { html += "</" + listOpen + ">"; listOpen = ""; } };
    const isTableRow = (l) => /^\|.*\|\s*$/.test(l.trim());
    const isSepRow = (l) => l.includes("-") && /^\|?[\s:|\-]+\|?$/.test(l.trim());
    while (i < rows.length) {
      const t = rows[i].trim();
      if (isTableRow(rows[i]) && i + 1 < rows.length && isSepRow(rows[i + 1])) {
        // Tabel dirender sebagai list kartu agar muat di layar HP
        const head = t.slice(1, t.lastIndexOf("|")).split("|").map((c) => inline(c.trim()));
        html += "<div class=\"md-cards\">";
        i += 2;
        while (i < rows.length && isTableRow(rows[i]) && !isSepRow(rows[i])) {
          const tt = rows[i].trim();
          const dc = tt.slice(1, tt.lastIndexOf("|")).split("|").map((c) => inline(c.trim()));
          html += "<div class=\"md-card\">" + dc.map((c, k) => "<div class=\"md-cell\"><span class=\"md-cap\">" + (head[k] || ("Kolom " + (k + 1))) + "</span><span>" + (c || "—") + "</span></div>").join("") + "</div>";
          i++;
        }
        html += "</div>";
        continue;
      }
      if (/^#{1,3}\s/.test(t)) {
        closeList();
        const lvl = t.match(/^#+/)[0].length;
        html += "<h" + (lvl + 2) + " class=\"md-h\">" + inline(t.replace(/^#+\s*/, "")) + "</h" + (lvl + 2) + ">";
      } else if (/^\d+[.)]\s+/.test(t)) {
        if (listOpen !== "ol") { closeList(); html += "<ol class=\"md-list\">"; listOpen = "ol"; }
        html += "<li>" + inline(t.replace(/^\d+[.)]\s+/, "")) + "</li>";
      } else if (/^[-*]\s+/.test(t)) {
        if (listOpen !== "ul") { closeList(); html += "<ul class=\"md-list\">"; listOpen = "ul"; }
        html += "<li>" + inline(t.replace(/^[-*]\s+/, "")) + "</li>";
      } else if (t === "") {
        closeList();
      } else {
        closeList();
        html += "<p class=\"md-p\">" + inline(t) + "</p>";
      }
      i++;
    }
    closeList();
    return html;
  }
  // Renderer khusus ringkasan AI: Total → banner, Mendesak → baris merah, Action → bernomor hijau
  function ringkas(src) {
    if (!src) return "";
    const esc = (t) => t.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const inline = (t) => esc(t).replace(/\*\*([^*]+)\*\*/g, "<b>$1</b>");
    const lines = String(src).split("\n").map((l) => l.trim().replace(/^[-•]\s*/, "")).filter(Boolean);
    if (!lines.length) return "";
    let html = "<div class=\"sum-body\">";
    for (const ln of lines) {
      const t = inline(ln);
      if (/^total:/i.test(ln)) {
        html += "<div class=\"sum-total\"><span class=\"material-symbols-outlined\">summarize</span><span>" + t + "</span></div>";
      } else if (/^action:?$/i.test(ln)) {
        html += "<p class=\"sum-cap\">Action Plan</p>";
      } else if (/^(\d+)[.)]\s/.test(ln)) {
        const m = ln.match(/^(\d+)[.)]\s*(.*)$/);
        html += "<div class=\"sum-act\"><span class=\"sum-num\">" + m[1] + "</span><span>" + inline(m[2]) + "</span></div>";
      } else if (/^mendesak/i.test(ln)) {
        html += "<div class=\"sum-urg\"><span class=\"material-symbols-outlined\">warning</span><span>" + t + "</span></div>";
      } else {
        html += "<div class=\"sum-li\"><span class=\"sum-dot\"></span><span>" + t + "</span></div>";
      }
    }
    return html + "</div>";
  }
  const fmtHa = (v) => (v === null || v === undefined || v === "" ? "—" : Number(v).toLocaleString("id-ID", { maximumFractionDigits: 2 }) + " Ha");
  const fmtShort = (v) => (v === null || v === undefined || v === "" ? "—" : Number(v).toLocaleString("id-ID", { maximumFractionDigits: 1 }));
  const num = (v) => Number(v) || 0;
  // Komposisi areal tanam: inti / plasma / masyarakat
  $: tanamSegs = info ? [
    ["Inti", num(info.inti), "#21452b"],
    ["Plasma", num(info.plasma), "#428a55"],
    ["Masyarakat", num(info.masyarakat), "#e0a100"],
  ].filter((s) => s[1] > 0) : [];
  $: tanamTot = tanamSegs.reduce((a, s) => a + s[1], 0);
  // Komposisi total areal: tanam / hutan / terbuka / emplasemen
  $: arealSegs = info ? [
    ["Areal Tanam", num(info.areal_tanam), "#21452b"],
    ["Hutan", num(info.area_hutan), "#428a55"],
    ["Terbuka & Belukar", num(info.lahan_terbuka_belukar), "#e0a100"],
    ["Emplasemen", num(info.emplasemen), "#74586a"],
  ].filter((s) => s[1] > 0) : [];
  $: arealTot = info ? (num(info.total_areal) || arealSegs.reduce((a, s) => a + s[1], 0)) : 0;
  $: infoRows = info ? INFO_ROWS.map(([key, label]) => ({ key, label, v: num(info[key]) })) : [];
  $: infoNonZero = infoRows.filter((r) => r.v > 0);
  $: infoZero = infoRows.filter((r) => r.v <= 0);
  const INFO_ROWS = [
    ["sukarela", "Sukarela"], ["sepihak", "Sepihak"], ["luas_sitaan_satgas_pkh", "Sitaan Satgas PKH"],
    ["inti", "Inti"], ["plasma", "Plasma"], ["masyarakat", "Masyarakat"],
    ["areal_tanam", "Areal Tanam"], ["area_hutan", "Area Hutan"], ["lahan_terbuka_belukar", "Lahan Terbuka & Belukar"],
    ["emplasemen", "Emplasemen"], ["areal_non_tanam", "Areal Non Tanam"],
    ["total_areal", "Total Areal"], ["luas_dikelola", "Luas Dikelola"],
  ];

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
    // Buka kebun yang diminta search global (store masih menyimpan id)
    let pending = null;
    kebunOpen.subscribe((v) => (pending = v))();
    if (pending) {
      const t = list.find((e) => String(e.id) === String(pending));
      if (t) { kebunOpen.set(null); buka(t); }
    }
  }
  onMount(load);
  onMount(() => {
    const h = async () => {
      let t; currentTab.subscribe((v) => (t = v))();
      if (t === "kebun") { try { await load(); } finally { window.dispatchEvent(new CustomEvent("pt:refreshed")); } }
    };
    window.addEventListener("pt:refresh", h);
    return () => window.removeEventListener("pt:refresh", h);
  });

  $: shown = list.filter((e) => (f === "all" || (f === "urgent" ? e.open + e.proses > 0 : e.open + e.proses === 0)) && (!fKab || (e.kabupaten || "Lainnya") === fKab) && (!q || labelKebun(e).toLowerCase().includes(q.toLowerCase())));
  // Label tampil: nama kebun + distrik (bukan tempelan nama PT)
  function labelKebun(e) {
    if (!e) return "—";
    const nm = e.kebun || e.name || "—";
    return e.distrik ? nm + " - " + e.distrik : nm;
  }
  $: nAktif = list.filter((e) => e.open + e.proses > 0).length;
  $: totDikelola = list.reduce((a, e) => a + (Number(e.luas_dikelola) || 0), 0);
  $: totAreal = list.reduce((a, e) => a + (Number(e.total_areal) || 0), 0);
  $: perKab = list.reduce((m, e) => { const k = e.kabupaten || "Lainnya"; m[k] = (m[k] || 0) + 1; return m; }, {});
  const fmtRibu = (v) => Number(v || 0).toLocaleString("id-ID", { maximumFractionDigits: 0 });

  async function buka(k) {
    sel = k; logs = []; openId = null; loadingLogs = true;
    aiSummary = null; aiMsg = ""; info = k; loadingInfo = true;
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
    try {
      const d2 = await apiFetch("/kebun/" + k.id);
      info = { ...k, ...(d2?.data ?? {}) };
    } catch { info = k; }
    loadingInfo = false;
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
  // Unduh PDF infografis kebun.
  // Di HP: simpan ke folder Dokumen lalu tampilkan sheet sistem (Buka/Bagikan)
  // sehingga PDF bisa langsung dibuka. Di browser: Web Share / anchor download.
  function batalShare(e) {
    const m = String(e?.message || e || "").toLowerCase();
    return m.includes("cancel") || m.includes("dismiss") || m.includes("abort");
  }
  // Buka file langsung di aplikasi penampil PDF; kalau gagal (mis. belum ada
  // aplikasi PDF), tampilkan sheet sistem sebagai cadangan.
  async function tampilPdf(uri, judul) {
    try {
      await FileOpener.open({ filePath: uri, contentType: "application/pdf" });
      return;
    } catch (e) {
      if (batalShare(e)) return;
    }
    try {
      await Share.share({ title: judul, files: [uri], dialogTitle: "Buka / bagikan PDF" });
    } catch (e) {
      if (!batalShare(e)) pdfMsg = "Tidak ada aplikasi pembuka PDF di HP ini.";
    }
  }
  async function unduhPdf() {
    if (!sel) return;
    pdfLoading = true; pdfMsg = "";
    try {
      let cfg; apiConfig.subscribe((v) => (cfg = v))();
      const res = await fetch(apiUrl("/kebun/" + sel.id + "/pdf"), {
        headers: { Authorization: "Bearer " + (cfg.token || ""), Accept: "application/pdf" },
      });
      if (!res.ok) throw 0;
      const blob = await res.blob();
      const fname = "infografis-kebun-" + sel.id + ".pdf";
      const base64 = await new Promise((resolve, reject) => {
        const r = new FileReader();
        r.onload = () => resolve(String(r.result).split(",")[1]);
        r.onerror = reject;
        r.readAsDataURL(blob);
      });
      if (Capacitor.isNativePlatform()) {
        const saved = await Filesystem.writeFile({ path: fname, data: base64, directory: Directory.Documents });
        pdfUri = saved.uri;
        pdfMsg = "✓ PDF tersimpan di folder Dokumen.";
        await tampilPdf(saved.uri, "Infografis " + labelKebun(sel));
      } else {
        const file = new File([blob], fname, { type: "application/pdf" });
        if (navigator.canShare && navigator.canShare({ files: [file] })) {
          await navigator.share({ files: [file], title: "Infografis " + labelKebun(sel) });
          pdfMsg = "✓ PDF dibagikan.";
        } else {
          const url = URL.createObjectURL(blob);
          const a = document.createElement("a");
          a.href = url; a.download = fname;
          document.body.appendChild(a); a.click(); a.remove();
          setTimeout(() => URL.revokeObjectURL(url), 10000);
          pdfMsg = "✓ PDF diunduh — cek folder Download lalu buka.";
        }
      }
    } catch (e) {
      if (!batalShare(e)) pdfMsg = "Gagal mengunduh PDF. Coba lagi.";
    }
    pdfLoading = false;
  }
  // Buka kembali PDF yang sudah tersimpan (langsung di penampil PDF).
  async function bukaPdf() {
    if (!pdfUri) return;
    await tampilPdf(pdfUri, "Infografis " + labelKebun(sel));
  }
  function tutup() { sel = null; logs = []; info = null; showZero = false; pdfUri = null; pdfMsg = ""; }  onMount(() => { onDestroy(() => { if (typeof window !== "undefined" && window.__ptBack) window.__ptBack = null; }); });
  $: if (typeof window !== "undefined") {
    window.__ptBack = sel ? () => { tutup(); return true; } : null;
  }
  function badge(s) { return s === "selesai" ? ["b-ok", "check_circle", "Selesai"] : s === "proses" ? ["b-warn", "autorenew", "Diproses"] : ["b-red", "error", "Terbuka"]; }
  function goLap(id) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: { tab: "laporan", openId: id } })); }
  function https(u) { return u && u.indexOf("http://") === 0 ? u.replace("http://", "https://") : u; }
</script>

<Page>
  <div class="pt-topbar">
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
    {#if !sel}
      <KebunSearch />
    {/if}
  </div>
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
          <div class="pt-metric link" on:click={() => { f = "all"; fKab = ""; }} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (f = "all")}>
            <div class="lbl ok"><span class="material-symbols-outlined">forest</span>Total Kebun</div>
            <div><div class="big">{list.length}</div><div class="sub ok">Terdaftar · ketuk untuk reset</div></div>
          </div>
          <div class="pt-metric link" on:click={() => { f = f === "urgent" ? "all" : "urgent"; document.getElementById("kebun-list")?.scrollIntoView({ behavior: "smooth" }); }} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (f = "urgent")}>
            <div class="lbl bad"><span class="material-symbols-outlined">warning</span>Perlu Perhatian</div>
            <div><div class="big bad">{nAktif}</div><div class="sub">Ada laporan aktif · ketuk untuk filter</div></div>
          </div>
          <div class="pt-metric">
            <div class="lbl ok"><span class="material-symbols-outlined">agriculture</span>Luas Dikelola</div>
            <div><div class="big">{fmtRibu(totDikelola)}</div><div class="sub ok">Ha · {list.length} kebun</div></div>
          </div>
          <div class="pt-metric">
            <div class="lbl"><span class="material-symbols-outlined" style="color:#74586a">map</span><span>Total Areal</span></div>
            <div><div class="big">{fmtRibu(totAreal)}</div><div class="sub">Ha sitaan Satgas PKH</div></div>
          </div>
        </div>
        {#if Object.keys(perKab).length > 1}
          <div class="pt-card" style="margin-top:12px">
            <div class="pt-top"><span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">location_on</span>Sebaran Kabupaten</span><span class="pt-count">ketuk untuk filter</span></div>
            <div class="kab-list">
              {#each Object.entries(perKab).sort((a, b) => b[1] - a[1]) as [kab, n]}
                <button class="kab-row" class:on={fKab === kab} on:click={() => { fKab = fKab === kab ? "" : kab; document.getElementById("kebun-list")?.scrollIntoView({ behavior: "smooth" }); }}>
                  <span>{kab}</span><b>{n} kebun<span class="material-symbols-outlined">chevron_right</span></b>
                </button>
              {/each}
            </div>
          </div>
        {/if}
      </section>

      {#if fKab}
        <button class="kab-active" on:click={() => (fKab = "")}>
          <span class="material-symbols-outlined">filter_alt</span>Filter: {fKab}<span class="material-symbols-outlined">close</span>
        </button>
      {/if}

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

      <section id="kebun-list">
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
              <div><h3 style="font-size:17px">{labelKebun(e)}</h3><p>{e.total} laporan · {e.open} terbuka · {e.proses} diproses · {e.selesai} selesai{#if e.kabupaten} · {e.kabupaten}{/if}{#if e.luas_dikelola} · {fmtHa(e.luas_dikelola)} dikelola{/if}</p></div>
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
        <h1 style="margin-top:8px">{labelKebun(sel)}</h1>
        <p>{sel.total} laporan terkait · terakhir {sel.terakhir || "—"}{#if info?.kabupaten} · {info.kabupaten}{/if}{#if info?.distrik} · {info.distrik}{/if}</p>
      </section>

      <section>
        <div class="pt-top"><h2 class="pt-h2">Informasi Kebun</h2>{#if loadingInfo}<span class="pt-count">Memuat…</span>{/if}</div>
        <div class="pt-card" style="margin-top:12px">
          <div class="pt-top"><span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">forest</span>Master Kebun</span>{#if info?.pt}<span class="pt-region">{info.pt}</span>{/if}</div>

          <div class="hero-duo">
            <div class="hero"><span class="hero-lbl">Total Areal</span><span class="hero-val">{fmtShort(info?.total_areal)} <small>Ha</small></span></div>
            <div class="hero green"><span class="hero-lbl">Luas Dikelola</span><span class="hero-val">{fmtShort(info?.luas_dikelola)} <small>Ha</small></span></div>
          </div>

          {#if arealSegs.length > 0}
            <p class="bar-title">Komposisi Areal</p>
            <div class="stackbar">
              {#each arealSegs as [label, v, color]}
                <div class="seg" style="flex:{v};background:{color}" title="{label}: {fmtHa(v)}"></div>
              {/each}
            </div>
            <div class="legend">
              {#each arealSegs as [label, v, color]}
                <span class="leg"><i style="background:{color}"></i>{label} · <b>{v && arealTot ? Math.round((v / arealTot) * 100) : 0}%</b></span>
              {/each}
            </div>
          {/if}

          {#if tanamSegs.length > 0}
            <p class="bar-title">Komposisi Areal Tanam</p>
            <div class="stackbar slim">
              {#each tanamSegs as [label, v, color]}
                <div class="seg" style="flex:{v};background:{color}" title="{label}: {fmtHa(v)}"></div>
              {/each}
            </div>
            <div class="legend">
              {#each tanamSegs as [label, v, color]}
                <span class="leg"><i style="background:{color}"></i>{label} · <b>{v && tanamTot ? Math.round((v / tanamTot) * 100) : 0}%</b></span>
              {/each}
            </div>
          {/if}

          <div class="kv-list">
            <div class="kv"><span>Sumber · Sukarela</span><b>{fmtHa(info?.sukarela)}</b></div>
            <div class="kv"><span>Sumber · Sepihak</span><b>{fmtHa(info?.sepihak)}</b></div>
            {#each infoNonZero.filter((r) => !["sukarela", "sepihak", "total_areal", "luas_dikelola"].includes(r.key)) as r}
              <div class="kv"><span>{r.label}</span><b>{fmtHa(r.v)}</b></div>
            {/each}
            {#if showZero}
              {#each infoZero.filter((r) => !["sukarela", "sepihak", "total_areal", "luas_dikelola"].includes(r.key)) as r}
                <div class="kv zero"><span>{r.label}</span><b>0 Ha</b></div>
              {/each}
            {/if}
          </div>
          {#if infoZero.length > 0}
            <button class="btn-more" on:click={() => (showZero = !showZero)}>{showZero ? "Sembunyikan data nol" : `Tampilkan ${infoZero.length} data nol`}</button>
          {/if}
          {#if info?.keterangan}<p class="info-ket">{info.keterangan}</p>{/if}
        </div>
      </section>

      <section>
        <h2 class="pt-h2">Dashboard Kebun</h2>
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
            <div>{@html ringkas(aiSummary.summary)}</div>
          {:else}
            <div><p>Belum ada summary tersimpan untuk kebun ini.</p></div>
          {/if}
          {#if aiMsg}<div class="notice">{aiMsg}</div>{/if}
          <button class="btn-ai" on:click={buatSummary} disabled={aiLoading}>{aiLoading ? "Menyusun…" : "✨ Buat Summary AI"}</button>
          {#if pdfMsg}<div class="notice">{pdfMsg}</div>{/if}
          <button class="btn-pdf" on:click={unduhPdf} disabled={pdfLoading}><span class="material-symbols-outlined">picture_as_pdf</span>{pdfLoading ? "Mengunduh…" : "Unduh PDF Infografis"}</button>
          {#if pdfUri}<button class="btn-open-pdf" on:click={bukaPdf}><span class="material-symbols-outlined">open_in_new</span>Buka PDF</button>{/if}
        </div>
      </section>

      <section>
        <div class="pt-top"><h2 class="pt-h2">Log Laporan Terkait</h2><span class="pt-count">{logs.length} laporan</span></div>
        {#if loadingLogs}<div class="pt-card" style="margin-top:12px"><p>Memuat…</p></div>{/if}
        <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
          {#each logs.slice(0, logLimit) as c}
            {@const [bc, ic, lb] = badge(c.status)}
            {@const komen = c.komentar || []}
            {@const attN = (c.dokumen_urls?.length || 0) + (c.links?.length || 0)}
            <div class="pt-card" on:click={() => (openId = openId === c.id ? null : c.id)} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && (openId = openId === c.id ? null : c.id)}>
              <div class="pt-top">
                <span class="pt-badge {bc}"><span class="material-symbols-outlined" style="font-size:18px">{ic}</span>{lb}</span>
                <span class="pt-count">#{c.id} · {c.tanggal || "—"}</span>
              </div>
              <div>
                <h3 style="font-size:16px">{c.permasalahan}</h3>
                <p>Oleh {c.pencatat || "Pelapor"}{#if komen.length} · {komen.length} tanggapan{/if}{#if attN} · {attN} lampiran{/if}</p>
              </div>
              {#if openId === c.id}
                <div class="lap-detail" style="margin-top:4px">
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
                </div>
                <div class="foot" on:click|stopPropagation={() => goLap(c.id)} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && goLap(c.id)}><span>Ubah / Tambah Info di Laporan</span><span class="material-symbols-outlined">arrow_forward</span></div>
              {:else}
                <div class="foot"><span>{komen.length ? "Lihat tanggapan" : "Lihat detail"}</span><span class="material-symbols-outlined">expand_more</span></div>
              {/if}
            </div>
          {:else}
            {#if !loadingLogs}
              <div class="pt-card">
                <div class="pt-top"><span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">description</span>Log Laporan</span></div>
                <div><p>Belum ada laporan untuk kebun ini.</p></div>
              </div>
            {/if}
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
  .pt-hbtn { width: 44px; height: 44px; border-radius: 50%; border: 1px solid #e9e2e7; background: #fff; color: #21452b; cursor: pointer; display: flex; align-items: center; justify-content: center; }
  .pt-hbtn .material-symbols-outlined { font-size: 22px; }
  .pt-header { display: flex; align-items: center; justify-content: space-between; }
  .pt-topbar { position: sticky; top: 0; z-index: 30; background: #fff; border-bottom: 1px solid #e9e2e7; padding-bottom: 8px; }
  .pt-topbar .pt-header { position: static; border-bottom: none; padding-bottom: 4px; }
  .pt-qwrap { display: flex; align-items: center; gap: 8px; background: #fff; border: 1px solid #428a55; border-radius: 14px; padding: 4px 6px 4px 12px; margin: 0 16px; box-shadow: 0 4px 16px rgba(33,69,43,.12); }
  .pt-qwrap .material-symbols-outlined { color: #428a55; }
  .pt-qwrap input { flex: 1; border: none; outline: none; min-height: 44px; font-size: 15px; font-family: inherit; background: transparent; color: #140f13; }
  .pt-qx { width: 36px; height: 36px; border-radius: 50%; border: none; background: #f4f0f3; color: #74586a; cursor: pointer; font-size: 14px; }
  .back-link { display: inline-flex; align-items: center; gap: 6px; background: none; border: none; color: #326740; font-weight: 700; font-size: 14px; cursor: pointer; padding: 0; }
  .btn-ai { width: 100%; min-height: 52px; border: none; border-radius: 12px; background: #21452b; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; }
  .btn-ai:disabled { opacity: .6; }
  .btn-pdf { width: 100%; min-height: 52px; margin-top: 8px; border: 1px solid #a22a36; border-radius: 12px; background: #fff; color: #a22a36; font-size: 15px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; font-family: inherit; }
  .btn-pdf:disabled { opacity: .6; }
  .btn-pdf .material-symbols-outlined { font-size: 21px; }
  .btn-open-pdf { width: 100%; min-height: 52px; margin-top: 8px; border: none; border-radius: 12px; background: #21452b; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; font-family: inherit; }
  .btn-open-pdf .material-symbols-outlined { font-size: 21px; }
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
  /* detail laporan ala kartu — tanpa label bertitik dua */
  .lap-detail { display: flex; flex-direction: column; gap: 8px; border-top: 1px dashed #e9e2e7; padding-top: 10px; }
  .lap-row { display: flex; gap: 10px; align-items: flex-start; background: #f4f0f3; border-radius: 12px; padding: 10px 12px; }
  .lap-row .material-symbols-outlined { font-size: 20px; color: #326740; flex: none; margin-top: 1px; }
  .lap-row .material-symbols-outlined.warn { color: #e0a100; }
  .lap-cap { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; font-weight: 800; color: #74586a; margin-bottom: 2px; }
  .lap-row p, .lap-rtl p { margin: 0 !important; font-size: 13.5px !important; color: #140f13; }
  .lap-rtl { display: flex; gap: 10px; align-items: flex-start; background: #eef7f0; border: 1px solid #badec4; border-radius: 12px; padding: 10px 12px; }
  .lap-rtl .material-symbols-outlined { font-size: 20px; color: #21452b; flex: none; margin-top: 1px; }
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
  /* info kebun */
  .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 12px; }
  .info-cell { background: #f4f0f3; border-radius: 10px; padding: 8px 10px; display: flex; flex-direction: column; gap: 2px; }
  .info-lbl { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #74586a; font-weight: 700; }
  .info-val { font-size: 14px; font-weight: 800; color: #21452b; }
  .info-ket { margin: 10px 0 0 !important; font-size: 13px !important; color: #74586a !important; font-style: italic; }
  /* hero + komposisi areal */
  .hero-duo { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; }
  .hero { background: linear-gradient(135deg, #140f13, #3a2b33); border-radius: 14px; padding: 12px 14px; display: flex; flex-direction: column; gap: 2px; }
  .hero.green { background: linear-gradient(135deg, #21452b, #428a55); }
  .hero-lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; font-weight: 700; color: rgba(255,255,255,.75); }
  .hero-val { font-size: 23px; font-weight: 800; color: #fff; }
  .hero-val small { font-size: 12px; font-weight: 600; opacity: .8; }
  .bar-title { margin: 14px 0 6px !important; font-size: 11px !important; text-transform: uppercase; letter-spacing: .05em; color: #74586a !important; font-weight: 700; }
  .stackbar { display: flex; height: 16px; border-radius: 99px; overflow: hidden; background: #f4f0f3; gap: 2px; }
  .stackbar.slim { height: 10px; }
  .stackbar .seg { min-width: 3px; }
  .stackbar .seg:first-child { border-radius: 99px 0 0 99px; }
  .stackbar .seg:last-child { border-radius: 0 99px 99px 0; }
  .legend { display: flex; flex-wrap: wrap; gap: 6px 12px; margin-top: 8px; }
  .leg { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #74586a; }
  .leg i { width: 10px; height: 10px; border-radius: 3px; display: inline-block; }
  .leg b { color: #140f13; }
  .kv-list { display: flex; flex-direction: column; margin-top: 14px; border-top: 1px solid #e9e2e7; }
  .kv { display: flex; justify-content: space-between; align-items: center; padding: 9px 2px; border-bottom: 1px solid #f4f0f3; font-size: 13.5px; }
  .kv span { color: #74586a; }
  .kv b { color: #140f13; }
  .kv.zero { opacity: .45; }
  /* sebaran kabupaten */
  .kab-list { display: flex; flex-direction: column; gap: 6px; margin-top: 12px; }
  .kab-row { display: flex; justify-content: space-between; align-items: center; background: #f4f0f3; border: 1px solid transparent; border-radius: 10px; padding: 9px 12px; font-size: 13.5px; cursor: pointer; width: 100%; font-family: inherit; color: #140f13; }
  .kab-row b { color: #21452b; display: inline-flex; align-items: center; gap: 2px; }
  .kab-row b .material-symbols-outlined { font-size: 18px; }
  .kab-row.on { background: #eef7f0; border-color: #428a55; }
  .kab-active { display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; margin-top: 12px; min-height: 46px; border-radius: 14px; border: 1px solid #428a55; background: #eef7f0; color: #21452b; font-weight: 700; font-size: 14px; cursor: pointer; font-family: inherit; }
  .kab-active .material-symbols-outlined { font-size: 19px; }
  .pt-metric.link { cursor: pointer; }
  .pt-metric.link:active { transform: scale(.98); }
  /* ringkasan AI — :global agar berlaku di dalam {@html} */
  :global(.sum-body) { display: flex; flex-direction: column; gap: 8px; }
  :global(.sum-total) { display: flex; align-items: center; gap: 8px; background: #21452b; color: #fff; font-weight: 800; font-size: 14px; border-radius: 12px; padding: 10px 12px; }
  :global(.sum-total .material-symbols-outlined) { font-size: 20px; }
  :global(.sum-cap) { margin: 4px 0 0 !important; font-size: 11px !important; text-transform: uppercase; letter-spacing: .05em; font-weight: 800; color: #428a55 !important; }
  :global(.sum-urg) { display: flex; gap: 8px; align-items: flex-start; background: #faebec; border: 1px solid #e5a3ab; border-radius: 12px; padding: 10px 12px; font-size: 13.5px; color: #140f13; }
  :global(.sum-urg .material-symbols-outlined) { font-size: 20px; color: #a22a36; flex: none; }
  :global(.sum-act) { display: flex; gap: 10px; align-items: flex-start; background: #eef7f0; border: 1px solid #badec4; border-radius: 12px; padding: 10px 12px; font-size: 13.5px; color: #140f13; }
  :global(.sum-num) { width: 22px; height: 22px; border-radius: 50%; background: #21452b; color: #fff; font-size: 12px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex: none; }
  :global(.sum-li) { display: flex; gap: 8px; align-items: flex-start; font-size: 13.5px; color: #140f13; padding: 0 2px; }
  :global(.sum-dot) { width: 6px; height: 6px; border-radius: 50%; background: #428a55; flex: none; margin-top: 6px; }
  /* markdown ringkasan AI — :global agar berlaku di dalam {@html} */
  :global(.md-body) { display: flex; flex-direction: column; gap: 8px; font-size: 14px; color: #140f13; }
  :global(.md-body .md-h) { margin: 6px 0 0; color: #21452b; font-size: 15px; }
  :global(.md-body .md-p) { margin: 0; font-size: 14px; line-height: 1.55; }
  :global(.md-body .md-list) { margin: 0; padding-left: 20px; display: flex; flex-direction: column; gap: 4px; font-size: 14px; }
  /* markdown ringkasan AI — tabel jadi kartu list agar muat di HP */
  :global(.md-cards) { display: flex; flex-direction: column; gap: 8px; }
  :global(.md-card) { background: #f8f5f7; border: 1px solid #e9e2e7; border-radius: 12px; padding: 10px 12px; display: flex; flex-direction: column; gap: 8px; }
  :global(.md-cell) { display: flex; flex-direction: column; gap: 3px; font-size: 13.5px; line-height: 1.5; }
  :global(.md-cell + .md-cell) { border-top: 1px dashed #e9e2e7; padding-top: 8px; }
  :global(.md-cap) { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .05em; font-weight: 800; color: #74586a; margin-bottom: 2px; }
</style>
