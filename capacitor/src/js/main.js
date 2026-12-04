import Framework7 from "framework7/lite-bundle";
import Framework7Svelte from "framework7-svelte";
import "framework7/css/bundle";
import "framework7-icons/css/framework7-icons.css";
import "leaflet/dist/leaflet.css";
import "../css/app.css";
import App from "../App.svelte";
import { mount } from "svelte";

Framework7.use(Framework7Svelte);

mount(App, { target: document.getElementById("app") });
