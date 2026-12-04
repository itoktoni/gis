import { writable } from "svelte/store";
const KEY = "kalteng2_api_config";
const DEF = { baseUrl: "https://kalteng2.test/api", token: "" };

function load() {
  try {
    const raw = localStorage.getItem(KEY);
    if (raw) return { ...DEF, ...JSON.parse(raw) };
  } catch {}
  return { ...DEF };
}

export const apiConfig = writable(load());
apiConfig.subscribe((v) => {
  try { localStorage.setItem(KEY, JSON.stringify(v)); } catch {}
});

export function apiUrl(path) {
  let cfg;
  apiConfig.subscribe((v) => (cfg = v))();
  const base = (cfg.baseUrl || "").replace(/\/$/, "");
  return base + (path.startsWith("/") ? path : "/" + path);
}

export async function apiFetch(path, opts = {}) {
  let cfg;
  apiConfig.subscribe((v) => (cfg = v))();
  const headers = { Accept: "application/json", ...(opts.headers || {}) };
  if (cfg.token) headers["Authorization"] = "Bearer " + cfg.token;
  if (opts.body && typeof opts.body === "object" && !(opts.body instanceof FormData)) {
    // Server kalteng2 tidak mem-parse JSON → kirim form-encoded
    const p = new URLSearchParams();
    Object.entries(opts.body).forEach(([k, v]) => p.append(k, v ?? ""));
    opts.body = p;
  }
  const res = await fetch(apiUrl(path), { ...opts, headers });
  let data = null;
  try { data = await res.json(); } catch {}
  if (!res.ok) throw { status: res.status, data };
  return data;
}

// Filter yang diminta dari halaman lain (mis. Beranda → Laporan)
export const laporanFilter = writable("all");
