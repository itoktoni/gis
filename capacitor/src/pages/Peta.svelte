<script>
  import { Page } from "framework7-svelte";
  import { onMount, onDestroy } from "svelte";
  import L from "leaflet";
  import { apiFetch } from "../js/api.js";
  import KebunSearch from "../components/KebunSearch.svelte";
  function go(t) { window.dispatchEvent(new CustomEvent("pt:tab", { detail: t })); }
  function backHandler() { go("kebun"); return true; }
  $: if (typeof window !== "undefined") window.__ptBack = backHandler;
  let mapEl, count = 0, offline = false, spots = [];
  onMount(async () => {
    onDestroy(() => { if (window.__ptBack === backHandler) window.__ptBack = null; });
    const map = L.map(mapEl, { zoomControl: false }).setView([-2.2, 113.9], 8);
    L.control.zoom({ position: "bottomright" }).addTo(map);
    L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19 }).addTo(map);
    try {
      const d = await apiFetch("/absensi/kunjungan");
      const l = d?.data ?? d ?? [];
      (Array.isArray(l) ? l : []).forEach((p, i) => {
        const la = p.lat ?? p.latitude, ln = p.lng ?? p.longitude;
        if (la && ln) {
          count++;
          const nama = p.nama || p.kebun || `Titik ${i + 1}`;
          spots = [...spots, { nama, daerah: p.daerah || "Kalteng", desc: p.catatan || p.tanggal || "Titik kunjungan lapangan." }];
          L.marker([la, ln]).addTo(map).bindPopup(`<b>${nama}</b>`);
        }
      });
    } catch { offline = true; }
    if (!count) {
      spots = [
        { nama: "Blok A-12", daerah: "Divisi 1", desc: "Contoh titik — hubungkan API untuk data live." },
        { nama: "Blok B-07", daerah: "Divisi 2", desc: "Contoh titik — hubungkan API untuk data live." },
        { nama: "Blok C-03", daerah: "Divisi 1", desc: "Contoh titik — hubungkan API untuk data live." },
      ];
      spots.forEach((s, i) => { const c = [[-2.15, 113.85], [-2.28, 114.0], [-2.1, 114.1]][i]; L.marker(c).addTo(map).bindPopup(`<b>${s.nama}</b>`); });
    }
    setTimeout(() => map.invalidateSize(), 400);
  });
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><button class="pt-back" on:click={() => go("kebun")} aria-label="Kembali"><span class="material-symbols-outlined">arrow_back</span></button><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
    <KebunSearch />
  </div>
  <div class="pt-wrap">
    <section class="pt-greet">
      <h1>Peta Kebun Hari Ini</h1>
      <p>{count ? `${count} titik live dari server` : "3 titik contoh"} · Kalimantan Tengah</p>
    </section>

    {#if offline}
      <div class="pt-alert">
        <div class="row">
          <span class="material-symbols-outlined" style="font-size:28px;color:#ff6666">satellite_alt</span>
          <div><h2>Mode Offline</h2><p>Peta tampil contoh. Atur URL & token di Setting untuk titik live.</p></div>
        </div>
      </div>
    {/if}

    <section>
      <h2 class="pt-h2">Angka Peta</h2>
      <div class="pt-metrics" style="margin-top:12px">
        <div class="pt-metric">
          <div class="lbl ok"><span class="material-symbols-outlined">location_on</span>Titik Aktif</div>
          <div><div class="big">{count || 3}</div><div class="sub ok">Titik kunjungan</div></div>
        </div>
        <div class="pt-metric">
          <div class="lbl"><span class="material-symbols-outlined">grid_on</span>Blok</div>
          <div><div class="big">3</div><div class="sub">Blok terpantau</div></div>
        </div>
      </div>
    </section>

    <section>
      <h2 class="pt-h2">Sebaran Blok</h2>
      <div class="map-wrap" style="margin-top:12px"><div bind:this={mapEl}></div></div>
    </section>

    <section>
      <div class="pt-top"><h2 class="pt-h2">Daftar Titik</h2><span class="pt-count">Menampilkan {spots.length} titik</span></div>
      <div style="display:flex;flex-direction:column;gap:12px;margin-top:12px">
        {#each spots as s}
          <div class="pt-card">
            <div class="pt-top">
              <span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">check_circle</span>Terpantau</span>
              <span class="pt-region">{s.daerah}</span>
            </div>
            <div><h3>{s.nama}</h3><p>{s.desc}</p></div>
            <div class="foot"><span>Buka Laporan Lengkap</span><span class="material-symbols-outlined">arrow_forward</span></div>
          </div>
        {/each}
      </div>
    </section>
  </div>
</Page>
