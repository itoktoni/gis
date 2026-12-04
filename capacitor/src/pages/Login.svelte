<script>
  import { apiConfig, apiFetch } from "../js/api.js";
  import { createEventDispatcher } from "svelte";
  import apnLogo from "../assets/icon.jpg";
  import k3Logo from "../assets/k3.png";
  const dispatch = createEventDispatcher();
  let email = "", password = "", msg = "", busy = false, showCfg = false;
  let cfg = { baseUrl: "", token: "" };
  apiConfig.subscribe((v) => (cfg = { ...v }));

  function saveCfg() { apiConfig.set(cfg); msg = "URL server tersimpan."; }
  async function login() {
    if (!email || !password) { msg = "Isi email & password dulu."; return; }
    busy = true; msg = "Menghubungkan ke " + cfg.baseUrl + " …";
    try {
      const r = await apiFetch("/login", { method: "POST", body: { email, password } });
      const t = r?.token ?? r?.data?.token ?? r?.access_token ?? "";
      if (t) {
        cfg.token = t; apiConfig.set(cfg);
        try { const me = await apiFetch("/me"); localStorage.setItem("kalteng2_profile", JSON.stringify(me)); } catch {}
        dispatch("ok");
      } else msg = "Server tidak mengembalikan token.";
    } catch (e) {
      const m = (e.data?.message ?? "").toString();
      if (m.toLowerCase().includes("credentials")) msg = "Email atau password salah. Akun bawaan: tanaman@kalteng.test / Kalteng2026#";
      else msg = "Login gagal: " + (m || "server tidak merespons — cek URL via tombol K3.").slice(0, 200);
    }
    busy = false;
  }
</script>

<div class="login-wrap">
  <div class="login-card">
    <div class="logo-zone">
      <img src={apnLogo} alt="Agrinas Palma Nusantara" class="apn-logo" />
    </div>
    <h1>PalmTrack BOD</h1>
    <p class="sub">Masuk untuk melihat laporan kebun</p>

    {#if showCfg}
      <div class="cfg-box">
        <label>URL Server API</label>
        <div class="inp"><span class="material-symbols-outlined">dns</span><input bind:value={cfg.baseUrl} placeholder="https://kalteng2.test/api" /></div>
        <button class="btn-dark" on:click={saveCfg}>Simpan URL</button>
      </div>
    {/if}

    <div class="inp"><span class="material-symbols-outlined">mail</span><input type="email" bind:value={email} placeholder="Email" autocomplete="username" /></div>
    <div class="inp"><span class="material-symbols-outlined">lock</span><input type="password" bind:value={password} placeholder="Password" autocomplete="current-password" /></div>
    <button class="btn-login" on:click={login} disabled={busy}>{busy ? "Menghubungkan…" : "Masuk"}</button>
    {#if msg}<div class="login-msg">{msg}</div>{/if}
  </div>
</div>
<button class="k3-fab" on:click={() => (showCfg = !showCfg)} aria-label="Pengaturan server" title="Pengaturan server"><img src={k3Logo} alt="K3" /></button>

<style>
  .login-wrap { min-height: 100dvh; display: flex; align-items: center; justify-content: center; background: #f4f0f3; padding: 24px 16px; box-sizing: border-box; }
  .login-card { width: 100%; max-width: 380px; background: #fff; border: 1px solid #e9e2e7; border-radius: 24px; padding: 32px 24px; text-align: center; box-shadow: 0 12px 32px rgba(12,24,15,.10); }
  .logo-zone { width: 220px; margin: 0 auto; }
  .apn-logo { width: 220px; height: auto; display: block; }
  .k3-fab { position: fixed; right: 18px; bottom: calc(18px + env(safe-area-inset-bottom)); z-index: 100; width: 52px; height: 52px; padding: 0; border-radius: 50%; background: #fff; border: 2px solid #e9e2e7; display: flex; align-items: center; justify-content: center; cursor: pointer; box-shadow: 0 4px 14px rgba(0,0,0,.25); }
  .k3-fab img { width: 38px; height: 38px; object-fit: contain; }
  .k3-fab:active { transform: scale(.92); }
  h1 { font-family: "Space Grotesk"; font-size: 24px; margin: 18px 0 4px; color: #112215; }
  .sub { margin: 0 0 20px; font-size: 14px; color: #74586a; }
  .inp { position: relative; margin-bottom: 10px; }
  .inp .material-symbols-outlined { position: absolute; left: 13px; top: 13px; color: #74586a; font-size: 22px; }
  .inp input { width: 100%; box-sizing: border-box; min-height: 50px; border: 1px solid #d3c5ce; border-radius: 12px; padding: 0 12px 0 44px; font-size: 15px; }
  .inp input:focus { outline: 2px solid #326740; border-color: #326740; }
  .btn-login { width: 100%; min-height: 52px; border: none; border-radius: 12px; background: #428a55; color: #fff; font-size: 16px; font-weight: 700; cursor: pointer; margin-top: 6px; }
  .btn-login:disabled { opacity: .6; }
  .btn-dark { width: 100%; min-height: 44px; border: none; border-radius: 10px; background: #428a55; color: #fff; font-weight: 700; cursor: pointer; margin-top: 8px; }
  .cfg-box { background: #f4f0f3; border: 1px dashed #d3c5ce; border-radius: 14px; padding: 12px; margin-bottom: 14px; text-align: left; }
  .cfg-box label { font-size: 12px; font-weight: 700; color: #74586a; display: block; margin-bottom: 8px; }
  .login-msg { margin-top: 12px; font-size: 13px; background: #faebec; border: 1px solid #eaaeb4; color: #51151b; border-radius: 10px; padding: 10px; word-break: break-word; }
</style>
