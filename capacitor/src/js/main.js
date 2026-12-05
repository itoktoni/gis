import Framework7 from "framework7/lite-bundle";
import Framework7Svelte from "framework7-svelte";
import { StatusBar, Style } from "@capacitor/status-bar";
import { Capacitor } from "@capacitor/core";
import "framework7/css/bundle";
import "framework7-icons/css/framework7-icons.css";
import "leaflet/dist/leaflet.css";
import "../css/app.css";
import App from "../App.svelte";
import { mount } from "svelte";

Framework7.use(Framework7Svelte);

// Safe-area: WebView di bawah status bar (tidak bentrok kamera/notch)
// Hanya di native DAN bila plugin tersedia — di web/baru-sync selalu dilewati.
try {
  if (Capacitor.isNativePlatform() && Capacitor.isPluginAvailable("StatusBar")) {
    StatusBar.setOverlaysWebView({ overlay: false }).catch(() => {});
    StatusBar.setBackgroundColor({ color: "#0c180f" }).catch(() => {});
    StatusBar.setStyle({ style: Style.Dark }).catch(() => {});
  }
} catch { /* abaikan: plugin belum terdaftar di native project */ }

mount(App, { target: document.getElementById("app") });
