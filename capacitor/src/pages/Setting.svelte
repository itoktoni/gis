<script>
  import { Page } from "framework7-svelte";
  import { onMount } from "svelte";
  import { apiConfig, apiFetch } from "../js/api.js";
  import KebunSearch from "../components/KebunSearch.svelte";
  let cfg = { baseUrl: "", token: "" };
  let me = null, msg = "";
  let cur = "", nw = "", nw2 = "", busyPw = false;
  apiConfig.subscribe((v) => (cfg = { ...v }));
  $: u = me?.user ?? me?.data?.user ?? me?.data ?? me ?? {};
  $: meName = u.name || u.email || "Pengguna Kebun";
  $: meEmail = u.email || "—";
  $: meRole = u.role || (cfg.token ? "Terhubung" : "Belum login");
  function save() { apiConfig.set(cfg); msg = "Config tersimpan di HP ini."; }
  async function loadMe(silent) {
    try { me = await apiFetch("/me"); if (!silent) msg = "Profile dimuat."; }
    catch { if (!silent) msg = "Gagal memuat profile."; }
  }
  async function gantiPassword() {
    if (!cur || !nw) { msg = "Isi password lama & baru dulu."; return; }
    if (nw !== nw2) { msg = "Konfirmasi password baru tidak sama."; return; }
    if (nw.length < 8) { msg = "Password baru minimal 8 karakter."; return; }
    busyPw = true; msg = "";
    try {
      await apiFetch("/me", { method: "PUT", body: { current_password: cur, password: nw, password_confirmation: nw2 } });
      msg = "✓ Password berhasil diganti.";
      cur = nw = nw2 = "";
    } catch (e) {
      const errs = e.data?.errors ? Object.values(e.data.errors).flat().join(" ") : "";
      msg = "Gagal: " + (errs || e.data?.message || "koneksi bermasalah.");
    }
    busyPw = false;
  }
  function logout() { cfg.token = ""; apiConfig.set(cfg); me = null; }
  const APP_VERSION_CODE = 3;
  let updMsg = "", busyUpd = false;
  async function cekUpdate() {
    busyUpd = true; updMsg = "Mengecek update…";
    try {
      const v = await apiFetch("/app/version");
      if ((v.version_code ?? 0) > APP_VERSION_CODE && v.apk_url) {
        updMsg = "Versi baru " + (v.version_name || v.version_code) + " tersedia, mengunduh…";
        window.open(v.apk_url, "_system");
      } else {
        updMsg = "✓ Sudah versi terbaru (" + (v.version_name || APP_VERSION_CODE) + ").";
      }
    } catch { updMsg = "Gagal mengecek update."; }
    busyUpd = false;
  }
  onMount(() => loadMe(true));
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
    <KebunSearch />
  </div>
  <div class="pt-wrap">
    <section class="pt-greet">
      <h1>Pengaturan</h1>
      <p>Masuk sebagai {meEmail}</p>
    </section>

    <div class="pt-card">
      <div class="pt-top">
        <span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">check_circle</span>{cfg.token ? "Akun Aktif" : "Akun"}</span>
        <span class="pt-region">{meRole}</span>
      </div>
      <div class="prof-row">
        <div class="prof-ava">{(meName || "P").trim().charAt(0).toUpperCase()}</div>
        <div><h3>{meName}</h3><p>{meEmail}</p></div>
      </div>
    </div>

    <section>
      <h2 class="pt-h2">Ganti Password</h2>
      <div class="pt-card" style="margin-top:12px">
        <div class="pt-search"><span class="material-symbols-outlined">lock</span><input type="password" bind:value={cur} placeholder="Password lama" autocomplete="current-password" /></div>
        <div class="pt-search" style="margin-top:8px"><span class="material-symbols-outlined">key</span><input type="password" bind:value={nw} placeholder="Password baru (min 8)" autocomplete="new-password" /></div>
        <div class="pt-search" style="margin-top:8px"><span class="material-symbols-outlined">key</span><input type="password" bind:value={nw2} placeholder="Ulangi password baru" autocomplete="new-password" /></div>
        <button class="btn-save" on:click={gantiPassword} disabled={busyPw}>{busyPw ? "Menyimpan…" : "Simpan Password"}</button>
      </div>
    </section>

    <section>
      <h2 class="pt-h2">Update Aplikasi</h2>
      <div class="pt-card" style="margin-top:12px">
        <p class="pt-count" style="margin:0 0 8px">Versi terpasang: 1.2.0 (3). Klik tombol untuk cek & unduh APK terbaru tanpa Playstore.</p>
        <button class="btn-save" on:click={cekUpdate} disabled={busyUpd}>{busyUpd ? "Mengecek…" : "⬇ Cek & Download Update"}</button>
        {#if updMsg}<p class="pt-count" style="margin:8px 0 0">{updMsg}</p>{/if}
      </div>
    </section>

    <section>
      <h2 class="pt-h2">Koneksi API</h2>
      <p class="pt-count" style="margin:6px 0 0">Bisa diganti & tersimpan otomatis di HP.</p>
      <div class="pt-search" style="margin-top:12px">
        <span class="material-symbols-outlined">dns</span>
        <input bind:value={cfg.baseUrl} placeholder="https://kalteng2.test/api" />
      </div>
      <div class="pt-filters" style="margin-top:12px;grid-template-columns:1fr 1fr">
        <button class="on" on:click={save}>Simpan</button>
        <button on:click={() => logout()}>Keluar</button>
      </div>
    </section>

    {#if msg}<div class="notice">{msg}</div>{/if}
  </div>
</Page>

<style>
  .prof-row { display: flex; gap: 12px; align-items: center; }
  .prof-ava { width: 54px; height: 54px; border-radius: 50%; background: linear-gradient(135deg, #21452b, #428a55); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: 800; flex: none; }
  .btn-save { width: 100%; min-height: 50px; border: none; border-radius: 12px; background: #428a55; color: #fff; font-size: 15px; font-weight: 700; cursor: pointer; margin-top: 10px; }
  .btn-save:disabled { opacity: .6; }
</style>
