<script>
  import { App, View, Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { apiConfig, laporanFilter, laporanOpen, currentTab } from "./js/api.js";
  import { App as CapApp } from "@capacitor/app";
  import { Capacitor } from "@capacitor/core";
  import Dashboard from "./pages/Dashboard.svelte";
  import Peta from "./pages/Peta.svelte";
  import Kebun from "./pages/Kebun.svelte";
  import Catat from "./pages/Catat.svelte";
  import Laporan from "./pages/Laporan.svelte";
  import Setting from "./pages/Setting.svelte";
  import Login from "./pages/Login.svelte";

  let tab = "dashboard";
  let authed = false;
  let toast = "";
  let lastBack = 0, toastTimer = null;
  function showToast(t) {
    toast = t;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => (toast = ""), 2000);
  }
  function onBack() {
    // 1. halaman dalam (detail kebun / detail laporan / edit) tangani sendiri
    try { if (typeof window.__ptBack === "function" && window.__ptBack()) return; } catch {}
    // 2. tab peta kembali ke kebun
    if (authed && tab === "peta") { tab = "kebun"; return; }
    // 3. tab lain kembali ke beranda
    if (authed && tab !== "dashboard") { tab = "dashboard"; return; }
    // 4. terakhir: konfirmasi keluar (tekan 2x)
    const now = Date.now();
    if (now - lastBack < 2000) {
      if (Capacitor.isNativePlatform()) CapApp.exitApp();
      else toast = "";
    } else {
      lastBack = now;
      showToast("Tekan sekali lagi untuk keluar");
    }
  }
  const f7params = { name: "PalmTrack BOD", theme: "md" };
  const menus = [
    { id: "dashboard", icon: "home", label: "Beranda" },
    { id: "kebun", icon: "forest", label: "Kebun" },
    { id: "catat", icon: "add_circle", label: "Catat" },
    { id: "laporan", icon: "description", label: "Laporan" },
    { id: "setting", icon: "settings", label: "Setting" },
  ];
  $: currentTab.set(tab);
  let refreshing = false;
  function manualRefresh() {
    if (refreshing) return;
    refreshing = true;
    window.dispatchEvent(new CustomEvent("pt:refresh"));
    const t = setTimeout(() => (refreshing = false), 8000);
    window.addEventListener("pt:refreshed", () => { clearTimeout(t); refreshing = false; }, { once: true });
  }
  function onGoto(e) {
    const d = e.detail;
    if (typeof d === "string") { tab = d; return; }
    if (d && typeof d.tab === "string") {
      if (d.filter) laporanFilter.set(d.filter);
      if (d.openId) laporanOpen.set(d.openId);
      tab = d.tab;
    }
  }
  onMount(() => {
    window.addEventListener("pt:tab", onGoto);
    let v; apiConfig.subscribe((x) => (v = x))(); authed = !!(v.token && v.token.length > 5);
    let backSub = null;
    if (Capacitor.isNativePlatform()) {
      CapApp.addListener("backButton", onBack).then((h) => (backSub = h)).catch(() => {});
    }
    return () => {
      window.removeEventListener("pt:tab", onGoto);
      backSub?.remove();
    };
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
        <button class="pt-refresh" class:spin={refreshing} on:click={manualRefresh} aria-label="Muat ulang" disabled={refreshing}>
          <span class="material-symbols-outlined">refresh</span>
        </button>
        <div style="height:130px"></div>
        <nav class="pt-tabbar" aria-label="Menu Utama">
          {#each menus as m}
            <button class:active={tab === m.id} on:click={() => (tab = m.id)} aria-current={tab === m.id ? "page" : undefined}>
              <span class="material-symbols-outlined">{m.icon}</span>
              <span class="tlabel">{m.label}</span>
            </button>
          {/each}
        </nav>
        {#if toast}<div class="exit-toast">{toast}</div>{/if}
      {/if}
    </Page>
  </View>
</App>

<style>
  .pt-tabbar {
    position: fixed; left: 12px; right: 12px; bottom: 0; z-index: 100;
    background: #fff; border: 1px solid #e9e2e7; border-bottom: none; border-radius: 24px 24px 0 0;
    display: grid; grid-template-columns: repeat(5, 1fr);
    max-width: 696px; margin: 0 auto; padding: 6px;
    padding-bottom: calc(6px + env(safe-area-inset-bottom));
    box-shadow: 0 -8px 32px rgba(12,24,15,.14);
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
  .exit-toast {
    position: fixed; left: 50%; bottom: calc(110px + env(safe-area-inset-bottom)); transform: translateX(-50%);
    background: #140f13; color: #fff; font-size: 13.5px; font-weight: 600;
    padding: 12px 20px; border-radius: 999px; z-index: 100; white-space: nowrap;
    box-shadow: 0 8px 24px rgba(0,0,0,.3);
  }
  .pt-refresh {
    position: fixed; right: 14px; bottom: calc(104px + env(safe-area-inset-bottom)); z-index: 100;
    width: 46px; height: 46px; border-radius: 50%; border: 1px solid #e9e2e7;
    background: #fff; color: #21452b; cursor: pointer; display: flex; align-items: center; justify-content: center;
    box-shadow: 0 6px 20px rgba(12,24,15,.18);
  }
  .pt-refresh .material-symbols-outlined { font-size: 24px; }
  .pt-refresh:disabled { opacity: .6; }
  .pt-refresh.spin .material-symbols-outlined { animation: pt-spin 1s linear infinite; }
  @keyframes pt-spin { to { transform: rotate(360deg); } }
</style>
