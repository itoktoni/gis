<script>
  import { Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { apiFetch, currentTab } from "../js/api.js";
  import KebunSearch from "../components/KebunSearch.svelte";
  let aktif = 0, total = 0, selesai = 0, kebunTotal = 0;
  function go(t, filter) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: filter ? { tab: t, filter } : t })); }
  async function load() {
    try {
      const d = await apiFetch("/masalah");
      const l = d?.data ?? [];
      total = l.length;
      aktif = l.filter((x) => x.status !== "selesai").length;
      selesai = l.filter((x) => x.status === "selesai").length;
    } catch {}
    try {
      const p = await apiFetch("/kebun/summary");
      kebunTotal = (p?.data ?? []).length;
    } catch {}
  }
  onMount(load);
  onMount(() => {
    const h = async () => {
      let t; currentTab.subscribe((v) => (t = v))();
      if (t === "dashboard") { try { await load(); } finally { window.dispatchEvent(new CustomEvent("pt:refreshed")); } }
    };
    window.addEventListener("pt:refresh", h);
    return () => window.removeEventListener("pt:refresh", h);
  });
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
    <KebunSearch />
  </div>
  <div class="pt-wrap">
    <section class="pt-greet">
      <h1>Laporan Kebun Hari Ini</h1>
      <p>Pembaruan terakhir pukul 09.00 WIB · {aktif} laporan aktif</p>
    </section>

    <div class="pt-alert">
      <div class="row">
        <span class="material-symbols-outlined" style="font-size:28px;color:#ff6666">warning</span>
        <div><h2>{aktif} Kasus Perlu Perhatian</h2><p>Laporan aktif yang tercatat dari lapangan.</p></div>
      </div>
      <button on:click={() => go("kebun")}>Lihat Kebun Bermasalah <span class="material-symbols-outlined">arrow_downward</span></button>
    </div>

    <section>
      <h2 class="pt-h2">Angka Penting Bulan Ini</h2>
      <div class="pt-metrics" style="margin-top:12px">
        <div class="pt-metric link" on:click={() => go("kebun")} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && go("kebun")}>
          <div class="lbl ok"><span class="material-symbols-outlined">forest</span>Total Kebun</div>
          <div><div class="big">{kebunTotal}</div><div class="sub ok">Kebun terdaftar · ketuk</div></div>
        </div>
        <div class="pt-metric link" on:click={() => go("laporan", "urgent")} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && go("laporan", "urgent")}>
          <div class="lbl bad"><span class="material-symbols-outlined">gavel</span>Kasus</div>
          <div><div class="big bad">{aktif} Kasus</div><div class="sub">Menunggu tindak lanjut · ketuk</div></div>
        </div>
      </div>
    </section>

    <section>
      <div class="pt-top"><h2 class="pt-h2">Ringkasan Laporan</h2></div>
      <div class="pt-card" style="margin-top:12px">
        <div><h3>{total} Laporan Tercatat</h3><p>{selesai} selesai · {aktif} masih aktif. Buka menu Laporan untuk daftar lengkap.</p></div>
        <div class="foot" on:click={() => go("laporan")} role="button" tabindex="0" on:keypress={(e) => e.key === "Enter" && go("laporan")}><span>Buka Daftar Laporan</span><span class="material-symbols-outlined">arrow_forward</span></div>
      </div>
    </section>
  </div>
</Page>

<style>
  .pt-metric.link { cursor: pointer; }
  .pt-metric.link:active { transform: scale(.98); }
</style>
