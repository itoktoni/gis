<script>
  import { App, View, Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { apiConfig, laporanFilter } from "./js/api.js";
  import Dashboard from "./pages/Dashboard.svelte";
  import Peta from "./pages/Peta.svelte";
  import Kebun from "./pages/Kebun.svelte";
  import Catat from "./pages/Catat.svelte";
  import Laporan from "./pages/Laporan.svelte";
  import Setting from "./pages/Setting.svelte";
  import Login from "./pages/Login.svelte";

  let tab = "dashboard";
  let authed = false;
  const f7params = { name: "PalmTrack BOD", theme: "md" };
  const menus = [
    { id: "dashboard", icon: "home", label: "Beranda" },
    { id: "kebun", icon: "forest", label: "Kebun" },
    { id: "catat", icon: "add_circle", label: "Catat" },
    { id: "laporan", icon: "description", label: "Laporan" },
    { id: "setting", icon: "settings", label: "Setting" },
  ];
  function onGoto(e) {
    const d = e.detail;
    if (typeof d === "string") { tab = d; return; }
    if (d && typeof d.tab === "string") {
      if (d.filter) laporanFilter.set(d.filter);
      tab = d.tab;
    }
  }
  onMount(() => {
    window.addEventListener("pt:tab", onGoto);
    let v; apiConfig.subscribe((x) => (v = x))(); authed = !!(v.token && v.token.length > 5);
    return () => window.removeEventListener("pt:tab", onGoto);
  });
  apiConfig.subscribe((v) => { authed = !!(v.token && v.token.length > 5); if (!authed) tab = "dashboard"; });
</script>

<App {...f7params}>
  <View main>
    <Page>
      {#if !authed}
        <Login on:ok={() => (authed = true)} />
      {:else}
        {#if tab === "dashboard"}<Dashboard />
        {:else if tab === "kebun"}<Kebun />
        {:else if tab === "catat"}<Catat />
        {:else if tab === "laporan"}<Laporan />
        {:else if tab === "peta"}<Peta />
        {:else}<Setting />{/if}
        <nav class="pt-tabbar" aria-label="Menu Utama">
          {#each menus as m}
            <button class:active={tab === m.id} on:click={() => (tab = m.id)} aria-current={tab === m.id ? "page" : undefined}>
              <span class="material-symbols-outlined">{m.icon}</span>
              <span class="tlabel">{m.label}</span>
            </button>
          {/each}
        </nav>
        <div style="height:110px"></div>
      {/if}
    </Page>
  </View>
</App>

<style>
  .pt-tabbar {
    position: fixed; left: 12px; right: 12px; bottom: calc(12px + env(safe-area-inset-bottom)); z-index: 50;
    background: #fff; border: 1px solid #e9e2e7; border-radius: 24px;
    display: grid; grid-template-columns: repeat(5, 1fr);
    max-width: 696px; margin: 0 auto; padding: 6px;
    box-shadow: 0 12px 32px rgba(12,24,15,.16);
  }
  .pt-tabbar button {
    background: none; border: none; border-radius: 18px; cursor: pointer;
    display: flex; flex-direction: column; align-items: center; justify-content: center;
    gap: 3px; min-height: 62px; padding: 8px 2px 6px;
    color: #74586a; font-size: 11.5px; font-weight: 600; font-family: "Geist", sans-serif;
  }
  .pt-tabbar button .material-symbols-outlined { font-size: 25px; line-height: 1; }
  .pt-tabbar button.active { background: #eef7f0; color: #21452b; }
  .pt-tabbar button.active .material-symbols-outlined { font-variation-settings: "FILL" 1; }
</style>
