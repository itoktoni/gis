<script>
  import { apiFetch, kebunOpen } from "../js/api.js";
  let open = false, q = "", list = [], loaded = false, el = null;
  function labelKebun(e) {
    if (!e) return "—";
    const nm = e.kebun || e.name || "—";
    return e.distrik ? nm + " - " + e.distrik : nm;
  }
  async function toggle() {
    open = !open;
    if (open) {
      if (!loaded) {
        try {
          const d = await apiFetch("/kebun/summary");
          list = d?.data ?? [];
        } catch { list = []; }
        loaded = true;
      }
      setTimeout(() => el?.focus(), 50);
    } else { q = ""; }
  }
  $: shown = (q ? list.filter((e) => labelKebun(e).toLowerCase().includes(q.toLowerCase())) : []).slice(0, 8);
  function pilih(e) {
    open = false; q = "";
    kebunOpen.set(e.id);
    window.dispatchEvent(new CustomEvent("pt:tab", { detail: "kebun" }));
  }
</script>

<div class="gs">
  <button class="pt-hbtn" on:click={toggle} aria-label="Cari kebun"><span class="material-symbols-outlined">search</span></button>
  {#if open}
    <div class="gs-panel">
      <div class="gs-bar">
        <span class="material-symbols-outlined">search</span>
        <input bind:this={el} type="search" placeholder="Cari kebun..." bind:value={q} />
        {#if q}<button class="pt-qx" on:click={() => { q = ""; el?.focus(); }} aria-label="Hapus">✕</button>{/if}
      </div>
      {#if q}
        {#if shown.length}
          {#each shown as e}
            <button class="gs-item" on:click={() => pilih(e)}>
              <span class="material-symbols-outlined">forest</span>
              <span class="gs-t">{labelKebun(e)}</span>
              <span class="material-symbols-outlined">chevron_right</span>
            </button>
          {/each}
        {:else}
          <p class="gs-empty">Tidak ketemu. Coba kata kunci lain.</p>
        {/if}
      {:else}
        <p class="gs-empty">Ketik nama kebun, mis. “SSMS” atau “Distrik 4”.</p>
      {/if}
    </div>
  {/if}
</div>

<style>
  .gs { position: relative; }
  .pt-hbtn { width: 44px; height: 44px; border-radius: 50%; border: 1px solid #e9e2e7; background: #fff; color: #21452b; cursor: pointer; display: flex; align-items: center; justify-content: center; }
  .pt-hbtn .material-symbols-outlined { font-size: 22px; }
  .pt-qx { width: 36px; height: 36px; border-radius: 50%; border: none; background: #f4f0f3; color: #74586a; cursor: pointer; font-size: 14px; flex: none; }
  .gs-panel { position: absolute; top: calc(100% + 8px); right: 0; width: min(78vw, 340px); background: #fff; border: 1px solid #e9e2e7; border-radius: 16px; box-shadow: 0 16px 48px rgba(12,24,15,.22); padding: 8px; z-index: 60; }
  .gs-bar { display: flex; align-items: center; gap: 8px; background: #f4f0f3; border-radius: 12px; padding: 2px 4px 2px 12px; }
  .gs-bar .material-symbols-outlined { color: #428a55; }
  .gs-bar input { flex: 1; min-width: 0; border: none; outline: none; min-height: 44px; font-size: 15px; font-family: inherit; background: transparent; color: #140f13; }
  .gs-item { display: flex; align-items: center; gap: 8px; width: 100%; text-align: left; background: none; border: none; border-top: 1px solid #f4f0f3; padding: 12px 8px; font-size: 13.5px; cursor: pointer; color: #140f13; font-family: inherit; }
  .gs-item .material-symbols-outlined { color: #428a55; flex: none; }
  .gs-item .material-symbols-outlined:last-child { color: #74586a; margin-left: auto; }
  .gs-t { flex: 1; }
  .gs-empty { margin: 0; padding: 12px 8px 8px; font-size: 12.5px; color: #74586a; }
</style>
