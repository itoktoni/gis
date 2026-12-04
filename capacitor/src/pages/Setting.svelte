<script>
  import { Page } from "framework7-svelte";
  import { apiConfig, apiFetch } from "../js/api.js";
  let cfg = { baseUrl: "", token: "" };
  let email = "", password = "", me = null, msg = "", q = "";
  apiConfig.subscribe((v) => (cfg = { ...v }));
  $: meName = me?.data?.name ?? me?.name ?? me?.data?.email ?? me?.email ?? "Pengguna Kebun";
  $: meRole = me?.data?.role ?? me?.role ?? (cfg.token ? "Terhubung" : "Belum login");
  function save() { apiConfig.set(cfg); msg = "Config tersimpan di HP ini."; }
  async function login() {
    msg = "Menghubungkan…";
    try {
      const r = await apiFetch("/login", { method: "POST", body: { email, password } });
      const t = r?.token ?? r?.data?.token ?? "";
      if (t) { cfg.token = t; apiConfig.set(cfg); msg = "Login OK, token tersimpan."; loadMe(); }
      else msg = JSON.stringify(r);
    } catch (e) { msg = "Login gagal: " + JSON.stringify(e.data ?? e); }
  }
  async function loadMe() { try { me = await apiFetch("/me"); msg = "Profile dimuat."; } catch (e) { msg = "Gagal: " + JSON.stringify(e.data ?? e); } }
  function logout() { cfg.token = ""; apiConfig.set(cfg); me = null; msg = "Token dihapus."; }
</script>

<Page>
  <div class="pt-header">
    <div class="pt-brand"><span class="logo material-symbols-outlined">forest</span><span>PalmTrack BOD</span></div>
  </div>
  <div class="pt-wrap">
    <section class="pt-greet">
      <h1>Pengaturan</h1>
      <p>{cfg.baseUrl} · {cfg.token ? "Terhubung" : "Belum login"}</p>
    </section>

    <div class="pt-card">
      <div class="pt-top">
        <span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">check_circle</span>{cfg.token ? "Akun Aktif" : "Akun"}</span>
        <span class="pt-region">{meRole}</span>
      </div>
      <div><h3>{meName}</h3><p>{cfg.baseUrl || "Base URL belum diisi"}</p></div>
      <div class="foot"><span>Kelola di bawah</span><span class="material-symbols-outlined">arrow_downward</span></div>
    </div>

    <section>
      <h2 class="pt-h2">Angka Koneksi</h2>
      <div class="pt-metrics" style="margin-top:12px">
        <div class="pt-metric">
          <div class="lbl ok"><span class="material-symbols-outlined">dns</span>Server</div>
          <div><div class="big" style="font-size:16px;word-break:break-all">{(cfg.baseUrl || "—").replace("https://", "")}</div><div class="sub ok">Base URL API</div></div>
        </div>
        <div class="pt-metric">
          <div class="lbl {cfg.token ? 'ok' : 'bad'}"><span class="material-symbols-outlined">key</span>Token</div>
          <div><div class="big {cfg.token ? '' : 'bad'}" style="font-size:22px">{cfg.token ? "Aktif" : "Kosong"}</div><div class="sub">{cfg.token ? "Siap dipakai" : "Perlu login"}</div></div>
        </div>
      </div>
    </section>

    <section>
      <h2 class="pt-h2"><label for="set-q">Koneksi API</label></h2>
      <p class="pt-count" style="margin:6px 0 0">Bisa diganti & tersimpan otomatis di HP.</p>
      <div class="pt-search" style="margin-top:12px">
        <span class="material-symbols-outlined">dns</span>
        <input id="set-q" bind:value={cfg.baseUrl} placeholder="https://kalteng2.test/api" />
      </div>
      <div class="pt-search" style="margin-top:8px">
        <span class="material-symbols-outlined">key</span>
        <input bind:value={cfg.token} placeholder="Paste token Sanctum" />
      </div>
      <div class="pt-filters" style="margin-top:12px;grid-template-columns:1fr 1fr">
        <button class="on" on:click={save}>Simpan</button>
        <button on:click={loadMe}>Tes /me</button>
      </div>
    </section>

    <section>
      <h2 class="pt-h2">Akun / Profile</h2>
      <div class="pt-card" style="margin-top:12px">
        <div class="pt-search"><span class="material-symbols-outlined">mail</span><input type="email" bind:value={email} placeholder="Email" /></div>
        <div class="pt-search" style="margin-top:8px"><span class="material-symbols-outlined">lock</span><input type="password" bind:value={password} placeholder="Password" /></div>
        <div class="pt-filters" style="margin-top:12px;grid-template-columns:1fr 1fr">
          <button class="on" on:click={login}>Masuk</button>
          <button on:click={logout}>Keluar</button>
        </div>
      </div>
    </section>

    {#if msg}<div class="notice">{msg}</div>{/if}
    {#if me}
      <div class="pt-card"><div class="pt-top"><span class="pt-badge b-ok"><span class="material-symbols-outlined" style="font-size:18px">person</span>Profile</span></div><p style="word-break:break-all;font-size:12px">{JSON.stringify(me)}</p></div>
    {/if}
  </div>
</Page>
